<?php
/**
 * Loceng notifikasi. Senarai dikira daripada data semasa, jadi hilang sendiri bila tindakan sudah dibuat.
 * "Sudah dibaca" disimpan setiap pengguna mengikut kunci item: bila klik item atau "Tandai semua dibaca".
 * Kunci item gabungan (permohonan, bil) berubah bila isinya berubah, jadi ia kembali belum dibaca.
 */
require_once __DIR__ . '/register_lib.php';
require_once __DIR__ . '/collect_lib.php';

function notif_setup($db)
{
    static $done = false;
    if (!$done) {
        $done = true;
        mysqli_query($db, 'CREATE TABLE IF NOT EXISTS notif_read (user_id INT NOT NULL, item_key VARCHAR(64) NOT NULL, at INT NOT NULL, PRIMARY KEY (user_id, item_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
}

// Bilangan permohonan daftar yang menunggu, ikut site admin
function notif_waiting($db)
{
    if (!eaes_can('user.manage')) {
        return 0;
    }
    register_setup($db);
    return (int) rbac_query($db, 'SELECT COUNT(*) AS n FROM akaun_mohon WHERE ' . site_where('site_id'))[0]['n'];
}

// Senarai [ikon, tajuk, butiran, pautan, bilangan, kunci]
function notif_items($db)
{
    $items = [];
    $waiting = notif_waiting($db);
    if ($waiting) {
        $last = (int) rbac_query($db, 'SELECT MAX(id) AS n FROM akaun_mohon WHERE ' . site_where('site_id'))[0]['n'];
        $items[] = ['fa-user-plus', "$waiting permohonan daftar", 'Menunggu kelulusan', 'approvals.php', $waiting, "mohon:$last"];
    }
    notif_setup($db);
    $owner = (int) $_SESSION['id'];
    // Akaun yang daftar terus melalui Google (tidak perlu kelulusan), ikut site admin
    if (eaes_can('user.manage')) {
        rbac_setup($db);
        $page = eaes_can('user.view') ? 'detailuser.php' : 'approvals.php';
        $rows = rbac_query($db, "SELECT l.id, l.at, a.fullname FROM audit_log l JOIN akaun a ON a.username = l.target AND a.level IN (1,2)
            WHERE l.action = 'Daftar Google' AND l.at > ? AND " . site_where('a.site_id') . ' ORDER BY l.at DESC, l.id DESC LIMIT 5', 'i', time() - 7 * 86400);
        foreach ($rows as $row) {
            $items[] = ['fa-google', 'Akaun baharu (Google)', $row['fullname'] . ' · ' . date('j/n g:i a', (int) $row['at']), $page, 1, 'google:' . (int) $row['id']];
        }
    }
    if (eaes_can('cost.collect')) {
        cost_setup($db);
        collect_generate($db);
        $proofs = rbac_query($db, "SELECT k.id, c.name, f.at FROM cost_collect_proofs f JOIN cost_collections k ON k.id = f.collection_id JOIN cost_customers c ON c.id = k.customer_id WHERE k.owner_id = ? AND k.status = 'pending' ORDER BY f.at DESC", 'i', $owner);
        if ($proofs) {
            $names = array_column(array_slice($proofs, 0, 3), 'name');
            $items[] = ['fa-file-image-o', count($proofs) . ' bukti bayaran', implode(', ', $names) . (count($proofs) > 3 ? '…' : ''), 'cost_collect.php', count($proofs), 'bukti:' . md5(json_encode([array_column($proofs, 'id'), array_column($proofs, 'at')]))];
        }
        $rows = rbac_query($db, "SELECT k.id, c.name FROM cost_collections k JOIN cost_customers c ON c.id = k.customer_id WHERE k.owner_id = ? AND k.status = 'pending' AND k.due < ? ORDER BY k.due", 'is', $owner, date('Y-m-d'));
        if ($rows) {
            $names = array_column(array_slice($rows, 0, 3), 'name');
            $items[] = ['fa-money', count($rows) . ' kutipan overdue', implode(', ', $names) . (count($rows) > 3 ? '…' : ''), 'cost_collect.php?status=overdue', count($rows), 'kutip:' . md5(implode(',', array_column($rows, 'id')))];
        }
    }
    if (!eaes_can('cost.list') && !eaes_can('cost.overview') && !eaes_can('cost.logs')) {
        return $items;
    }
    cost_setup($db);
    cost_generate($db, $owner);
    $billPage = eaes_can('cost.overview') ? 'cost_overview.php' : (eaes_can('cost.list') ? 'cost_list.php?status=unpaid' : '');
    if ($billPage !== '') {
        $today = date('Y-m-d');
        $groups = [
            ['fa-exclamation-circle', 'bil lewat bayar', 'due < ?', [$today]],
            ['fa-clock-o', 'bil hampir due', 'due >= ? AND due <= ?', [$today, date('Y-m-d', strtotime('+7 days'))]],
        ];
        foreach ($groups as [$icon, $label, $condition, $values]) {
            $types = 'i' . str_repeat('s', count($values));
            $rows = rbac_query($db, "SELECT id, name, due FROM cost_items WHERE owner_id = ? AND paid = 0 AND due IS NOT NULL AND $condition ORDER BY due", $types, $owner, ...$values);
            if ($rows) {
                $names = array_map(function ($row) {
                    return $row['name'] . ' (' . date('j/n', strtotime($row['due'])) . ')';
                }, array_slice($rows, 0, 3));
                $items[] = [$icon, count($rows) . " $label", implode(', ', $names) . (count($rows) > 3 ? '…' : ''), $billPage, count($rows), "$icon:" . md5(implode(',', array_column($rows, 'id')))];
            }
        }
    }
    $logPage = eaes_can('cost.logs') ? 'cost_logs.php' : (eaes_can('cost.list') ? 'cost_list.php' : '');
    if ($logPage !== '') {
        // Rekod external kekal dalam senarai selama 3 hari
        foreach (rbac_query($db, "SELECT id, at, detail FROM cost_logs WHERE owner_id = ? AND action = 'Rekod external' AND at > ? ORDER BY at DESC, id DESC LIMIT 5", 'ii', $owner, time() - 3 * 86400) as $row) {
            $items[] = ['fa-inbox', 'Rekod external', $row['detail'] . ' · ' . date('j/n g:i a', (int) $row['at']), $logPage, 1, 'luar:' . (int) $row['id']];
        }
    }
    return $items;
}

// Kunci item yang sudah dibaca oleh pengguna semasa
function notif_read_keys($db)
{
    notif_setup($db);
    return array_column(rbac_query($db, 'SELECT item_key FROM notif_read WHERE user_id = ?', 'i', (int) $_SESSION['id']), 'item_key');
}

// Tandai satu item, atau semua item semasa jika $key null
function notif_mark($db, $key = null)
{
    $keys = array_column(notif_items($db), 5);
    $keys = $key === null ? $keys : array_intersect($keys, [$key]);
    notif_setup($db);
    foreach ($keys as $one) {
        rbac_query($db, 'REPLACE INTO notif_read (user_id, item_key, at) VALUES (?, ?, ?)', 'isi', (int) $_SESSION['id'], $one, time());
    }
    rbac_query($db, 'DELETE FROM notif_read WHERE user_id = ? AND at < ?', 'ii', (int) $_SESSION['id'], time() - 90 * 86400);
}

// HTML loceng untuk disisipkan di header
function notif_bell($db)
{
    $items = notif_items($db);
    $read = notif_read_keys($db);
    $count = 0;
    $list = '';
    foreach ($items as [$icon, $title, $detail, $href, $number, $key]) {
        $unread = !in_array($key, $read, true);
        $count += $unread ? $number : 0;
        $list .= '<li class="notif-item' . ($unread ? ' notif-new' : '') . '" data-key="' . eh($key) . '" data-number="' . (int) $number . '"><a href="' . eh($href) . '"><i class="fa ' . $icon . '"></i><span><b>' . eh($title) . '</b><small>' . eh($detail) . '</small></span></a></li>';
    }
    return '<li class="dropdown notif"><a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-label="Notifikasi"><i class="fa fa-bell-o"></i>'
        . ($count ? '<span class="notif-count" data-count="' . $count . '">' . ($count > 99 ? '99+' : $count) . '</span>' : '')
        . '</a><ul class="dropdown-menu"><li class="notif-head">Notifikasi' . ($count ? '<button type="button" class="notif-all">Tandai semua dibaca</button>' : '') . '</li>'
        . ($list ?: '<li class="notif-empty">Tiada notifikasi.</li>') . '</ul></li>';
}
