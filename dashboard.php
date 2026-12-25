<?php
// Satu dashboard untuk semua pengguna; kad dipaparkan ikut akses
require_once __DIR__ . '/auth.php';
eaes_require('admin', 'pelajar', 'pensyarah');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/shell.php';
site_setup($hubung);

$role = $_SESSION['role'];
$id = (int) $_SESSION['id'];
$count = function ($sql) use ($hubung) {
    $result = mysqli_query($hubung, $sql);
    return $result ? (int) mysqli_fetch_row($result)[0] : 0;
};
$tiles = [];
$buttons = [];

if ($role === 'admin') {
    if (eaes_can('survey.view')) {
        $tiles[] = ['Entrance Survey', $count('SELECT COUNT(*) FROM entrance WHERE ' . site_where('site_id')), 'total.php'];
        $tiles[] = ['Exit Survey', $count('SELECT COUNT(*) FROM ext WHERE ' . site_where('site_id')), 'total2.php'];
    }
    if (eaes_can('user.view')) {
        $tiles[] = ['Pengguna', $count('SELECT COUNT(*) FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE ' . site_where('site_id')), 'detailuser.php'];
    }
    if (eaes_can('course.view')) {
        $tiles[] = ['Kursus', $count('SELECT COUNT(*) FROM kursus WHERE ' . course_where()), 'detailcourse.php'];
    }
} else {
    mysqli_query($hubung, "UPDATE akaun SET status = '1' WHERE level IN (1,2) AND id = $id");
    $mine = rbac_user_permissions($hubung, $id, $role);
    $can = function ($permission) use ($mine) {
        return in_array($permission, $mine, true);
    };
    if ($can('record.own')) {
        $name = mysqli_real_escape_string($hubung, $_SESSION['fullname'] ?? '');
        $tiles[] = ['Entrance saya', $count("SELECT COUNT(*) FROM entrance WHERE fullname = '$name'"), 'rekodent.php'];
        $tiles[] = ['Exit saya', $count("SELECT COUNT(*) FROM ext WHERE fullname = '$name'"), 'rekodext.php'];
    }
    if ($can('form.entrance')) {
        $buttons[] = ['Isi Entrance Survey', 'borangent.php'];
    }
    if ($can('form.exit')) {
        $buttons[] = ['Isi Exit Survey', 'borangexit.php'];
    }
    if ($can('lecturer.analysis')) {
        $tiles[] = ['Entrance Survey', $count('SELECT COUNT(*) FROM entrance WHERE ' . site_where('site_id')), 'analisis.php?jenis=entrance'];
        $tiles[] = ['Exit Survey', $count('SELECT COUNT(*) FROM ext WHERE ' . site_where('site_id')), 'analisis.php?jenis=exit'];
    }
    if ($can('lecturer.students')) {
        $tiles[] = ['Jumlah pelajar', $count("SELECT COUNT(*) FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '1' AND " . site_where('site_id')), 'rekodpelajarpensyarah.php'];
        $tiles[] = ['Pelajar online', $count("SELECT COUNT(*) FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '1' AND status = '1' AND " . site_where('site_id')), 'rekodpelajarpensyarah.php'];
    }
}

$visits = [];
foreach (['Login pelajar' => 8, 'Login pensyarah' => 10, 'Jumlah pelawat' => 5] as $label => $row) {
    $visits[$label] = $count("SELECT COALESCE(SUM(access_counter), 0) FROM visitor WHERE id = $row");
}
$max = max(1, max($visits));

shell_start('Dashboard', 'dashboard.php');
echo '<div class="page-head"><h1>Dashboard</h1><p>Selamat datang, ' . eh($role === 'admin' ? $_SESSION['uname'] : $_SESSION['fullname']) . '.</p></div>';
if ($buttons) {
    echo '<div class="actions" style="margin-bottom:16px">';
    foreach ($buttons as [$label, $href]) {
        echo '<a class="btn btn-primary" href="' . $href . '"><i class="fa fa-pencil"></i> ' . eh($label) . '</a>';
    }
    echo '</div>';
}
if ($tiles) {
    echo '<div class="tiles">';
    foreach ($tiles as [$label, $value, $href]) {
        echo '<a class="card stats-link" href="' . $href . '"><strong>' . (int) $value . '</strong>' . eh($label) . '</a>';
    }
    echo '</div>';
}
echo '<div class="card"><h2>Log Sistem</h2>';
foreach ($visits as $label => $value) {
    echo eh($label) . ' <strong class="pull-right">' . $value . '</strong><span class="bar" style="width:' . round($value / $max * 100) . '%"></span>';
}
echo '</div>';
shell_end();
