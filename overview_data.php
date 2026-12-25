<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
$started = microtime(true);
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/presence.php';
require_once __DIR__ . '/shell.php';
session_write_close();
mysqli_report(MYSQLI_REPORT_OFF);
presence_tables($hubung);
site_setup($hubung);

function rows($db, $sql)
{
    $result = @mysqli_query($db, $sql);
    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

$ping = microtime(true);
mysqli_query($hubung, 'SELECT 1');
$db_ms = (microtime(true) - $ping) * 1000;

// Status pengguna
$now = time();
$people = ['online' => [], 'idle' => [], 'offline' => []];
$list = rows($hubung, "
    SELECT CONCAT('u', u.id) AS id, p.room, u.image, u.fullname AS name, IF(u.level = '1', 'Pelajar', 'Pensyarah') AS role, p.last_seen, p.last_active
    FROM (SELECT * FROM akaun WHERE level IN (1,2)) u LEFT JOIN presence p ON p.user_id = u.id AND p.role = IF(u.level = '1', 'pelajar', 'pensyarah')
    WHERE " . site_where('u.site_id') . "
    UNION ALL
    SELECT CONCAT('a', a.id), p.room, a.image, a.username, 'Admin', p.last_seen, p.last_active
    FROM (SELECT * FROM akaun WHERE level = 3) a LEFT JOIN presence p ON p.user_id = a.id AND p.role = 'admin'");
foreach ($list as $row) {
    $state = 'offline';
    if ($row['last_seen'] !== null && $now - $row['last_seen'] <= PRESENCE_GONE) {
        $state = $now - $row['last_active'] <= PRESENCE_IDLE ? 'online' : 'idle';
    }
    $people[$state][] = ['name' => (string) $row['name'], 'role' => $row['role'], 'id' => $row['id'], 'room' => $row['room'] ?? 'lobby', 'image' => avatar_file($row['image'])];
}

// Survey
$score = function ($p) {
    return "AVG(({$p}_C1S1+{$p}_C1S2+{$p}_C1S3+{$p}_C2S1+{$p}_C2S2+{$p}_c2S3+{$p}_C3S1+{$p}_C3S2+{$p}_C3S3)/9)";
};
$courses = [];
foreach (rows($hubung, "SELECT kodkursus, namakursus FROM kursus WHERE " . course_where() . " ORDER BY kodkursus") as $c) {
    $courses[$c['kodkursus']] = ['code' => $c['kodkursus'], 'name' => $c['namakursus'], 'entrance' => 0, 'exit' => 0, 'entranceScore' => 0, 'exitScore' => 0];
}
foreach (['entrance' => ['entrance', 'ent'], 'exit' => ['ext', 'ext']] as $key => [$table, $prefix]) {
    foreach (rows($hubung, "SELECT kodkursus, COUNT(*) AS n, {$score($prefix)} AS s FROM $table WHERE " . site_where('site_id') . " GROUP BY kodkursus") as $r) {
        $code = $r['kodkursus'];
        if (!isset($courses[$code])) {
            $courses[$code] = ['code' => $code, 'name' => '', 'entrance' => 0, 'exit' => 0, 'entranceScore' => 0, 'exitScore' => 0];
        }
        $courses[$code][$key] = (int) $r['n'];
        $courses[$code][$key . 'Score'] = round((float) $r['s'], 2);
    }
}
$students = (int) (rows($hubung, "SELECT COUNT(*) AS n FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '1' AND " . site_where('site_id'))[0]['n'] ?? 0);

// Browser (30 hari)
$since = $now - 30 * 86400;
$browsers = rows($hubung, "SELECT browser AS label, COUNT(*) AS n FROM login_log WHERE logged_at > $since AND " . site_where('site_id') . " GROUP BY browser ORDER BY n DESC");
$devices = rows($hubung, "SELECT device AS label, COUNT(*) AS n FROM login_log WHERE logged_at > $since AND " . site_where('site_id') . " GROUP BY device ORDER BY n DESC");

// Server: hanya nilai yang benar-benar boleh diukur
$size = rows($hubung, 'SELECT SUM(data_length + index_length) AS b FROM information_schema.tables WHERE table_schema = DATABASE()');
$load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
$server = [
    'dbMs' => round($db_ms, 2),
    'memoryMb' => round(memory_get_peak_usage(true) / 1048576, 1),
    'memoryLimit' => (string) ini_get('memory_limit'),
    'dbKb' => isset($size[0]['b']) ? round($size[0]['b'] / 1024) : null,
    'load' => $load ? round($load[0], 2) : null,
    'php' => PHP_VERSION,
];
$server['phpMs'] = round((microtime(true) - $started) * 1000, 1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['people' => $people, 'courses' => array_values($courses), 'students' => $students,
    'browsers' => $browsers, 'devices' => $devices, 'server' => $server], JSON_INVALID_UTF8_SUBSTITUTE);
