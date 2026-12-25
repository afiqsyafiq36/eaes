<?php
require_once __DIR__ . '/auth.php';
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'pelajar', 'pensyarah'], true)) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/presence.php';
$id = (int) $_SESSION['id'];
session_write_close();
presence_beat($hubung, $role, $id, ($_GET['active'] ?? '') === '1', room_for(basename((string) ($_GET['page'] ?? ''))));
if ($role !== 'admin') {
    mysqli_query($hubung, "UPDATE akaun SET last_activity = NOW() WHERE level IN (1,2) AND id = $id");
}
