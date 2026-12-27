<?php
// External form Cost & Budget: awam, tetapi hanya dengan link rahsia yang masih sah
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/login_extras.php';
require_once __DIR__ . '/auth_layout.php';
require_once __DIR__ . '/cost_lib.php';
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
cost_setup($hubung);

$token = is_string($_GET['k'] ?? null) ? $_GET['k'] : '';
$link = preg_match('/^[a-f0-9]{48}$/', $token)
    ? (rbac_query($hubung, 'SELECT l.* FROM cost_links l JOIN akaun a ON a.id = l.owner_id WHERE l.token = ?', 's', $token)[0] ?? null)
    : null;
// Pemilik yang hilang akses atau site: link turut mati
$sites = [];
if ($link) {
    $owner = (int) $link['owner_id'];
    $sites = cost_sites($hubung, $owner);
    if (!in_array('cost.list', rbac_admin_permissions($hubung, $owner), true) || ((int) $link['site_id'] && !isset($sites[(int) $link['site_id']]))) {
        $link = null;
    }
}
if (!$link) {
    http_response_code(404);
    auth_start('External Form', 'Link tidak sah', 'Link ini sudah dibatalkan atau tidak lengkap. Minta link baharu daripada pemiliknya.', 'Cost & Budget');
    auth_end();
    exit;
}

$fixed = (int) $link['site_id'];
$field = function ($name) {
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
};
$message = '';
$type = 'error';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $site = $fixed ?: (int) $field('site');
    $sender = mb_substr($field('sender'), 0, 80);
    $category = mb_substr($field('category'), 0, 40);
    $name = mb_substr($field('name'), 0, 80);
    $amount = cost_parse_amount($field('amount'));
    $date = cost_parse_date($field('date'));
    if (!turnstile_passed() || $field('website') !== '') {
        $message = 'Sila lengkapkan semakan keselamatan dan cuba lagi.';
    } elseif ($sender === '' || $category === '' || $name === '' || $amount === null || $amount === false || !$date || ($site && !isset($sites[$site]))) {
        $message = 'Isi nama anda, kategori, nama bil, jumlah dan tarikh yang sah.';
    } elseif (rbac_query($hubung, "SELECT COUNT(*) AS n FROM cost_logs WHERE owner_id = ? AND action = 'Rekod external' AND at > ?", 'ii', $owner, time() - 86400)[0]['n'] >= 50) {
        $message = 'Had rekod untuk link ini sudah dicapai hari ini. Cuba lagi esok.';
    } else {
        $month = substr($date, 0, 7);
        $due = cost_parse_date($field('due'));
        $find = 'SELECT id, amount FROM cost_items WHERE owner_id = ? AND site_id = ? AND month = ? AND category = ? AND name = ?';
        $same = rbac_query($hubung, $find, 'iisss', $owner, $site, $month, $category, $name)[0]
            ?? rbac_query($hubung, "$find AND amount IS NULL", 'iisss', $owner, 0, $month, $category, $name)[0] ?? null;
        // Link luar tidak boleh menimpa jumlah yang sudah direkod
        if ($same && $same['amount'] !== null) {
            $message = 'Bil ini sudah direkod untuk bulan itu. Hubungi pemilik link jika perlu dibetulkan.';
        } else {
            if ($same) {
                rbac_query($hubung, 'UPDATE cost_items SET site_id = ?, amount = ?, due = COALESCE(?, due) WHERE id = ? AND owner_id = ?', 'issii', $site, $amount, $due, (int) $same['id'], $owner);
            } else {
                rbac_query($hubung, 'INSERT IGNORE INTO cost_items (owner_id, site_id, month, category, name, amount, due) VALUES (?, ?, ?, ?, ?, ?, ?)', 'iisssss', $owner, $site, $month, $category, $name, $amount, $due);
            }
            $note = mb_substr($field('note'), 0, 100);
            cost_log($hubung, $owner, 'Rekod external', "$name " . cost_month_name($month) . ' ' . cost_money($amount) . " dari $sender" . ($note === '' ? '' : " ($note)"));
            // Elak hantar dua kali bila page dimuat semula
            $_SESSION['cost_sent'] = true;
            header('Location: cost_form.php?k=' . $token);
            exit;
        }
    }
}
if (!empty($_SESSION['cost_sent'])) {
    unset($_SESSION['cost_sent']);
    $type = 'success';
    $message = 'Rekod dihantar. Terima kasih.';
}

$input = function ($label, $name, $kind = 'text', $extra = 'required') use ($field) {
    echo '<label for="' . $name . '">' . $label . '</label><input id="' . $name . '" type="' . $kind . '" name="' . $name . '" value="' . eh($field($name)) . '" ' . $extra . '>';
};
auth_start('External Form', 'Hantar rekod bil', $fixed ? 'System site: ' . $sites[$fixed] : 'Pilih system site dan isi maklumat bil.', 'Cost & Budget');
auth_flash($message, $type);
echo '<form method="post" action="cost_form.php?k=' . eh($token) . '">' . csrf_field();
if (!$fixed) {
    echo '<label for="site">System site</label><select id="site" name="site">';
    foreach ($sites as $id => $label) {
        echo '<option value="' . $id . '"' . ((int) $field('site') === $id ? ' selected' : '') . '>' . eh($label) . '</option>';
    }
    echo '</select>';
}
$input('Nama anda', 'sender', 'text', 'required maxlength="80"');
// Hanya pilihan umum: kategori dan nama bil pemilik tidak didedahkan kepada orang luar
$choices = array_unique(array_filter(['Rumah', 'Personal', mb_substr($field('category'), 0, 40)]));
echo '<label for="category">Kategori</label>' . cost_select('category', ['' => 'Pilih atau taip kategori'] + array_combine($choices, $choices), $field('category'), 'id="category" data-tags="1" required');
$input('Nama bil', 'name', 'text', 'required maxlength="80"');
$input('Jumlah (RM)', 'amount', 'number', 'required step="0.01" min="0" inputmode="decimal"');
// Lalai hari ini (masa Malaysia), boleh ditukar
echo '<label for="date">Tarikh bil</label><input id="date" type="text" name="date" value="' . eh($field('date') ?: date('d/m/Y')) . '" required ' . COST_DATE_ATTR . '>';
$input('Due date (pilihan)', 'due', 'text', COST_DATE_ATTR);
$input('Nota (pilihan)', 'note', 'text', 'maxlength="255"');
echo '<div style="position:absolute;left:-9999px" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>';
turnstile_widget();
echo '<button type="submit" class="btn">Hantar</button></form>';
// Dropdown sama gaya dengan sistem (Select2)
$assets = './adminlte/bower_components/';
echo '<link rel="stylesheet" href="' . $assets . 'bootstrap-datepicker/dist/css/bootstrap-datepicker.standalone.min.css"><link rel="stylesheet" href="' . $assets . 'select2/dist/css/select2.min.css"><script src="' . $assets . 'jquery/dist/jquery.min.js"></script><script src="' . $assets . 'select2/dist/js/select2.min.js"></script>'
    . '<script>$(".auth-card select").each(function () { var tags = this.dataset.tags === "1"; $(this).select2({ width: "100%", tags: tags, minimumResultsForSearch: tags ? 0 : 8, dropdownParent: $(".auth-card") }); });</script>'
    . '<script src="' . $assets . 'bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script><script src="js/cost-date.js?v=' . filemtime(__DIR__ . '/js/cost-date.js') . '"></script>';
auth_end();
