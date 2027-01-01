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
    'admin.manage' => 'Access Control (urus pengguna & akses)',
    'log.view' => 'Lihat log tindakan',
];
// Khusus System Engineer, tidak boleh diberi kepada position lain
const EAES_ENGINEER_ONLY = ['role.manage', 'system.view', 'site.manage'];

// Akses borang, rekod sendiri dan pensyarah
const EAES_USER_PERMISSIONS = [
    'form.entrance' => 'Isi Entrance Survey',
    'form.exit' => 'Isi Exit Survey',
    'record.own' => 'Lihat rekod survey sendiri',
    'lecturer.analysis' => 'Analisis & laporan (site sendiri)',
    'lecturer.students' => 'Lihat rekod pelajar',
];
// Cost & Budget: satu permission bagi setiap menu. Tiada position lalai yang mendapatnya kecuali System Engineer.
const EAES_COST_PERMISSIONS = [
    'cost.overview' => 'Overview',
    'cost.list' => 'List',
    'cost.collect' => 'Kutipan',
    'cost.customers' => 'Pelanggan',
    'cost.report' => 'Report',
    'cost.logs' => 'Logs',
    'cost.settings' => 'Settings',
];

// IoT: mengawal peranti fizikal, jadi hanya diberi secara jelas
const EAES_IOT_PERMISSIONS = [
    'iot.tools' => 'Tools',
];

// Semua akaun boleh dibuka atau ditutup untuk setiap permission
const EAES_ALL_PERMISSIONS = EAES_PERMISSIONS + EAES_USER_PERMISSIONS + EAES_COST_PERMISSIONS + EAES_IOT_PERMISSIONS;

// Modul untuk paparan Access Control: tajuk, ikon, permission
const EAES_MODULES = [
    ['Borang Survey', 'fa-file-text', ['form.entrance', 'form.exit']],
    ['Rekod Saya', 'fa-inbox', ['record.own']],
    ['Analisis Pensyarah', 'fa-line-chart', ['lecturer.analysis', 'lecturer.students']],
    ['Survey', 'fa-bar-chart', ['survey.view', 'survey.delete']],
    ['Pengguna', 'fa-users', ['user.view', 'user.manage', 'user.reset', 'user.delete']],
    ['Kursus', 'fa-book', ['course.view', 'course.manage']],
    ['Overview & Pejabat Maya', 'fa-building', ['office.view']],
    ['Cost & Budget', 'fa-money', ['cost.overview', 'cost.list', 'cost.collect', 'cost.customers', 'cost.report', 'cost.logs', 'cost.settings']],
    ['IoT', 'fa-wifi', ['iot.tools']],
    ['Pentadbiran', 'fa-lock', ['admin.manage', 'log.view']],
];
const EAES_USER_PAGES = [
    'borangent' => 'form.entrance', 'borangexit' => 'form.exit', 'rekodent' => 'record.own', 'rekodext' => 'record.own',
    'rekodpelajarpensyarah' => 'lecturer.students', 'fetch_pelajar' => 'lecturer.students',
];
// Position lalai mengikut role akaun (level)
const EAES_DEFAULT_POSITION = [1 => 'student', 2 => 'lecturer', 3 => 'super'];

// Page admin yang memerlukan permission (page lain terbuka kepada semua admin)
const EAES_PAGE_PERMISSION = [
    'settings' => 'cost.settings',
    'iot_tools' => 'iot.tools',
    'cost_overview' => 'cost.overview', 'cost_list' => 'cost.list', 'cost_list_datatable' => 'cost.list', 'cost_receipt' => 'cost.list',
    'cost_collect' => 'cost.collect', 'cost_customers' => 'cost.customers',
    'cost_report' => 'cost.report', 'cost_logs' => 'cost.logs', 'cost_logs_datatable' => 'cost.logs',
    'detailuser' => 'user.view', 'fetch_user' => 'user.view',
    'addPelajar' => 'user.manage', 'addPensyarah' => 'user.manage', 'tambahPelajar' => 'user.manage',
    'tambahPensyarah' => 'user.manage', 'edituser' => 'user.manage', 'simpaneditadmin2' => 'user.manage',
    'resetuser' => 'user.reset', 'deleteuser' => 'user.delete',
    'detailcourse' => 'course.view',
    'addCourse' => 'course.manage', 'simpaneditadmin' => 'course.manage', 'deleteadmin' => 'course.manage',
    'total' => 'survey.view', 'total2' => 'survey.view',
    'deletesurvey1' => 'survey.delete', 'deletesurvey2' => 'survey.delete', 'resetVisitor' => 'survey.delete',
    'office' => 'office.view', 'overview' => 'office.view', 'overview_data' => 'office.view',
    'approvals' => 'user.manage', 'admins' => 'admin.manage', 'user_add' => 'admin.manage', 'positions_list' => 'role.manage', 'positions_list_datatable' => 'role.manage', 'auditlog' => 'log.view', 'sites' => 'site.manage',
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
    $tabs = ['admin.manage' => ['admins.php', 'Access Control'], 'user.manage' => ['approvals.php', 'Permohonan'], 'role.manage' => ['positions_list.php', 'Position'], 'site.manage' => ['sites.php', 'Site'], 'log.view' => ['auditlog.php', 'Log']];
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
    $all = array_keys(EAES_PERMISSIONS);
    $seed = [
        'engineer' => ['EAES System Engineer', []],
        'super' => ['Super Admin', $all],
        'program' => ['Admin Program', ['survey.view', 'user.view', 'user.manage', 'user.reset', 'course.view', 'course.manage', 'office.view']],
        'viewer' => ['Viewer', ['survey.view', 'user.view', 'course.view', 'office.view']],
        'lecturer' => ['Pensyarah', ['lecturer.analysis', 'lecturer.students']],
        'student' => ['Pelajar', ['form.entrance', 'form.exit', 'record.own']],
    ];
    $have = array_column(rbac_query($db, 'SELECT code FROM positions'), 'code');
    foreach ($seed as $code => [$name, $permissions]) {
        if (in_array($code, $have, true)) {
            continue;
        }
        rbac_query($db, 'INSERT IGNORE INTO positions (code, name) VALUES (?, ?)', 'ss', $code, $name);
        $id = (int) rbac_query($db, 'SELECT id FROM positions WHERE code = ?', 's', $code)[0]['id'];
        foreach ($permissions as $permission) {
            rbac_query($db, 'INSERT IGNORE INTO position_permissions (position_id, permission) VALUES (?, ?)', 'is', $id, $permission);
        }
    }
    // Tetapan akses pelajar/pensyarah yang lama dipindah ke jadual yang sama
    if (rbac_query($db, 'SELECT 1 FROM user_access LIMIT 1')) {
        mysqli_query($db, 'INSERT IGNORE INTO admin_access (admin_id, permissions) SELECT user_id, permissions FROM user_access');
        mysqli_query($db, 'DELETE FROM user_access');
    }
}

function rbac_position_permissions($db, $position)
{
    if ($position['code'] === 'engineer') {
        return array_merge(array_keys(EAES_PERMISSIONS), array_keys(EAES_COST_PERMISSIONS), array_keys(EAES_IOT_PERMISSIONS), EAES_ENGINEER_ONLY);
    }
    return array_column(rbac_query($db, 'SELECT permission FROM position_permissions WHERE position_id = ?', 'i', (int) $position['id']), 'permission');
}

// Position sesuatu akaun. Jika belum ada System Engineer, admin yang sedang log masuk menjadi yang pertama.
// (Jadual admin_positions, admin_access dan admin_sites dipakai untuk semua akaun.)
function rbac_position($db, $id)
{
    rbac_setup($db);
    $level = (int) (rbac_query($db, 'SELECT level FROM akaun WHERE id = ?', 'i', (int) $id)[0]['level'] ?? 1);
    if ($level === 3 && (int) ($_SESSION['id'] ?? 0) === (int) $id) {
        $engineers = rbac_query($db, "SELECT 1 FROM admin_positions ap JOIN positions p ON p.id = ap.position_id JOIN akaun a ON a.id = ap.admin_id WHERE p.code = 'engineer' AND a.level = 3 LIMIT 1");
        if (!$engineers) {
            rbac_query($db, "REPLACE INTO admin_positions (admin_id, position_id) SELECT ?, id FROM positions WHERE code = 'engineer'", 'i', (int) $id);
        }
    }
    rbac_query($db, 'INSERT IGNORE INTO admin_positions (admin_id, position_id) SELECT ?, id FROM positions WHERE code = ?', 'is', (int) $id, EAES_DEFAULT_POSITION[$level] ?? 'student');
    return rbac_query($db, 'SELECT p.* FROM admin_positions ap JOIN positions p ON p.id = ap.position_id WHERE ap.admin_id = ?', 'i', (int) $id)[0];
}

function rbac_admin_override($db, $id)
{
    rbac_setup($db);
    $row = rbac_query($db, 'SELECT permissions FROM admin_access WHERE admin_id = ?', 'i', (int) $id)[0] ?? null;
    return $row ? array_values(array_intersect(array_keys(EAES_ALL_PERMISSIONS), explode(',', $row['permissions']))) : null;
}

// Akses sebenar sesuatu akaun
function rbac_admin_permissions($db, $id)
{
    $position = rbac_position($db, $id);
    $override = $position['code'] === 'engineer' ? null : rbac_admin_override($db, $id);
    return $override ?? rbac_position_permissions($db, $position);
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
    return !empty($_SESSION['role']) && in_array($permission, rbac_permissions($hubung), true);
}

// Permission yang boleh diberi oleh pengguna semasa kepada orang lain
function rbac_grantable($db)
{
    $mine = rbac_permissions($db);
    // Cost & Budget boleh diberi kepada sesiapa: setiap akaun hanya nampak rekodnya sendiri
    $grant = array_merge($mine, ['form.entrance', 'form.exit', 'record.own'], array_keys(EAES_COST_PERMISSIONS));
    if (in_array('survey.view', $mine, true)) {
        $grant[] = 'lecturer.analysis';
    }
    if (in_array('user.view', $mine, true)) {
        $grant[] = 'lecturer.students';
    }
    return array_values(array_unique($grant));
}

// Seseorang hanya boleh urus akaun yang akses dan sitenya tidak melebihi miliknya
function rbac_manageable($db, $id)
{
    $row = rbac_query($db, 'SELECT level, site_id FROM akaun WHERE id = ?', 'i', (int) $id)[0] ?? null;
    if (!$row || array_diff(rbac_admin_permissions($db, $id), rbac_grantable($db))) {
        return false;
    }
    $mine = site_allowed($db);
    if ($mine === null) {
        return true;
    }
    $theirs = site_of_account($db, $id);
    return $theirs && !array_diff($theirs, $mine);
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

function rbac_deny($message)
{
    http_response_code(403);
    exit('<meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px sans-serif;padding:24px">' . $message . ' <a href="dashboard.php">Kembali ke Dashboard</a></p>');
}

function rbac_guard($db)
{
    // Akaun yang telah dipadam tidak boleh terus guna session lama
    $levels = ['admin' => 'level = 3', 'pensyarah' => 'level = 2', 'pelajar' => 'level = 1'];
    if (!rbac_query($db, 'SELECT 1 FROM akaun WHERE id = ? AND ' . $levels[$_SESSION['role']], 'i', (int) $_SESSION['id'])) {
        $_SESSION = [];
        header('Location: userlogin.php');
        exit;
    }
    // Borang dan rekod sendiri dikaitkan ikut nama
    if (empty($_SESSION['fullname'])) {
        $_SESSION['fullname'] = $_SESSION['uname'] ?? '';
    }
    $script = rbac_script();
    $needed = EAES_PAGE_PERMISSION[$script] ?? (EAES_USER_PAGES[$script] ?? '');
    if ($needed !== '' && !eaes_can($needed)) {
        rbac_deny('Akaun anda tidak diberi akses ke page ini.');
    }
    // Tindakan terhadap akaun lain: tidak boleh sasarkan akaun yang lebih berkuasa
    $targets = ['resetuser' => 'id_reset', 'deleteuser' => 'id_del', 'simpaneditadmin2' => 'papa2', 'edituser' => 'id_edit'];
    if (isset($targets[$script])) {
        $id = (int) ($_POST[$targets[$script]] ?? ($_GET[$targets[$script]] ?? 0));
        if ($id && ($id === (int) $_SESSION['id'] || !rbac_manageable($db, $id))) {
            rbac_deny('Anda tidak boleh urus akaun ini.');
        }
    }
    site_guard($db);
    if (!in_array($script, EAES_LOG_AFTER_CONFIRM, true)) {
        audit_request($db);
    }
}

// Seseorang hanya boleh urus position yang permissionnya boleh diberinya
function rbac_covers($db, $position)
{
    return !array_diff(rbac_position_permissions($db, $position), rbac_grantable($db));
}
