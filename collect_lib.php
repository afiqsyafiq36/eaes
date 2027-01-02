<?php
/**
 * Kutipan & Pelanggan (modul Cost & Budget): duit yang orang lain perlu bayar kepada pemilik akaun.
 * Paparan ikut cost_scope() (rekod sendiri + system site yang diakses); ubah hanya pemilik atau System Engineer.
 */
require_once __DIR__ . '/cost_lib.php';

const COLLECT_STATUS = ['pending' => 'Belum bayar', 'overdue' => 'Overdue', 'paid' => 'Dah bayar', 'cancelled' => 'Dibatalkan'];

function collect_setup($db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_customers (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, site_id INT NOT NULL DEFAULT 0,
        name VARCHAR(80) NOT NULL, phone VARCHAR(20) NOT NULL DEFAULT '', note VARCHAR(255) NOT NULL DEFAULT '', KEY (owner_id), KEY (site_id)) $options");
    if (!mysqli_num_rows(mysqli_query($db, "SHOW COLUMNS FROM cost_customers LIKE 'email'"))) {
        mysqli_query($db, "ALTER TABLE cost_customers ADD email VARCHAR(120) NOT NULL DEFAULT '' AFTER phone");
    }
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collections (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, site_id INT NOT NULL DEFAULT 0,
        customer_id INT NOT NULL, title VARCHAR(100) NOT NULL, amount DECIMAL(12,2) NOT NULL, due DATE NULL, ref VARCHAR(40) NOT NULL DEFAULT '',
        status VARCHAR(10) NOT NULL DEFAULT 'pending', paid_on DATE NULL, token CHAR(48) NOT NULL UNIQUE, KEY (owner_id), KEY (customer_id)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collection_events (id INT AUTO_INCREMENT PRIMARY KEY, collection_id INT NOT NULL, at INT NOT NULL, action VARCHAR(80) NOT NULL, KEY (collection_id)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collect_rules (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, customer_id INT NOT NULL,
        title VARCHAR(100) NOT NULL, amount DECIMAL(12,2) NOT NULL, due_day TINYINT NULL, made_month CHAR(7) NOT NULL, KEY (owner_id)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collect_files (collection_id INT PRIMARY KEY, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL) $options");
    // Bukti bayaran yang dihantar pembayar QR; pemilik sahkan sendiri
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collect_proofs (collection_id INT PRIMARY KEY, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL, at INT NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_payment_qr (owner_id INT PRIMARY KEY, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL) $options");
}

function collect_can_edit($db, $user, $row)
{
    return (int) $row['owner_id'] === (int) $user || cost_all_access($db, $user);
}

function collect_status($row)
{
    return $row['status'] === 'pending' && $row['due'] && $row['due'] < date('Y-m-d') ? 'overdue' : $row['status'];
}

function collect_event($db, $id, $action)
{
    rbac_query($db, 'INSERT INTO cost_collection_events (collection_id, at, action) VALUES (?, ?, ?)', 'iis', (int) $id, time(), $action);
}

// "012-345 6789" -> "60123456789" untuk wa.me; kosong jika bukan nombor telefon
function collect_wa_number($phone)
{
    $digits = preg_replace('/\D/', '', (string) $phone);
    if ($digits !== '' && $digits[0] === '0') {
        $digits = '6' . $digits;
    }
    return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : '';
}

// Alamat penuh halaman bayaran untuk dihantar kepada pembayar
function collect_pay_url($token)
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/pay.php?k=' . $token;
}

function collect_has_qr($db, $owner)
{
    return (bool) rbac_query($db, 'SELECT 1 FROM cost_payment_qr WHERE owner_id = ?', 'i', (int) $owner);
}

// Satu kutipan baharu; milik pemilik pelanggan, supaya QR beliau yang dipaparkan
function collect_create($db, $customer, $title, $amount, $due, $ref = '', $action = 'Kutipan dicipta')
{
    rbac_query($db, 'INSERT INTO cost_collections (owner_id, site_id, customer_id, title, amount, due, ref, token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', 'iiisssss', (int) $customer['owner_id'], (int) $customer['site_id'], (int) $customer['id'], $title, $amount, $due, $ref, bin2hex(random_bytes(24)));
    $id = mysqli_insert_id($db);
    collect_event($db, $id, $action);
    return $id;
}

// Jana kutipan berulang sehingga bulan semasa (dipanggil bila sistem dibuka, sebab hosting tiada cron)
function collect_generate($db)
{
    collect_setup($db);
    $now = date('Y-m');
    foreach (rbac_query($db, 'SELECT * FROM cost_collect_rules WHERE made_month < ?', 's', $now) as $rule) {
        // Tuntut dahulu supaya dua page serentak tidak menjana dua kali
        $claim = mysqli_prepare($db, 'UPDATE cost_collect_rules SET made_month = ? WHERE id = ? AND made_month = ?');
        mysqli_stmt_bind_param($claim, 'sis', $now, $rule['id'], $rule['made_month']);
        mysqli_stmt_execute($claim);
        if (mysqli_stmt_affected_rows($claim) !== 1) {
            continue;
        }
        $customer = rbac_query($db, 'SELECT * FROM cost_customers WHERE id = ?', 'i', (int) $rule['customer_id'])[0] ?? null;
        $month = $rule['made_month'];
        for ($i = 0; $customer && $i < 24 && $month < $now; $i++) {
            $month = date('Y-m', strtotime("$month-01 +1 month"));
            collect_create($db, $customer, $rule['title'], $rule['amount'], cost_due_date($month, $rule['due_day']), '', 'Dijana automatik (bulanan)');
        }
    }
}

// Satu baris "Nama 0123456789 RM50 Tujuan" (pemisah bebas); null jika tiada nama atau jumlah
function collect_parse_line($line)
{
    $line = trim($line);
    if (!preg_match('/\bRM\s?(\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?|\d{1,9}(?:\.\d{1,2})?)/i', $line, $money, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    $before = substr($line, 0, $money[0][1]);
    $after = substr($line, $money[0][1] + strlen($money[0][0]));
    $phone = '';
    if (preg_match('/(?:\+?60|0)1\d(?:[\s-]?\d){7,8}/', $before, $found)) {
        $phone = collect_wa_number($found[0]);
        $before = str_replace($found[0], ' ', $before);
    }
    $clean = function ($text) {
        return trim(preg_replace('/^[\s,;:\-–|]+|[\s,;:\-–|]+$/u', '', $text));
    };
    $name = mb_substr($clean($before), 0, 80);
    $amount = str_replace(',', '', $money[1][0]);
    if ($name === '' || (float) $amount <= 0) {
        return null;
    }
    return ['name' => $name, 'phone' => $phone === '' ? '' : '0' . substr($phone, 2), 'amount' => $amount, 'title' => mb_substr($clean($after), 0, 100) ?: 'Bayaran'];
}

// Draf e-mel (peringatan atau resit) untuk dibuka dalam app e-mel pengguna sendiri
function collect_email_draft($row, $has_invoice)
{
    $paid = $row['status'] === 'paid';
    $url = collect_pay_url($row['token']);
    $amount = cost_money($row['amount']);
    $detail = $row['title'] . ($row['ref'] !== '' ? ' (' . $row['ref'] . ')' : '');
    $body = "Hai {$row['customer']},\n\n"
        . ($paid ? "Bayaran $amount untuk $detail sudah diterima. Terima kasih.\n\nResit (boleh print atau simpan PDF):\n$url"
            : "Peringatan mesra untuk bayaran $amount bagi $detail" . ($row['due'] ? ', due ' . cost_date($row['due']) : '') . ".\n\nBayar di sini:\n$url")
        . ($has_invoice ? "\n\nInvois:\n$url&inv=1" : '') . "\n\nTerima kasih.";
    return ['to' => $row['email'], 'su' => ($paid ? 'Resit bayaran: ' : 'Peringatan bayaran: ') . "$detail $amount", 'body' => $body];
}

function collect_mailto($draft)
{
    return 'mailto:' . str_replace('%40', '@', rawurlencode($draft['to'])) . '?subject=' . rawurlencode($draft['su']) . '&body=' . rawurlencode(str_replace("\n", "\r\n", $draft['body']));
}

function collect_gmail_url($draft)
{
    return 'https://mail.google.com/mail/?' . http_build_query(['view' => 'cm', 'fs' => 1] + $draft, '', '&', PHP_QUERY_RFC3986);
}
