<?php
// Satu tempat untuk mulakan session selepas identiti disahkan (kata laluan atau Google)
function login_admin_account($db, $username)
{
    return remember_query($db, 'SELECT * FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE username = ?', 's', $username);
}

function login_user_account($db, $username)
{
    return remember_query($db, "SELECT * FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE username = ? AND level IN ('1','2')", 's', $username);
}

// Jenis akaun ditentukan oleh sistem, bukan dipilih pengguna
function login_complete($db, $type, array $account, $remember, $via, $to = 'dashboard.php', $notice = '')
{
    $role = $type === 'admin' ? 'admin' : ($account['level'] == '1' ? 'pelajar' : 'pensyarah');
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['role'] = $role;
    $_SESSION['uname'] = $account['username'];
    $_SESSION['id'] = $account['id'];
    $_SESSION['email'] = $account['email'];
    if ($role !== 'admin') {
        foreach (['fullname', 'nomatrik', 'sesi', 'level'] as $field) {
            $_SESSION[$field] = $account[$field];
        }
    }
    if ($via === 'kata laluan') {
        // Log masuk Google tidak mengisi pw_at: tindakan sensitif tetap minta kata laluan
        $_SESSION['pw_at'] = time();
    }
    require_once __DIR__ . '/presence.php';
    record_login($db, $role, $account['id']);
    if ($role === 'admin') {
        audit_write($db, 'Log masuk', $via);
    } else {
        // countVisitor.php guna $hubung sebagai global
        global $hubung;
        require_once __DIR__ . '/countVisitor.php';
        visitor($role === 'pelajar' ? 'Dashboard Pelajar' : 'Dashboard Pensyarah');
    }
    if ($remember) {
        remember_issue($db, $role, $account['id']);
    } else {
        remember_forget($db);
    }
    if ($notice !== '') {
        $_SESSION['status'] = $notice;
        $_SESSION['status_code'] = 'success';
    }
    header('Location: ' . $to);
    exit;
}
