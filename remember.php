<?php
/**
 * "Ingat saya": kekal log masuk guna token rawak (bukan kata laluan).
 * - Database simpan hash token sahaja; token ditukar setiap kali dipakai.
 * - Tempoh tetap (tidak dilanjutkan): pelajar/pensyarah 30 hari, admin 7 hari.
 * - Terbatal automatik bila kata laluan berubah (reset/tukar) atau akaun dipadam.
 */
const EAES_REMEMBER_COOKIE = 'eaes_ingat';

function remember_days($role)
{
    return $role === 'admin' ? 7 : 30;
}

function remember_table($db)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS remember_tokens (
        selector CHAR(24) PRIMARY KEY,
        token_hash CHAR(64) NOT NULL,
        prev_hash CHAR(64) NOT NULL DEFAULT '',
        rotated_at INT NOT NULL DEFAULT 0,
        role VARCHAR(10) NOT NULL,
        user_id INT NOT NULL,
        password_mark CHAR(64) NOT NULL,
        expires_at INT NOT NULL,
        INDEX idx_user (role, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function remember_query($db, $sql, $types, ...$values)
{
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return $result ? mysqli_fetch_assoc($result) : null;
}

function remember_account($db, $role, $id)
{
    $levels = $role === 'admin' ? 'level = 3' : 'level IN (1,2)';
    return remember_query($db, "SELECT * FROM akaun WHERE id = ? AND $levels", 'i', (int) $id);
}

function remember_cookie($value, $expires)
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(EAES_REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

// Buang token pada peranti ini (logout, atau log masuk tanpa "Ingat saya")
function remember_forget($db)
{
    if (empty($_COOKIE[EAES_REMEMBER_COOKIE])) {
        return;
    }
    remember_table($db);
    $selector = explode(':', (string) $_COOKIE[EAES_REMEMBER_COOKIE])[0];
    remember_query($db, 'DELETE FROM remember_tokens WHERE selector = ?', 's', $selector);
    unset($_COOKIE[EAES_REMEMBER_COOKIE]);
    remember_cookie('', time() - 3600);
}

function remember_issue($db, $role, $id)
{
    remember_forget($db);
    remember_table($db);
    $account = remember_account($db, $role, $id);
    if (!$account) {
        return;
    }
    $selector = bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(32));
    $expires = time() + remember_days($role) * 86400;
    mysqli_query($db, 'DELETE FROM remember_tokens WHERE expires_at < ' . time());
    remember_query(
        $db,
        'INSERT INTO remember_tokens (selector, token_hash, role, user_id, password_mark, expires_at) VALUES (?, ?, ?, ?, ?, ?)',
        'sssisi',
        $selector,
        hash('sha256', $token),
        $role,
        (int) $id,
        hash('sha256', $account['password']),
        $expires
    );
    remember_cookie($selector . ':' . $token, $expires);
}

// Bina semula session daripada cookie yang sah
function remember_restore($db)
{
    remember_table($db);
    $parts = explode(':', (string) ($_COOKIE[EAES_REMEMBER_COOKIE] ?? ''));
    $row = count($parts) === 2 ? remember_query($db, 'SELECT * FROM remember_tokens WHERE selector = ?', 's', $parts[0]) : null;
    if (!$row || $row['expires_at'] < time()) {
        remember_forget($db);
        return;
    }
    $hash = hash('sha256', $parts[1]);
    $current = hash_equals($row['token_hash'], $hash);
    // Dua request serentak boleh hantar token lama; diterima selama 60 saat sahaja
    $recent = $row['prev_hash'] !== '' && hash_equals($row['prev_hash'], $hash) && time() - $row['rotated_at'] <= 60;
    if (!$current && !$recent) {
        // Token lama dipakai semula: mungkin dicuri, batalkan semua token akaun ini
        remember_query($db, 'DELETE FROM remember_tokens WHERE role = ? AND user_id = ?', 'si', $row['role'], $row['user_id']);
        remember_cookie('', time() - 3600);
        return;
    }
    $account = remember_account($db, $row['role'], $row['user_id']);
    if (!$account || !hash_equals($row['password_mark'], hash('sha256', $account['password']))) {
        remember_forget($db);
        return;
    }
    if ($current) {
        $token = bin2hex(random_bytes(32));
        remember_query($db, 'UPDATE remember_tokens SET prev_hash = token_hash, token_hash = ?, rotated_at = ? WHERE selector = ?', 'sis', hash('sha256', $token), time(), $parts[0]);
        remember_cookie($parts[0] . ':' . $token, (int) $row['expires_at']);
    }
    session_regenerate_id(true);
    $_SESSION['role'] = $row['role'];
    $_SESSION['uname'] = $account['username'];
    $_SESSION['id'] = $account['id'];
    $_SESSION['email'] = $account['email'];
    if ($row['role'] !== 'admin') {
        foreach (['fullname', 'nomatrik', 'sesi', 'level'] as $field) {
            $_SESSION[$field] = $account[$field];
        }
    }
}

// Tindakan sensitif admin: minta kata laluan jika tidak dimasukkan dalam 15 minit terakhir
function admin_confirm_password($db)
{
    if (time() - (int) ($_SESSION['pw_at'] ?? 0) < 900) {
        audit_request($db);
        return;
    }
    require_once __DIR__ . '/login_guard.php';
    $name = (string) ($_SESSION['uname'] ?? '');
    $error = '';
    if (isset($_POST['confirm_password'])) {
        $account = remember_account($db, $_SESSION['role'], (int) $_SESSION['id']);
        if (login_blocked($db, $name)) {
            $error = 'Terlalu banyak cubaan. Sila cuba lagi selepas 15 minit.';
        } elseif ($account && password_verify((string) $_POST['confirm_password'], $account['password'])) {
            login_succeeded($db, $name);
            $_SESSION['pw_at'] = time();
            audit_request($db);
            return;
        } else {
            login_failed($db, $name);
            $error = 'Kata laluan tidak sah.';
        }
    }
    require_once __DIR__ . '/auth_layout.php';
    auth_start('Sahkan kata laluan', 'Sahkan kata laluan', 'Tindakan ini sensitif. Masukkan kata laluan admin untuk teruskan.', 'Administrator');
    auth_flash($error, 'error');
    echo '<form method="post">';
    foreach ($_POST as $key => $value) {
        if ($key === 'confirm_password') {
            continue;
        }
        foreach ((array) $value as $item) {
            if (is_string($item)) {
                echo '<input type="hidden" name="' . eh($key . (is_array($value) ? '[]' : '')) . '" value="' . eh($item) . '">';
            }
        }
    }
    auth_password('confirm_password', 'confirm_password', 'Kata laluan', 'current-password');
    echo '<button type="submit" class="btn">Sahkan</button></form><div class="links"><a href="dashboard.php">← Batal</a></div>';
    auth_end();
    exit;
}
