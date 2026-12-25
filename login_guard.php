<?php
// Had cubaan log masuk: 5 gagal (ikut username + IP) atau 30 gagal (ikut IP) dalam 15 minit.
function login_table($db)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        username VARCHAR(100) NOT NULL,
        attempted_at INT NOT NULL,
        INDEX idx_ip_time (ip, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function login_key($username)
{
    return mb_substr(mb_strtolower(trim((string) $username)), 0, 100);
}

function login_blocked($db, $username)
{
    login_table($db);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $name = login_key($username);
    $since = time() - 900;
    $stmt = mysqli_prepare($db, 'SELECT COUNT(*), SUM(username = ?) FROM login_attempts WHERE ip = ? AND attempted_at > ?');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ssi', $name, $ip, $since);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $total, $same);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return $total >= 30 || $same >= 5;
}

function login_failed($db, $username)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $name = login_key($username);
    $now = time();
    $stmt = mysqli_prepare($db, 'INSERT INTO login_attempts (ip, username, attempted_at) VALUES (?, ?, ?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssi', $ip, $name, $now);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    mysqli_query($db, 'DELETE FROM login_attempts WHERE attempted_at < ' . ($now - 86400));
}

function login_succeeded($db, $username)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $name = login_key($username);
    $stmt = mysqli_prepare($db, 'DELETE FROM login_attempts WHERE ip = ? AND username = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $ip, $name);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function login_reject($message, $page)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['status'] = $message;
    $_SESSION['status_code'] = 'error';
    if (!headers_sent()) {
        header('Location: ' . $page);
    } else {
        echo "<script>window.location.href='" . ejs($page) . "';</script>";
    }
    exit;
}
