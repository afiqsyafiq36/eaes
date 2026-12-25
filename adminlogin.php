<?php
require_once __DIR__ . '/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: dashboardadmin.php');
    exit;
}
$flash_message = isset($_SESSION['reset_flash']) ? $_SESSION['reset_flash'] : '';
$flash_type = isset($_SESSION['reset_flash_type']) ? $_SESSION['reset_flash_type'] : 'info';
unset($_SESSION['reset_flash'], $_SESSION['reset_flash_type']);

$saved_username = isset($_COOKIE['admin_login']) ? $_COOKIE['admin_login'] : '';

require_once __DIR__ . '/auth_layout.php';
require_once __DIR__ . '/login_extras.php';
?>
<?php auth_start('Log Masuk Admin', 'Log masuk admin', 'Urus pengguna, kursus dan rekod survey.', 'Administrator'); ?>
        <?php auth_flash($flash_message, $flash_type); ?>
        <form action="prosesloginadmin.php" method="post" autocomplete="on"><?php echo csrf_field(); ?>
          <label for="uname">Username</label>
          <input id="uname" type="text" name="uname" autocomplete="username" required value="<?php echo eh($saved_username); ?>">
<?php auth_password('pass', 'pass', 'Kata laluan', 'current-password'); ?>
          <div class="row">
            <label><input type="checkbox" name="remember" <?php if ($saved_username !== '') { echo 'checked'; } ?>> Ingat saya (7 hari)</label>
            <a href="forgotpassword.php?type=admin">Lupa kata laluan?</a>
          </div>
          <?php turnstile_widget(); ?>
          <button type="submit" class="btn">Log masuk</button>
        </form>
        <?php google_button('prosesgoogleadmin.php'); ?>
        <div class="links"><a href="index.php">← Laman utama</a></div>
<?php auth_end(); ?>
