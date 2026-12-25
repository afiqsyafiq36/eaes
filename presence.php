<?php
// Kehadiran pengguna dan statistik browser. Masa disimpan sebagai epoch supaya bebas zon masa.
const PRESENCE_GONE = 90;   // tiada isyarat: unavailable
const PRESENCE_IDLE = 180;  // page terbuka tapi tidak disentuh: idle

function presence_tables($db)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS presence (
        role VARCHAR(10) NOT NULL, user_id INT NOT NULL,
        last_seen INT NOT NULL, last_active INT NOT NULL,
        room VARCHAR(10) NOT NULL DEFAULT 'lobby',
        PRIMARY KEY (role, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $column = mysqli_query($db, "SHOW COLUMNS FROM presence LIKE 'room'");
    if ($column && mysqli_num_rows($column) === 0) {
        mysqli_query($db, "ALTER TABLE presence ADD COLUMN room VARCHAR(10) NOT NULL DEFAULT 'lobby'");
    }
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS login_log (
        id INT AUTO_INCREMENT PRIMARY KEY, role VARCHAR(10) NOT NULL,
        browser VARCHAR(20) NOT NULL, device VARCHAR(10) NOT NULL, logged_at INT NOT NULL,
        INDEX idx_time (logged_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $column = mysqli_query($db, "SHOW COLUMNS FROM login_log LIKE 'site_id'");
    if ($column && mysqli_num_rows($column) === 0) {
        mysqli_query($db, "ALTER TABLE login_log ADD COLUMN site_id INT NOT NULL DEFAULT 1");
    }
}

// Nama page -> bilik dalam pejabat maya
function room_for($page)
{
    $rooms = [
        'survey' => '/^borang(ent|exit)\.php$/',
        'rekod' => '/^(rekod\w*|ent|ext|entext\w*|entpensyarah|extpensyarah|total2?)\.php$/',
        'profil' => '/^(profile\w+|editprofileadmin)\.php$/',
        'urus' => '/^(add\w+|detail\w+|overview|office)\.php$/',
    ];
    foreach ($rooms as $room => $pattern) {
        if (preg_match($pattern, $page)) {
            return $room;
        }
    }
    return 'lobby';
}

function presence_beat($db, $role, $user_id, $active, $room = 'lobby')
{
    $now = time();
    $sql = 'INSERT INTO presence (role, user_id, last_seen, last_active, room) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), room = VALUES(room)' . ($active ? ', last_active = VALUES(last_active)' : '');
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) {
        presence_tables($db);
        $stmt = mysqli_prepare($db, $sql);
    }
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'siiis', $role, $user_id, $now, $now, $room);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function presence_leave($db, $role, $user_id)
{
    presence_tables($db);
    $stmt = mysqli_prepare($db, 'DELETE FROM presence WHERE role = ? AND user_id = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $role, $user_id);
        mysqli_stmt_execute($stmt);
    }
}

// Hanya keluarga browser dan jenis peranti disimpan, bukan user-agent penuh
function client_info($ua)
{
    $browser = 'Lain-lain';
    foreach (['Edge' => '/Edg/', 'Opera' => '/OPR|Opera/', 'Samsung' => '/SamsungBrowser/', 'Firefox' => '/Firefox|FxiOS/', 'Chrome' => '/Chrome|CriOS/', 'Safari' => '/Safari/'] as $name => $re) {
        if (preg_match($re, $ua)) {
            $browser = $name;
            break;
        }
    }
    $device = preg_match('/iPad|Tablet/i', $ua) ? 'Tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'Telefon' : 'Desktop');
    return [$browser, $device];
}

function record_login($db, $role, $user_id)
{
    presence_tables($db);
    [$browser, $device] = client_info($_SERVER['HTTP_USER_AGENT'] ?? '');
    $now = time();
    require_once __DIR__ . '/site.php';
    // Admin tanpa had site direkod sebagai 0
    $site = $role === 'admin' ? (site_of_admin($db, $user_id)[0] ?? 0) : site_of_user($db, $user_id);
    $stmt = mysqli_prepare($db, 'INSERT INTO login_log (role, browser, device, logged_at, site_id) VALUES (?, ?, ?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sssii', $role, $browser, $device, $now, $site);
        mysqli_stmt_execute($stmt);
    }
    presence_beat($db, $role, (int) $user_id, true);
}
