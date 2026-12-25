<?php
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/password_reset_lib.php';

// Penerima dan isi mesej ditetapkan oleh sistem; pengunjung cuma beri username dan e-mel.
function contact_back($message, $type)
{
    $_SESSION['contact_flash'] = $message;
    $_SESSION['contact_flash_type'] = $type;
    header('Location: contact.php');
    exit;
}

$username = trim($_POST['uname'] ?? '');
$user_email = trim($_POST['mail'] ?? '');

if (!preg_match('/^[\p{L}\p{N} ._@\'-]{1,60}$/u', $username) || !filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    contact_back('Sila isi username dan e-mel yang sah.', 'error');
}
if (time() - ($_SESSION['contact_sent_at'] ?? 0) < 300) {
    contact_back('Permintaan sudah dihantar. Sila tunggu 5 minit sebelum cuba lagi.', 'error');
}
$_SESSION['contact_sent_at'] = time();

$body = "Pengguna \"$username\" ($user_email) meminta set semula kata laluan akaun EAES.";
$sent = 0;
$result = mysqli_query($hubung, 'SELECT username, email FROM (SELECT * FROM akaun WHERE level = 3) admin');
while ($result && ($row = mysqli_fetch_assoc($result))) {
    if (filter_var($row['email'], FILTER_VALIDATE_EMAIL)
        && eaes_send_mail($row['email'], $row['username'], 'EAES - Permintaan set semula kata laluan', $body, '', $user_email, false)) {
        $sent++;
    }
}

if ($sent > 0) {
    contact_back('Permintaan anda telah dihantar kepada admin.', 'success');
}
contact_back('E-mel gagal dihantar. Sila hubungi pentadbir sistem.', 'error');
