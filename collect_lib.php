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
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collections (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, site_id INT NOT NULL DEFAULT 0,
        customer_id INT NOT NULL, title VARCHAR(100) NOT NULL, amount DECIMAL(12,2) NOT NULL, due DATE NULL, ref VARCHAR(40) NOT NULL DEFAULT '',
        status VARCHAR(10) NOT NULL DEFAULT 'pending', paid_on DATE NULL, token CHAR(48) NOT NULL UNIQUE, KEY (owner_id), KEY (customer_id)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_collection_events (id INT AUTO_INCREMENT PRIMARY KEY, collection_id INT NOT NULL, at INT NOT NULL, action VARCHAR(80) NOT NULL, KEY (collection_id)) $options");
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
