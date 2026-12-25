<?php
/**
 * Skop data ikut site. Position menentukan boleh buat apa; site menentukan pada data mana.
 * Admin tanpa tetapan site (dan System Engineer) nampak semua. Pensyarah nampak site sendiri.
 */
function site_setup($db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS sites (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($db, "INSERT IGNORE INTO sites (id, name) VALUES (1, 'KV DSAZI')");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS admin_sites (admin_id INT NOT NULL, site_id INT NOT NULL, PRIMARY KEY (admin_id, site_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Kursus: 0 = dikongsi semua site
    $column = mysqli_query($db, "SHOW COLUMNS FROM kursus LIKE 'site_id'");
    if ($column && mysqli_num_rows($column) === 0) {
        mysqli_query($db, "ALTER TABLE kursus ADD COLUMN site_id INT NOT NULL DEFAULT 0");
    }
    foreach (['akaun', 'entrance', 'ext', 'activity_history'] as $table) {
        $column = mysqli_query($db, "SHOW COLUMNS FROM `$table` LIKE 'site_id'");
        if ($column && mysqli_num_rows($column) === 0) {
            mysqli_query($db, "ALTER TABLE `$table` ADD COLUMN site_id INT NOT NULL DEFAULT 1");
        }
    }
}

function site_names($db)
{
    site_setup($db);
    $names = [];
    foreach (mysqli_fetch_all(mysqli_query($db, 'SELECT id, name FROM sites ORDER BY id'), MYSQLI_ASSOC) as $row) {
        $names[(int) $row['id']] = $row['name'];
    }
    return $names;
}

function site_of_user($db, $id)
{
    site_setup($db);
    $row = mysqli_fetch_row(mysqli_query($db, 'SELECT site_id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE id = ' . (int) $id));
    return $row ? (int) $row[0] : 1;
}

function site_of_admin($db, $id)
{
    site_setup($db);
    $rows = mysqli_fetch_all(mysqli_query($db, 'SELECT site_id FROM admin_sites WHERE admin_id = ' . (int) $id));
    return array_map('intval', array_column($rows, 0));
}

// Semua site sesuatu akaun; kosong bermaksud semua site
function site_of_account($db, $id)
{
    $own = site_of_admin($db, $id);
    if ($own) {
        return $own;
    }
    $row = mysqli_fetch_row(mysqli_query($db, 'SELECT level, site_id FROM akaun WHERE id = ' . (int) $id));
    return $row && (int) $row[0] !== 3 ? [(int) $row[1]] : [];
}

// null bermaksud semua site
function site_allowed($db)
{
    if (empty($_SESSION['role'])) {
        return null;
    }
    if (rbac_position($db, (int) $_SESSION['id'])['code'] === 'engineer') {
        return null;
    }
    return site_of_account($db, $_SESSION['id']) ?: null;
}

// Site untuk rekod survey baharu: site kursus jika dibenarkan, jika tidak site utama pengguna
function survey_site($db, $code)
{
    $stmt = mysqli_prepare($db, 'SELECT site_id FROM kursus WHERE kodkursus = ?');
    mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $course = (int) (mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0] ?? 0);
    $allowed = site_allowed($db);
    if ($course && ($allowed === null || in_array($course, $allowed, true))) {
        return $course;
    }
    $row = mysqli_fetch_row(mysqli_query($db, 'SELECT site_id FROM akaun WHERE id = ' . (int) $_SESSION['id']));
    $main = $row ? (int) $row[0] : 1;
    return $allowed === null || in_array($main, $allowed, true) ? $main : (int) $allowed[0];
}

// Syarat SQL untuk senarai: site yang dibenarkan, ditapis oleh pilihan dropdown
function site_where($column)
{
    global $hubung;
    site_setup($hubung);
    $allowed = site_allowed($hubung);
    $chosen = (int) ($_SESSION['site_filter'] ?? 0);
    if ($chosen && ($allowed === null || in_array($chosen, $allowed, true))) {
        $allowed = [$chosen];
    }
    return $allowed === null ? '1=1' : $column . ' IN (' . implode(',', array_map('intval', $allowed)) . ')';
}

function site_for_new($db, $posted)
{
    $allowed = site_allowed($db) ?? array_keys(site_names($db));
    $posted = (int) $posted;
    return in_array($posted, $allowed, true) ? $posted : (int) reset($allowed);
}

// Syarat SQL untuk senarai kursus: kursus dikongsi + site sendiri
function course_where()
{
    global $hubung;
    site_setup($hubung);
    if (($_SESSION['role'] ?? '') === 'pelajar') {
        return 'site_id IN (' . implode(',', array_merge([0], site_allowed($hubung) ?? [site_of_user($hubung, $_SESSION['id'])])) . ')';
    }
    $sites = site_where('site_id');
    return $sites === '1=1' ? $sites : "(site_id = 0 OR $sites)";
}

function course_site_for_new($db, $posted)
{
    if (site_allowed($db) !== null) {
        return site_for_new($db, $posted);
    }
    return isset(site_names($db)[(int) $posted]) ? (int) $posted : 0;
}

// Medan pilihan site untuk borang tambah pengguna
function site_field($db, $shared = false)
{
    $names = site_names($db);
    $allowed = site_allowed($db);
    $names = $allowed === null ? $names : array_intersect_key($names, array_flip($allowed));
    if ($shared && $allowed === null) {
        $names = [0 => 'Semua site'] + $names;
    }
    if (count($names) < 2) {
        return;
    }
    echo '<div class="form-group"><label>Site</label><select class="form-control" name="site_id">';
    foreach ($names as $id => $name) {
        echo '<option value="' . $id . '">' . eh($name) . '</option>';
    }
    echo '</select></div>';
}

// Tolak tindakan terhadap rekod di luar site admin (senarai sahaja tidak cukup)
function site_guard($db)
{
    $targets = [
        'resetuser' => ['id_reset', 'akaun', 'id'], 'deleteuser' => ['id_del', 'akaun', 'id'],
        'simpaneditadmin2' => ['papa2', 'akaun', 'id'], 'edituser' => ['id_edit', 'akaun', 'id'],
        'deletesurvey1' => ['id_delete', 'entrance', 'idEnt'], 'deletesurvey2' => ['id_delete', 'ext', 'idExt'],
        'deleteadmin' => ['id_del', 'kursus', 'idkursus'], 'simpaneditadmin' => ['idpat', 'kursus', 'idkursus'],
    ];
    $script = rbac_script();
    $allowed = isset($targets[$script]) ? site_allowed($db) : null;
    if ($allowed === null) {
        return;
    }
    [$key, $table, $column] = $targets[$script];
    $id = (int) ($_POST[$key] ?? ($_GET[$key] ?? 0));
    $row = mysqli_fetch_row(mysqli_query($db, "SELECT site_id FROM $table WHERE $column = $id"));
    if ($row && !in_array((int) $row[0], $allowed, true)) {
        http_response_code(403);
        exit('<p style="font:16px sans-serif;padding:24px">Rekod ini bukan dalam site anda. <a href="dashboard.php">Kembali</a></p>');
    }
}
