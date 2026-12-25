<?php
require_once __DIR__ . '/auth.php';
if (!in_array($_SESSION['role'] ?? '', ['pelajar', 'pensyarah'], true)) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/sambung.php';
$id = (int) $_SESSION['id'];
mysqli_query($hubung, "UPDATE user SET last_activity = NOW() WHERE id = $id");
