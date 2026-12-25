<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/auth_layout.php';
$flash = $_SESSION['contact_flash'] ?? '';
$flash_type = $_SESSION['contact_flash_type'] ?? 'info';
unset($_SESSION['contact_flash'], $_SESSION['contact_flash_type']);
auth_start('Hubungi Admin', 'Hubungi admin', 'Minta admin set semula kata laluan anda.', 'Bantuan akaun');
auth_flash($flash, $flash_type);
?>
        <form action="sendmail.php" method="post"><?php echo csrf_field(); ?>
          <label for="uname">Username</label>
          <input id="uname" type="text" name="uname" maxlength="60" required>
          <label for="mail">Alamat e-mel</label>
          <input id="mail" type="email" name="mail" required>
          <button type="submit" class="btn">Hantar</button>
        </form>
        <div class="links"><a href="index.php">← Laman utama</a></div>
<?php auth_end(); ?>
