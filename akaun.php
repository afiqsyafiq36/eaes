<?php
/**
 * Satu table akaun untuk semua pengguna. level: 1 pelajar, 2 pensyarah, 3 admin.
 * Migrasi berjalan sekali sahaja. Table lama `admin` dan `user` tidak diubah atau dipadam.
 * ID pelajar/pensyarah kekal; ID admin lama ditambah EAES_ADMIN_OFFSET supaya tidak bertindih.
 */
const EAES_ADMIN_OFFSET = 100000;

function akaun_exists($db, $table)
{
    $result = mysqli_query($db, "SHOW TABLES LIKE '" . mysqli_real_escape_string($db, $table) . "'");
    return $result && mysqli_num_rows($result) > 0;
}

function akaun_columns($db, $table)
{
    $columns = [];
    foreach (mysqli_fetch_all(mysqli_query($db, "SHOW COLUMNS FROM `$table`"), MYSQLI_ASSOC) as $column) {
        $columns[$column['Field']] = $column;
    }
    return $columns;
}

function akaun_migrated($db)
{
    return akaun_exists($db, 'migrasi') && mysqli_num_rows(mysqli_query($db, "SELECT 1 FROM migrasi WHERE nama = 'akaun'")) > 0;
}

function akaun_run($db, $sql)
{
    if (!mysqli_query($db, $sql)) {
        throw new RuntimeException(mysqli_error($db));
    }
}

function akaun_count($db, $sql)
{
    $result = mysqli_query($db, $sql);
    if (!$result) {
        throw new RuntimeException(mysqli_error($db));
    }
    return (int) mysqli_fetch_row($result)[0];
}

// Struktur table baharu: salinan `user` ditambah kolum `admin` yang tiada
function akaun_create($db)
{
    akaun_run($db, 'DROP TABLE IF EXISTS akaun');
    akaun_run($db, 'CREATE TABLE akaun LIKE `user`');
    akaun_run($db, 'ALTER TABLE akaun ENGINE=InnoDB');

    // Username/email boleh berulang antara admin dan pengguna
    $unique = [];
    foreach (mysqli_fetch_all(mysqli_query($db, 'SHOW INDEX FROM akaun'), MYSQLI_ASSOC) as $index) {
        if ($index['Key_name'] !== 'PRIMARY' && !$index['Non_unique']) {
            $unique[$index['Key_name']] = true;
        }
    }
    foreach (array_keys($unique) as $name) {
        akaun_run($db, "ALTER TABLE akaun DROP INDEX `$name`");
    }

    $columns = akaun_columns($db, 'akaun');
    foreach (akaun_columns($db, 'admin') as $name => $column) {
        if ($name === 'id') {
            continue;
        }
        if (!isset($columns[$name])) {
            akaun_run($db, "ALTER TABLE akaun ADD COLUMN `$name` {$column['Type']} NULL");
        } elseif (preg_match('/^varchar\((\d+)\)/i', $column['Type'], $new) && preg_match('/^varchar\((\d+)\)/i', $columns[$name]['Type'], $old) && $new[1] > $old[1]) {
            akaun_run($db, "ALTER TABLE akaun MODIFY `$name` {$column['Type']} NULL");
        }
    }
    $extra = ['level' => 'VARCHAR(2)', 'site_id' => 'INT NOT NULL DEFAULT 1', 'last_activity' => 'DATETIME NULL', 'image' => 'VARCHAR(255) NULL', 'notel' => 'VARCHAR(30) NULL'];
    $columns = akaun_columns($db, 'akaun');
    foreach ($extra as $name => $type) {
        if (!isset($columns[$name])) {
            akaun_run($db, "ALTER TABLE akaun ADD COLUMN `$name` $type");
        }
    }
    // Admin tiada kolum pelajar, jadi semua kolum wajib tanpa nilai lalai dibenarkan kosong
    foreach (akaun_columns($db, 'akaun') as $name => $column) {
        if ($column['Null'] === 'NO' && $column['Default'] === null && $column['Key'] !== 'PRI') {
            akaun_run($db, "ALTER TABLE akaun MODIFY `$name` {$column['Type']} NULL");
        }
    }
}

function akaun_copy($db)
{
    $all = akaun_columns($db, 'akaun');
    $users = array_intersect(array_keys(akaun_columns($db, 'user')), array_keys($all));
    $list = '`' . implode('`, `', $users) . '`';
    akaun_run($db, "INSERT INTO akaun ($list) SELECT $list FROM `user`");

    $admins = array_diff(array_intersect(array_keys(akaun_columns($db, 'admin')), array_keys($all)), ['id', 'level']);
    $list = '`' . implode('`, `', $admins) . '`';
    akaun_run($db, 'INSERT INTO akaun (id, level, ' . $list . ') SELECT id + ' . EAES_ADMIN_OFFSET . ", '3', $list FROM `admin`");

    // Sahkan semua akaun dan kata laluan disalin dengan tepat
    $expected = akaun_count($db, 'SELECT COUNT(*) FROM `user`') + akaun_count($db, 'SELECT COUNT(*) FROM `admin`');
    $match = function ($column, $alias) {
        return "BINARY CONVERT(k.$column USING utf8mb4) <=> BINARY CONVERT($alias.$column USING utf8mb4)";
    };
    $same = akaun_count($db, 'SELECT COUNT(*) FROM `user` u JOIN akaun k ON k.id = u.id AND ' . $match('password', 'u') . ' AND ' . $match('username', 'u'))
        + akaun_count($db, 'SELECT COUNT(*) FROM `admin` a JOIN akaun k ON k.id = a.id + ' . EAES_ADMIN_OFFSET . ' AND ' . $match('password', 'a') . ' AND ' . $match('username', 'a'));
    if ($expected !== akaun_count($db, 'SELECT COUNT(*) FROM akaun') || $expected !== $same) {
        throw new RuntimeException('Salinan akaun tidak sepadan');
    }
}

function akaun_migrate($db)
{
    if (akaun_migrated($db)) {
        return;
    }
    // Hanya satu request boleh buat migrasi pada satu masa
    if (!akaun_count($db, "SELECT GET_LOCK('eaes_akaun', 30)")) {
        exit('Sistem sedang dikemas kini. Sila muat semula sebentar lagi.');
    }
    try {
        if (!akaun_migrated($db)) {
            if (akaun_count($db, 'SELECT COALESCE(MAX(id), 0) FROM `user`') >= EAES_ADMIN_OFFSET) {
                throw new RuntimeException('ID pengguna melebihi had');
            }
            akaun_run($db, "SET @mod_lama = @@sql_mode");
            akaun_run($db, "SET SESSION sql_mode = ''");
            akaun_run($db, 'CREATE TABLE IF NOT EXISTS migrasi (nama VARCHAR(40) PRIMARY KEY, pada DATETIME NOT NULL) ENGINE=InnoDB');
            akaun_create($db);

            // Table yang merujuk ID admin; salinan asal disimpan sebagai *_lama
            $where = [
                'admin_positions' => ['admin_id', ''], 'admin_access' => ['admin_id', ''], 'admin_sites' => ['admin_id', ''],
                'google_admin_links' => ['admin_id', ''], 'presence' => ['user_id', " WHERE role = 'admin'"],
                'password_resets' => ['user_id', " WHERE account_type = 'admin'"],
            ];
            foreach (array_keys($where) as $table) {
                if (!akaun_exists($db, $table)) {
                    unset($where[$table]);
                    continue;
                }
                akaun_run($db, "DROP TABLE IF EXISTS {$table}_lama");
                akaun_run($db, "CREATE TABLE {$table}_lama LIKE $table");
                akaun_run($db, "INSERT INTO {$table}_lama SELECT * FROM $table");
                akaun_run($db, "ALTER TABLE $table ENGINE=InnoDB");
            }
            $tokens = akaun_exists($db, 'remember_tokens');

            akaun_run($db, 'START TRANSACTION');
            akaun_copy($db);
            foreach ($where as $table => [$column, $condition]) {
                akaun_run($db, "UPDATE $table SET $column = $column + " . EAES_ADMIN_OFFSET . $condition);
            }
            // Admin perlu log masuk semula sekali
            if ($tokens) {
                akaun_run($db, "DELETE FROM remember_tokens WHERE role = 'admin'");
            }
            akaun_run($db, "INSERT INTO migrasi (nama, pada) VALUES ('akaun', NOW())");
            akaun_run($db, 'COMMIT');
            akaun_run($db, "SET SESSION sql_mode = @mod_lama");
        }
    } catch (Throwable $error) {
        mysqli_query($db, 'ROLLBACK');
        mysqli_query($db, "SELECT RELEASE_LOCK('eaes_akaun')");
        error_log('EAES migrasi akaun gagal: ' . $error->getMessage());
        http_response_code(503);
        exit('<p style="font:16px sans-serif;padding:24px">Sistem sedang dikemas kini. Sila cuba sebentar lagi.</p>');
    }
    mysqli_query($db, "SELECT RELEASE_LOCK('eaes_akaun')");
}
