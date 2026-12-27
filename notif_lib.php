<?php
/**
 * Loceng notifikasi. Semuanya dikira daripada data semasa, jadi hilang sendiri bila tindakan sudah dibuat.
 * Akaun Google baharu dan rekod external perlu tanda sudah dilihat (jadual notif_seen).
 */
require_once __DIR__ . '/register_lib.php';
require_once __DIR__ . '/cost_lib.php';

function notif_setup($db)
{
    static $done = false;
    if (!$done) {
        $done = true;
        mysqli_query($db, 'CREATE TABLE IF NOT EXISTS notif_seen (user_id INT PRIMARY KEY, at INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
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

// Senarai [ikon, tajuk, butiran, pautan, bilangan, baharu (hilang selepas dilihat)]
function notif_items($db)
{
    $items = [];
    $waiting = notif_waiting($db);
    if ($waiting) {
        $items[] = ['fa-user-plus', "$waiting permohonan daftar", 'Menunggu kelulusan', 'approvals.php', $waiting, false];
    }
    notif_setup($db);
    $owner = (int) $_SESSION['id'];
    $seen = (int) (rbac_query($db, 'SELECT at FROM notif_seen WHERE user_id = ?', 'i', $owner)[0]['at'] ?? 0);
    // Akaun yang daftar terus melalui Google (tidak perlu kelulusan), ikut site admin
    if (eaes_can('user.manage')) {
        rbac_setup($db);
        $page = eaes_can('user.view') ? 'detailuser.php' : 'approvals.php';
        $rows = rbac_query($db, "SELECT l.at, a.fullname FROM audit_log l JOIN akaun a ON a.username = l.target AND a.level IN (1,2)
            WHERE l.action = 'Daftar Google' AND l.at > ? AND " . site_where('a.site_id') . ' ORDER BY l.at DESC, l.id DESC LIMIT 5', 'i', time() - 7 * 86400);
        foreach ($rows as $row) {
            $items[] = ['fa-google', 'Akaun baharu (Google)', $row['fullname'] . ' · ' . date('j/n g:i a', (int) $row['at']), $page, (int) $row['at'] > $seen ? 1 : 0, true];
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
            $rows = rbac_query($db, "SELECT name, due FROM cost_items WHERE owner_id = ? AND paid = 0 AND due IS NOT NULL AND $condition ORDER BY due", $types, $owner, ...$values);
            if ($rows) {
                $names = array_map(function ($row) {
                    return $row['name'] . ' (' . date('j/n', strtotime($row['due'])) . ')';
                }, array_slice($rows, 0, 3));
                $items[] = [$icon, count($rows) . " $label", implode(', ', $names) . (count($rows) > 3 ? '…' : ''), $billPage, count($rows), false];
            }
        }
    }
    $logPage = eaes_can('cost.logs') ? 'cost_logs.php' : (eaes_can('cost.list') ? 'cost_list.php' : '');
    if ($logPage !== '') {
        // Rekod baharu dikira; yang sudah dilihat kekal dalam senarai selama 3 hari
        foreach (rbac_query($db, "SELECT at, detail FROM cost_logs WHERE owner_id = ? AND action = 'Rekod external' AND at > ? ORDER BY at DESC, id DESC LIMIT 5", 'ii', $owner, time() - 3 * 86400) as $row) {
            $new = (int) $row['at'] > $seen;
            $items[] = ['fa-inbox', 'Rekod external', $row['detail'] . ' · ' . date('j/n g:i a', (int) $row['at']), $logPage, $new ? 1 : 0, true];
        }
    }
    return $items;
}

// HTML loceng untuk disisipkan di header
function notif_bell($db)
{
    $items = notif_items($db);
    $count = array_sum(array_column($items, 4));
    $list = '';
    foreach ($items as [$icon, $title, $detail, $href, $number, $fresh]) {
        $list .= '<li class="notif-item' . ($fresh && $number ? ' notif-new' : '') . '"><a href="' . eh($href) . '"><i class="fa ' . $icon . '"></i><span><b>' . eh($title) . '</b><small>' . eh($detail) . '</small></span></a></li>';
    }
    return '<li class="dropdown notif"><a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-label="Notifikasi (' . $count . ')"><i class="fa fa-bell-o"></i>'
        . ($count ? '<span class="notif-count" data-fresh="' . array_sum(array_map(function ($item) {
            return $item[5] ? $item[4] : 0;
        }, $items)) . '">' . ($count > 99 ? '99+' : $count) . '</span>' : '')
        . '</a><ul class="dropdown-menu"><li class="notif-head">Notifikasi</li>' . ($list ?: '<li class="notif-empty">Tiada notifikasi baharu.</li>') . '</ul></li>';
}
