<?php
// Rangka bersama untuk page login, lupa kata laluan dan reset.
function auth_start($title, $heading, $intro, $badge)
{
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo eh($title); ?> · EAES</title>
  <link rel="icon" type="image/jpeg" href="./img/logo.jpg">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="css/auth.css?v=<?php echo filemtime(__DIR__ . '/css/auth.css'); ?>">
  <script src="js/portal.js" defer></script>
  <script src="js/auth.js" defer></script>
</head>
<body>
  <main class="auth">
    <aside class="auth-side">
      <a class="auth-brand" href="index.php"><img src="img/logo.jpg" width="44" height="44" alt="">
        <span>EAES<small>Kolej Vokasional Datuk Seri Abu Zahar Isnin</small></span></a>
      <div>
        <h2>Entrance &amp; Exit Survey</h2>
        <p>Maklum balas pelajar dan pensyarah Diploma, di satu tempat.</p>
        <img class="auth-art" src="images/hero-survey.svg" alt="">
      </div>
      <p class="auth-note">Projek Tahun Akhir</p>
    </aside>
    <section class="auth-main">
      <button type="button" class="theme-btn" id="themeToggle" aria-label="Tukar tema">◐</button>
      <div class="auth-card">
        <span class="badge"><?php echo eh($badge); ?></span>
        <h1><?php echo eh($heading); ?></h1>
        <p class="intro"><?php echo eh($intro); ?></p>
<?php
}

function auth_flash($message, $type)
{
    if ($message !== '') {
        echo '<div class="flash ' . eh($type) . '" role="alert">' . eh($message) . '</div>';
    }
}

function auth_password($id, $name, $label, $autocomplete, $extra = '')
{
?>
          <label for="<?php echo eh($id); ?>"><?php echo eh($label); ?></label>
          <div class="password">
            <input id="<?php echo eh($id); ?>" type="password" name="<?php echo eh($name); ?>" autocomplete="<?php echo eh($autocomplete); ?>" required <?php echo $extra; ?>>
            <button type="button" data-toggle="<?php echo eh($id); ?>" aria-pressed="false">Tunjuk</button>
          </div>
<?php
}

function auth_end()
{
?>
      </div>
    </section>
  </main>
<?php if (!empty($_SESSION['status'])) { ?>
  <link rel="stylesheet" href="css/swal.css?v=<?php echo filemtime(__DIR__ . '/css/swal.css'); ?>">
  <script src="js/sweetalert.min.js"></script>
  <script>swal({ title: <?php echo json_encode((string) $_SESSION['status'], JSON_HEX_TAG | JSON_HEX_AMP); ?>, icon: <?php echo json_encode((string) ($_SESSION['status_code'] ?? 'info')); ?> });</script>
<?php unset($_SESSION['status'], $_SESSION['status_code']); } ?>
</body>
</html>
<?php
}
