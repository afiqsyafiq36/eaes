<?php
/**
 * Position & permission untuk akaun admin (RBAC).
 * System Engineer sentiasa ada semua permission. Semakan dibuat di server.
 */
const EAES_PERMISSIONS = [
    'survey.view' => 'Lihat rekod & analisis survey',
    'survey.delete' => 'Padam rekod survey',
    'user.view' => 'Lihat pengguna',
    'user.manage' => 'Tambah & edit pengguna',
    'user.reset' => 'Reset kata laluan pengguna',
    'user.delete' => 'Padam pengguna',
    'course.view' => 'Lihat kursus',
    'course.manage' => 'Tambah, edit & padam kursus',
    'office.view' => 'Overview & Pejabat Maya',
    'admin.manage' => 'Urus akaun admin',
    'log.view' => 'Lihat log tindakan',
];
// Khusus System Engineer, tidak boleh diberi kepada position lain
const EAES_ENGINEER_ONLY = ['role.manage', 'system.view', 'site.manage'];

// Modul untuk paparan Access Control: tajuk, ikon, permission
const EAES_MODULES = [
    ['Survey', 'fa-bar-chart', ['survey.view', 'survey.delete']],
    ['Pengguna', 'fa-users', ['user.view', 'user.manage', 'user.reset', 'user.delete']],
    ['Kursus', 'fa-book', ['course.view', 'course.manage']],
    ['Overview & Pejabat Maya', 'fa-building', ['office.view']],
    ['Pentadbiran', 'fa-lock', ['admin.manage', 'log.view']],
];

// Akses pensyarah dan pelajar. Semua dibenarkan secara lalai; boleh ditutup per pengguna.
const EAES_USER_PERMISSIONS = [
    'form.entrance' => 'Isi Entrance Survey',
    'form.exit' => 'Isi Exit Survey',
    'record.own' => 'Lihat rekod survey sendiri',
    'lecturer.analysis' => 'Analisis & laporan survey',
    'lecturer.students' => 'Lihat rekod pelajar',
];
const EAES_USER_MODULES = [
    'pelajar' => [['Borang Survey', 'fa-file-text', ['form.entrance', 'form.exit']], ['Rekod Saya', 'fa-inbox', ['record.own']]],
    'pensyarah' => [['Analisis & Laporan', 'fa-bar-chart', ['lecturer.analysis']], ['Rekod Pelajar', 'fa-users', ['lecturer.students']]],
];
const EAES_USER_PAGES = [
    'borangent' => 'form.entrance', 'borangexit' => 'form.exit', 'rekodent' => 'record.own', 'rekodext' => 'record.own',
    'entpensyarah' => 'lecturer.analysis', 'extpensyarah' => 'lecturer.analysis', 'entextpensyarah' => 'lecturer.analysis',
    'rekodpelajarpensyarah' => 'lecturer.students', 'fetch_pelajar' => 'lecturer.students',
];

// Page admin yang memerlukan permission (page lain terbuka kepada semua admin)
const EAES_PAGE_PERMISSION = [
    'detailuser' => 'user.view', 'fetch_user' => 'user.view',
    'addPelajar' => 'user.manage', 'addPensyarah' => 'user.manage', 'tambahPelajar' => 'user.manage',
    'tambahPensyarah' => 'user.manage', 'edituser' => 'user.manage', 'simpaneditadmin2' => 'user.manage',
    'resetuser' => 'user.reset', 'deleteuser' => 'user.delete',
    'detailcourse' => 'course.view',
    'addCourse' => 'course.manage', 'simpaneditadmin' => 'course.manage', 'deleteadmin' => 'course.manage',
    'ent' => 'survey.view', 'ext' => 'survey.view', 'entext' => 'survey.view', 'total' => 'survey.view', 'total2' => 'survey.view',
    'deletesurvey1' => 'survey.delete', 'deletesurvey2' => 'survey.delete', 'resetVisitor' => 'survey.delete',
    'office' => 'office.view', 'overview' => 'office.view', 'overview_data' => 'office.view',
    'admins' => 'admin.manage', 'auditlog' => 'log.view', 'sites' => 'site.manage',
];
// POST yang direkod dalam log
const EAES_LOGGED = [
    'tambahPelajar' => 'Tambah pelajar', 'tambahPensyarah' => 'Tambah pensyarah', 'simpaneditadmin2' => 'Edit pengguna',
    'resetuser' => 'Reset kata laluan pengguna', 'deleteuser' => 'Padam pengguna',
    'addCourse' => 'Tambah kursus', 'simpaneditadmin' => 'Edit kursus', 'deleteadmin' => 'Padam kursus',
    'deletesurvey1' => 'Padam rekod entrance', 'deletesurvey2' => 'Padam rekod exit', 'resetVisitor' => 'Reset kiraan pelawat',
    'simpaneditadmin1' => 'Kemaskini profil sendiri',
];
// Direkod selepas kata laluan disahkan
const EAES_LOG_AFTER_CONFIRM = ['resetuser', 'deleteuser', 'deleteadmin', 'deletesurvey1', 'deletesurvey2'];

// Tab dalam page Akses Admin yang dibenarkan untuk position semasa
function rbac_tabs()
{
    $tabs = ['admin.manage' => ['admins.php', 'Access Control'], 'site.manage' => ['sites.php', 'Site'], 'log.view' => ['auditlog.php', 'Log']];
    return array_values(array_filter($tabs, 'eaes_can', ARRAY_FILTER_USE_KEY));
}

function rbac_script()
{
    return basename($_SERVER['SCRIPT_NAME'], '.php');
}

function rbac_query($db, $sql, $types = '', ...$values)
{
    $stmt = mysqli_prepare($db, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$values);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function rbac_setup($db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS positions (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL UNIQUE, name VARCHAR(80) NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS position_permissions (position_id INT NOT NULL, permission VARCHAR(40) NOT NULL, PRIMARY KEY (position_id, permission)) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS admin_positions (admin_id INT PRIMARY KEY, position_id INT NOT NULL) $options");
    // Akses khusus seorang admin; tiada baris bermaksud ikut position
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS admin_access (admin_id INT PRIMARY KEY, permissions VARCHAR(500) NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS user_access (user_id INT PRIMARY KEY, permissions VARCHAR(500) NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS audit_log (id INT AUTO_INCREMENT PRIMARY KEY, at INT NOT NULL, actor VARCHAR(80) NOT NULL, action VARCHAR(80) NOT NULL, target VARCHAR(160) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL DEFAULT '') $options");
    if (rbac_query($db, 'SELECT 1 FROM positions LIMIT 1')) {
        return;
    }
    $all = array_keys(EAES_PERMISSIONS);
    $seed = [
        'engineer' => ['EAES System Engineer', []],
        'super' => ['Super Admin', $all],
        'program' => ['Admin Program', ['survey.view', 'user.view', 'user.manage', 'user.reset', 'course.view', 'course.manage', 'office.view']],
        'viewer' => ['Viewer', ['survey.view', 'user.view', 'course.view', 'office.view']],
    ];
    foreach ($seed as $code => [$name, $permissions]) {
        rbac_query($db, 'INSERT IGNORE INTO positions (code, name) VALUES (?, ?)', 'ss', $code, $name);
        $id = (int) rbac_query($db, 'SELECT id FROM positions WHERE code = ?', 's', $code)[0]['id'];
        foreach ($permissions as $permission) {
            rbac_query($db, 'INSERT IGNORE INTO position_permissions (position_id, permission) VALUES (?, ?)', 'is', $id, $permission);
        }
    }
}

function rbac_position_permissions($db, $position)
{
    if ($position['code'] === 'engineer') {
        return array_merge(array_keys(EAES_PERMISSIONS), EAES_ENGINEER_ONLY);
    }
    return array_column(rbac_query($db, 'SELECT permission FROM position_permissions WHERE position_id = ?', 'i', (int) $position['id']), 'permission');
}

// Position seorang admin. Jika belum ada System Engineer, admin yang sedang log masuk menjadi yang pertama.
function rbac_position($db, $admin_id)
{
    rbac_setup($db);
    $engineers = rbac_query($db, "SELECT 1 FROM admin_positions ap JOIN positions p ON p.id = ap.position_id JOIN admin a ON a.id = ap.admin_id WHERE p.code = 'engineer' LIMIT 1");
    if (!$engineers && (int) ($_SESSION['id'] ?? 0) === (int) $admin_id) {
        rbac_query($db, "REPLACE INTO admin_positions (admin_id, position_id) SELECT ?, id FROM positions WHERE code = 'engineer'", 'i', (int) $admin_id);
    }
    // Admin sedia ada tanpa position kekal dengan akses penuh sebagai Super Admin
    rbac_query($db, "INSERT IGNORE INTO admin_positions (admin_id, position_id) SELECT ?, id FROM positions WHERE code = 'super'", 'i', (int) $admin_id);
    return rbac_query($db, 'SELECT p.* FROM admin_positions ap JOIN positions p ON p.id = ap.position_id WHERE ap.admin_id = ?', 'i', (int) $admin_id)[0];
}

function rbac_admin_override($db, $admin_id)
{
    rbac_setup($db);
    $row = rbac_query($db, 'SELECT permissions FROM admin_access WHERE admin_id = ?', 'i', (int) $admin_id)[0] ?? null;
    return $row ? array_values(array_intersect(array_keys(EAES_PERMISSIONS), explode(',', $row['permissions']))) : null;
}

// Akses sebenar seorang admin
function rbac_admin_permissions($db, $admin_id)
{
    $position = rbac_position($db, $admin_id);
    $override = $position['code'] === 'engineer' ? null : rbac_admin_override($db, $admin_id);
    return $override ?? rbac_position_permissions($db, $position);
}

function rbac_role_permissions($role)
{
    return array_merge([], ...array_column(EAES_USER_MODULES[$role] ?? [], 2));
}

function rbac_user_permissions($db, $user_id, $role)
{
    rbac_setup($db);
    $all = rbac_role_permissions($role);
    $row = rbac_query($db, 'SELECT permissions FROM user_access WHERE user_id = ?', 'i', (int) $user_id)[0] ?? null;
    return $row ? array_values(array_intersect($all, explode(',', $row['permissions']))) : $all;
}

// Semakan akses untuk pensyarah dan pelajar
function rbac_user_guard($db)
{
    if (!rbac_query($db, 'SELECT 1 FROM user WHERE id = ?', 'i', (int) $_SESSION['id'])) {
        $_SESSION = [];
        header('Location: userlogin.php');
        exit;
    }
    $needed = EAES_USER_PAGES[rbac_script()] ?? '';
    if ($needed !== '' && !in_array($needed, rbac_user_permissions($db, $_SESSION['id'], $_SESSION['role']), true)) {
        http_response_code(403);
        exit('<meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px sans-serif;padding:24px">Akaun anda tidak diberi akses ke page ini. <a href="dashboard' . $_SESSION['role'] . '.php">Kembali ke Dashboard</a></p>');
    }
}

function rbac_permissions($db)
{
    static $mine = null;
    if ($mine === null) {
        $mine = rbac_admin_permissions($db, (int) $_SESSION['id']);
    }
    return $mine;
}

function eaes_can($permission)
{
    global $hubung;
    return ($_SESSION['role'] ?? '') === 'admin' && in_array($permission, rbac_permissions($hubung), true);
}

function audit_write($db, $action, $target = '')
{
    rbac_setup($db);
    rbac_query(
        $db,
        'INSERT INTO audit_log (at, actor, action, target, ip) VALUES (?, ?, ?, ?, ?)',
        'issss',
        time(),
        (string) ($_SESSION['uname'] ?? ''),
        $action,
        mb_substr((string) $target, 0, 160),
        (string) ($_SERVER['REMOTE_ADDR'] ?? '')
    );
}

function audit_request($db)
{
    $script = rbac_script();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset(EAES_LOGGED[$script])) {
        return;
    }
    $target = [];
    foreach (['id_del', 'id_delete', 'id_reset', 'papa2', 'idpat', 'matrik', 'kodkursus'] as $key) {
        if (!empty($_POST[$key]) && is_string($_POST[$key])) {
            $target[] = "$key=" . $_POST[$key];
        }
    }
    audit_write($db, EAES_LOGGED[$script], implode(' ', $target));
}

function rbac_guard($db)
{
    // Akaun yang telah dipadam tidak boleh terus guna session lama
    if (!rbac_query($db, 'SELECT 1 FROM admin WHERE id = ?', 'i', (int) $_SESSION['id'])) {
        $_SESSION = [];
        header('Location: adminlogin.php');
        exit;
    }
    $needed = EAES_PAGE_PERMISSION[rbac_script()] ?? '';
    if ($needed !== '' && !eaes_can($needed)) {
        http_response_code(403);
        exit('<meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px sans-serif;padding:24px">Position anda tidak mempunyai akses untuk tindakan ini. <a href="dashboardadmin.php">Kembali ke Dashboard</a></p>');
    }
    site_guard($db);
    if (!in_array(rbac_script(), EAES_LOG_AFTER_CONFIRM, true)) {
        audit_request($db);
    }
}

// Seseorang hanya boleh urus position yang permissionnya tidak melebihi miliknya
function rbac_covers($db, $position)
{
    return !array_diff(rbac_position_permissions($db, $position), rbac_permissions($db));
}
