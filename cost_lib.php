<?php
/**
 * Cost & Budget. Setiap rekod milik satu akaun (owner_id): paparan guna cost_scope(), perubahan ditapis ikut pemilik,
 * supaya pengguna lain (termasuk admin) tidak nampak bil orang lain dalam sistem.
 */
require_once __DIR__ . '/shell.php';

const COST_MONTHS = [1 => 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogos', 'Sep', 'Okt', 'Nov', 'Dis'];

function cost_setup($db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_items (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, month CHAR(7) NOT NULL,
        category VARCHAR(40) NOT NULL, name VARCHAR(80) NOT NULL, account VARCHAR(60) NOT NULL DEFAULT '', amount DECIMAL(12,2) NULL,
        due DATE NULL, paid TINYINT NOT NULL DEFAULT 0, paid_on DATE NULL, UNIQUE KEY one_bill (owner_id, month, category, name)) $options");
    // made_month: bulan terakhir bil sudah dijana, supaya bil yang dipadam tidak muncul semula
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_recurring (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, category VARCHAR(40) NOT NULL,
        name VARCHAR(80) NOT NULL, account VARCHAR(60) NOT NULL DEFAULT '', amount DECIMAL(12,2) NULL, due_day TINYINT NULL,
        made_month CHAR(7) NOT NULL, UNIQUE KEY one_rule (owner_id, category, name)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_budget (owner_id INT NOT NULL, category VARCHAR(40) NOT NULL, amount DECIMAL(12,2) NOT NULL, PRIMARY KEY (owner_id, category)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_receipts (item_id INT PRIMARY KEY, owner_id INT NOT NULL, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_logs (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, at INT NOT NULL, action VARCHAR(60) NOT NULL, detail VARCHAR(255) NOT NULL DEFAULT '', KEY by_owner (owner_id, at)) $options");
    // Link external form: satu setiap pemilik bagi setiap site (0 = penghantar pilih site)
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_links (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, site_id INT NOT NULL, token CHAR(48) NOT NULL UNIQUE, created_at INT NOT NULL, UNIQUE KEY one_link (owner_id, site_id)) $options");
    // Rekod ikut system site (0 = tiada site); nama bil yang sama boleh wujud di site berlainan
    $column = mysqli_query($db, "SHOW COLUMNS FROM cost_items LIKE 'site_id'");
    if ($column && mysqli_num_rows($column) === 0) {
        mysqli_query($db, 'ALTER TABLE cost_items ADD COLUMN site_id INT NOT NULL DEFAULT 0, DROP KEY one_bill, ADD UNIQUE KEY one_bill (owner_id, site_id, month, category, name)');
    }
}

// Mula page Cost & Budget: akses sudah disemak oleh eaes_require; pulangkan ID pemilik
function cost_begin($db)
{
    cost_setup($db);
    $owner = (int) $_SESSION['id'];
    cost_generate($db, $owner);
    return $owner;
}

// Site yang boleh digunakan oleh sesuatu akaun (System Engineer dan akaun tanpa tetapan: semua)
function cost_sites($db, $owner)
{
    $names = site_names($db);
    if (rbac_position($db, $owner)['code'] === 'engineer') {
        return $names;
    }
    $own = site_of_account($db, $owner);
    return $own ? array_intersect_key($names, array_flip($own)) : $names;
}

// System Engineer (akses tertinggi): lihat dan ubah semua rekod, termasuk yang tiada site
function cost_all_access($db, $owner)
{
    return rbac_position($db, $owner)['code'] === 'engineer';
}

// Syarat untuk PAPARAN: rekod sendiri, serta rekod orang lain dalam system site yang boleh diakses.
// Rekod tanpa site kekal peribadi. Tambah, ubah, bayar dan padam masih ditapis ikut pemilik sahaja.
function cost_scope($db, $owner, $prefix = '')
{
    if (cost_all_access($db, $owner)) {
        return '(1=1)';
    }
    $ids = array_map('intval', array_keys(cost_sites($db, $owner)));
    $shared = $ids ? " OR {$prefix}site_id IN (" . implode(',', $ids) . ')' : '';
    return "({$prefix}owner_id = " . (int) $owner . "$shared)";
}

function cost_log($db, $owner, $action, $detail = '')
{
    rbac_query($db, 'INSERT INTO cost_logs (owner_id, at, action, detail) VALUES (?, ?, ?, ?)', 'iiss', $owner, time(), $action, mb_substr($detail, 0, 255));
}

function cost_month_name($month)
{
    return (COST_MONTHS[(int) substr($month, 5, 2)] ?? '?') . ' ' . substr($month, 0, 4);
}

function cost_money($value)
{
    return $value === null ? '—' : 'RM' . number_format((float) $value, 2);
}

function cost_date($value)
{
    return $value ? date('j/n/Y', strtotime($value)) : '';
}

// Atribut medan tarikh (hari/bulan/tahun); inputmode none supaya papan kekunci telefon tidak muncul
const COST_DATE_ATTR = 'data-date inputmode="none" autocomplete="off" placeholder="hh/bb/tttt" pattern="\\d{1,2}/\\d{1,2}/\\d{4}"';

function cost_date_input($value)
{
    return $value ? date('d/m/Y', strtotime($value)) : '';
}

function cost_due_date($month, $day)
{
    if (!$day) {
        return null;
    }
    return sprintf('%s-%02d', $month, min((int) $day, (int) date('t', strtotime("$month-01"))));
}

// Jana baris bil berulang sehingga bulan semasa
function cost_generate($db, $owner)
{
    $now = date('Y-m');
    foreach (rbac_query($db, 'SELECT * FROM cost_recurring WHERE owner_id = ? AND made_month < ?', 'is', $owner, $now) as $rule) {
        $month = $rule['made_month'];
        for ($i = 0; $i < 24 && $month < $now; $i++) {
            $month = date('Y-m', strtotime("$month-01 +1 month"));
            cost_insert_blank($db, $owner, $month, $rule);
        }
        rbac_query($db, 'UPDATE cost_recurring SET made_month = ? WHERE id = ? AND owner_id = ?', 'sii', $now, (int) $rule['id'], $owner);
    }
}

function cost_insert_blank($db, $owner, $month, $rule)
{
    rbac_query(
        $db,
        'INSERT IGNORE INTO cost_items (owner_id, month, category, name, account, amount, due) VALUES (?, ?, ?, ?, ?, ?, ?)',
        'issssss',
        $owner,
        $month,
        $rule['category'],
        $rule['name'],
        $rule['account'],
        $rule['amount'],
        cost_due_date($month, $rule['due_day'])
    );
}

// "1,234.50" atau "RM 95" -> nombor; kosong -> null; bukan nombor -> false
function cost_parse_amount($text)
{
    $text = trim(str_ireplace(['RM', ',', ' '], '', (string) $text));
    if ($text === '') {
        return null;
    }
    return preg_match('/^\d{1,9}(\.\d{1,2})?$/', $text) ? $text : false;
}

function cost_parse_date($text)
{
    $text = trim((string) $text);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m) || preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $d)) {
        [$y, $mo, $day] = isset($d) ? [$d[3], $d[2], $d[1]] : [$m[1], $m[2], $m[3]];
        return checkdate((int) $mo, (int) $day, (int) $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $day) : null;
    }
    return null;
}

// Baris daripada sheet lama: Bulan, Kategori, Bil, No Akaun, Jumlah, Due Date, Status (dipisah tab atau koma)
function cost_parse_row($line)
{
    $cells = strpos($line, "\t") !== false ? explode("\t", $line) : str_getcsv($line, ',', '"', '');
    $cells = array_pad(array_map('trim', $cells), 7, '');
    if (!preg_match('/^(\d{4})-(\d{2})/', $cells[0], $m) || (int) $m[2] < 1 || (int) $m[2] > 12 || $cells[1] === '' || $cells[2] === '') {
        return null;
    }
    $amount = cost_parse_amount($cells[4]);
    if ($amount === false) {
        return null;
    }
    return ['site' => $cells[7] ?? '', 'month' => "$m[1]-$m[2]", 'category' => mb_substr($cells[1], 0, 40), 'name' => mb_substr($cells[2], 0, 80), 'account' => mb_substr($cells[3], 0, 60),
        'amount' => $amount, 'due' => cost_parse_date($cells[5]), 'paid' => stripos($cells[6], 'dah') !== false ? 1 : 0];
}

function cost_categories($db, $owner)
{
    $rows = rbac_query($db, 'SELECT category FROM cost_items WHERE ' . cost_scope($db, $owner) . ' UNION SELECT category FROM cost_recurring WHERE owner_id = ?', 'i', $owner);
    $names = array_unique(array_merge(['Rumah', 'Personal'], array_column($rows, 'category')));
    sort($names);
    return $names;
}

function cost_select($name, $options, $selected, $extra = '')
{
    $html = '<select class="form-control" name="' . eh($name) . '" ' . $extra . '>';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . eh($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    return $html . '</select>';
}

function cost_start($title, $intro, $message = '', $type = 'success')
{
    shell_start($title, rbac_script() . '.php');
    echo '<div class="page-head"><h1>' . eh($title) . '</h1><p>' . eh($intro) . '</p></div>';
    if ($message !== '') {
        echo '<div class="alert alert-' . eh($type) . '" role="alert">' . eh($message) . '</div>';
    }
}

// Susun atur JSON untuk DataTables server-side
function cost_table_request()
{
    return [
        'search' => '%' . addcslashes(trim((string) ($_GET['search']['value'] ?? '')), '%_\\') . '%',
        'start' => max(0, (int) ($_GET['start'] ?? 0)),
        'length' => min(100, max(15, (int) ($_GET['length'] ?? 15))),
        'column' => (int) ($_GET['order'][0]['column'] ?? 0),
        'direction' => ($_GET['order'][0]['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC',
    ];
}

function cost_table_reply($total, $filtered, $data)
{
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['draw' => (int) ($_GET['draw'] ?? 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data], JSON_INVALID_UTF8_SUBSTITUTE);
}

// Skrip DataTables yang sama untuk List dan Logs
function cost_table_script($selector, $url, $order)
{
    return '<script src="./adminlte/bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="./adminlte/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
<script>$(function () {
  $(' . json_encode($selector) . ').DataTable({
    serverSide: true, processing: true, autoWidth: false, pageLength: 15, lengthMenu: [15, 25, 50, 100],
    ajax: ' . json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP) . ', order: ' . json_encode($order) . ',
    language: { lengthMenu: "Papar _MENU_ rekod", search: "Cari:", zeroRecords: "Tiada rekod", emptyTable: "Tiada rekod", processing: "Memuatkan...",
      info: "_START_ - _END_ daripada _TOTAL_", infoEmpty: "0 rekod", infoFiltered: "(ditapis daripada _MAX_)", paginate: { previous: "‹", next: "›" } }
  });
});</script>';
}

// ---- Rules untuk tangkap teks notification transaksi ----
function cost_capture_setup($db)
{
    $db->query('CREATE TABLE IF NOT EXISTS cost_capture_rules (id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, site_id INT NOT NULL DEFAULT 0, keyword VARCHAR(60) NOT NULL, category VARCHAR(40) NOT NULL, name VARCHAR(80) NOT NULL, KEY (owner_id)) DEFAULT CHARSET=utf8mb4');
    // Cap jari setiap notification yang sudah direkod, supaya tidak dikira dua kali
    $db->query('CREATE TABLE IF NOT EXISTS cost_capture_seen (owner_id INT NOT NULL, hash CHAR(64) NOT NULL, at INT NOT NULL, PRIMARY KEY (owner_id, hash)) DEFAULT CHARSET=utf8mb4');
}

// Pulangkan [rule, amount] atau mesej sebab kenapa tidak ditangkap
function cost_capture_match($text, $rules)
{
    if (preg_match('/\b(OTP|TAC|PIN|password|kata laluan)\b/i', $text)) {
        return 'Teks ini nampak macam kod keselamatan (OTP/TAC), jadi tidak diproses.';
    }
    if (!preg_match('/\bRM\s?(\d{1,3}(?:,\d{3})+|\d{1,9})(\.\d{1,2})?(?!\d)/i', $text, $m)) {
        return 'Tiada jumlah RM dalam teks.';
    }
    $amount = (float) (str_replace(',', '', $m[1]) . ($m[2] ?? ''));
    foreach ($rules as $rule) {
        if ($amount > 0 && mb_stripos($text, $rule['keyword']) !== false) {
            return [$rule, $amount];
        }
    }
    return 'Tiada rule yang sepadan. Tambah rule dengan kata kunci daripada teks ini.';
}
