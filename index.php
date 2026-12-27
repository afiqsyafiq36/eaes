<?php
// Page depan portal. Borang "Hubungi" menghantar email melalui SMTP yang sama dengan reset kata laluan.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/login_extras.php';
const EAES_WHATSAPP = '60107898361';

$field = function ($name) {
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
};
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    require_once __DIR__ . '/sambung.php';
    require_once __DIR__ . '/password_reset_lib.php';
    $name = mb_substr(preg_replace('/\s+/', ' ', $field('name')), 0, 80);
    $email = $field('email');
    $message = mb_substr($field('message'), 0, 2000);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $result = ['error', 'Sila isi nama, email yang sah dan mesej.'];
    mysqli_query($hubung, 'CREATE TABLE IF NOT EXISTS contact_log (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, at INT NOT NULL, KEY by_time (at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!turnstile_passed() || $field('website') !== '') {
        $result = ['error', 'Sila lengkapkan semakan keselamatan dan cuba lagi.'];
    } elseif ($name !== '' && $message !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 100) {
        $recent = rbac_query($hubung, 'SELECT COALESCE(SUM(ip = ?), 0) AS mine, COUNT(*) AS total FROM contact_log WHERE at > ?', 'si', $ip, time() - 86400)[0];
        $config = load_smtp_config();
        $to = trim((string) ($config['contact_email'] ?? $config['smtp_user'] ?? ''));
        if ($recent['mine'] >= 3 || $recent['total'] >= 30) {
            $result = ['error', 'Had mesej hari ini sudah dicapai. Sila guna WhatsApp.'];
        } else {
            rbac_query($hubung, 'INSERT INTO contact_log (ip, at) VALUES (?, ?)', 'si', $ip, time());
            $sent = $to !== '' && eaes_send_mail($to, 'EAES', "Mesej portal EAES: $name", "Nama: $name\nEmail: $email\n\n$message", '', $email, false);
            $result = $sent ? ['success', 'Mesej dihantar. Kami akan balas melalui email anda.'] : ['error', 'Mesej tidak dapat dihantar sekarang. Sila guna WhatsApp.'];
        }
    }
    // Kekalkan isi borang jika gagal
    $_SESSION['contact'] = ['result' => $result, 'old' => $result[0] === 'success' ? [] : compact('name', 'email', 'message')];
    header('Location: index.php#hubungi');
    exit;
}
$contact = $_SESSION['contact'] ?? null;
unset($_SESSION['contact']);
$old = function ($name) use ($contact) {
    return eh($contact['old'][$name] ?? '');
};
$loggedIn = !empty($_SESSION['role']);
$wa = 'https://wa.me/' . EAES_WHATSAPP . '?text=' . rawurlencode('Hai, saya ada soalan tentang portal EAES.');

include __DIR__ . '/countVisitor.php';
$access_number = visitor('index.php');
$modules = [
    ['&#128221;', 'Entrance &amp; Exit Survey', 'Pelajar jawab borang pada awal dan akhir kursus, dan semak rekod sendiri.', ''],
    ['&#128202;', 'Analisis Pensyarah', 'Pensyarah semak maklum balas dan rekod pelajar.', ''],
    ['&#127970;', 'Pejabat Maya 3D', 'Lihat pengguna dalam pejabat maya, dengan cuaca dan suasana ikut masa.', 'images/ss-office.jpg'],
    ['&#128200;', 'Overview Sistem', 'Siapa online, prestasi server dan data survey secara grafik.', 'images/ss-overview.jpg'],
    ['&#128274;', 'Access Control', 'Admin tetapkan akses ikut position, module dan system site.', ''],
    ['&#128176;', 'Cost &amp; Budget', 'Rekod bil, tunggakan dan bajet, serta external form dengan QR.', 'images/ss-cost.jpg'],
];
$faq = [
    'Macam mana nak daftar akaun?' => 'Pelajar boleh daftar terus dengan Google jika butang itu dipaparkan. Permohonan melalui borang perlu diluluskan admin dahulu.',
    'Lupa kata laluan?' => 'Tekan "Lupa kata laluan" pada page log masuk. Pautan reset dihantar ke email akaun anda.',
    'Kenapa saya tidak nampak sesuatu menu?' => 'Menu dipaparkan mengikut akses akaun. Minta admin buka module tersebut di Access Control.',
    'Siapa boleh nampak rekod bil saya?' => 'Dalam sistem, setiap akaun hanya nampak rekod Cost &amp; Budget miliknya sendiri.',
];
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Portal EAES | KV Datuk Seri Abu Zahar Isnin</title>
  <link rel="icon" href="./img/logo.jpg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="./css/portal.css?v=<?php echo filemtime(__DIR__ . '/css/portal.css'); ?>">
  <script src="./js/portal.js" defer></script>
</head>
<body>
  <header class="topbar">
    <div class="wrap">
      <a class="brand" href="index.php">
        <img src="./img/logo.jpg" alt="Logo KV DSAZI">
        <span>Portal EAES<small>KV Datuk Seri Abu Zahar Isnin</small></span>
      </a>
      <nav class="nav" id="nav">
        <a href="#fungsi">Fungsi</a>
        <a href="#tentang">Tentang Kami</a>
        <a href="#soalan">Soalan Lazim</a>
        <a href="#hubungi">Hubungi</a>
        <a href="<?php echo $loggedIn ? 'dashboard.php' : 'userlogin.php'; ?>"><?php echo $loggedIn ? 'Dashboard' : 'Log Masuk'; ?></a>
      </nav>
      <button type="button" class="icon-btn" id="themeToggle" aria-label="Tukar tema cerah atau gelap">&#9681;</button>
      <button type="button" class="icon-btn" id="menuToggle" aria-label="Buka menu" aria-controls="nav" aria-expanded="false">&#9776;</button>
    </div>
  </header>

  <main>
    <div class="hero">
      <div class="wrap">
        <div>
          <span id="greeting">Selamat datang</span>
          <h1>Portal EAES</h1>
          <p>Survey Entrance &amp; Exit, analisis, pejabat maya dan rekod bajet dalam satu portal untuk pelajar, pensyarah dan pentadbir.</p>
          <div class="actions">
<?php if ($loggedIn) { ?>
            <a class="button solid" href="dashboard.php">Buka dashboard &rarr;</a>
<?php } else { ?>
            <a class="button solid" href="userlogin.php">Log masuk &rarr;</a>
            <a class="button" href="register.php">Daftar akaun</a>
<?php } ?>
          </div>
        </div>
        <img src="./images/hero-survey.svg" alt="">
      </div>
    </div>

    <div class="wrap">
      <section class="block" id="fungsi">
        <h2>Apa yang ada</h2>
        <div class="features">
<?php foreach ($modules as [$icon, $title, $text, $shot]) { ?>
          <article class="card">
<?php if ($shot !== '') { ?>
            <img class="shot" src="./<?php echo $shot; ?>" alt="Contoh paparan <?php echo $title; ?> (data contoh)" loading="lazy" width="640" height="480">
<?php } ?>
            <span class="emoji" aria-hidden="true"><?php echo $icon; ?></span>
            <h3><?php echo $title; ?></h3>
            <p><?php echo $text; ?></p>
          </article>
<?php } ?>
        </div>
        <p class="note">Module yang boleh dibuka bergantung pada akses akaun anda. Gambar menunjukkan data contoh.</p>
      </section>

      <section class="block" id="tentang">
        <h2>Tentang Kami</h2>
        <div class="two">
          <article class="card">
            <h3>Dari projek diploma ke portal</h3>
            <p>EAES bermula sebagai Projek Tahun Akhir Diploma IPD di Kolej Vokasional Datuk Seri Abu Zahar Isnin: sistem pangkalan data dan aplikasi web untuk survey. Kini ia berkembang dengan lebih banyak module.</p>
          </article>
          <article class="card">
            <h3>Tujuan</h3>
            <p>Mengukur pengetahuan pelajar pada awal kursus dan pencapaian pada akhirnya, serta memudahkan kerja pensyarah dan pentadbir di satu tempat.</p>
          </article>
        </div>
      </section>

      <section class="block" id="pembangun">
        <h2>Pembangun</h2>
        <div class="card dev">
          <div class="dev-cover" aria-hidden="true"><code>&lt;?php echo "Hello, saya Afiq"; ?&gt;</code></div>
          <div class="dev-body">
            <div class="dev-profile">
              <img src="./images/avatar-dev.svg" alt="Avatar Afiq Syafiq" width="112" height="112">
              <h3>Afiq Syafiq</h3>
              <p class="dev-role">Pembangun sistem EAES</p>
              <blockquote>&ldquo;My Life, Opportunity and Learning&rdquo;</blockquote>
              <p>Dibina sebagai Projek Tahun Akhir di KV Datuk Seri Abu Zahar Isnin.</p>
              <ul class="dev-stack" aria-label="Teknologi projek">
                <li>PHP</li><li>MySQL</li><li>TypeScript</li><li>Bootstrap</li><li>GitHub Actions</li>
              </ul>
            </div>
            <ul class="dev-links">
              <li><a href="https://github.com/afiqsyafiq36" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 19c-4 1.5-4-2.5-6-3m12 5v-3.5c0-1 .1-1.400-.5-2 2.800-.3 5.5-1.4 5.5-6a4.600 4.600 0 0 0-1.3-3.200 4.200 4.200 0 0 0-.1-3.2s-1.1-.3-3.500 1.300a12 12 0 0 0-6.200 0C6.500 2.800 5.400 3.100 5.400 3.100a4.200 4.200 0 0 0-.1 3.200A4.600 4.600 0 0 0 4 9.500c0 4.600 2.700 5.700 5.500 6-.6.6-.6 1.200-.5 2V21"/></svg>
                <span><strong>GitHub</strong><small>@afiqsyafiq36</small></span></a></li>
              <li><a href="https://linkedin.com/in/afiqsyafiq36" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 11v6M8 7.500v.1M12 17v-6M12 13.500a2.500 2.500 0 0 1 5 0V17"/></svg>
                <span><strong>LinkedIn</strong><small>Profil kerjaya</small></span></a></li>
              <li><a href="https://instagram.com/afiqsyafiq36" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.500 6.500v.1"/></svg>
                <span><strong>Instagram</strong><small>@afiqsyafiq36</small></span></a></li>
              <li><a href="https://zaap.bio/afiqsyafiq36" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.700-5.700l-1.500 1.500M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.700 5.700l1.500-1.500"/></svg>
                <span><strong>Semua pautan</strong><small>zaap.bio</small></span></a></li>
            </ul>
          </div>
        </div>
      </section>

      <section class="block" id="soalan">
        <h2>Soalan lazim</h2>
        <div class="faq">
<?php foreach ($faq as $question => $answer) { ?>
          <details class="card"><summary><?php echo eh($question); ?></summary><p><?php echo $answer; ?></p></details>
<?php } ?>
        </div>
      </section>

      <section class="block" id="hubungi">
        <h2>Hubungi kami</h2>
        <div class="two">
          <div class="card">
            <h3>Chat terus</h3>
            <p>Cara paling cepat untuk bertanya.</p>
            <a class="button whatsapp" href="<?php echo eh($wa); ?>" target="_blank" rel="noopener noreferrer">Chat di WhatsApp</a>
            <dl class="info">
              <dt>Emel kolej</dt><dd><a href="mailto:kvjasin2014@gmail.com">kvjasin2014@gmail.com</a></dd>
              <dt>Telefon kolej</dt><dd><a href="tel:+6065291010">06-529 1010</a></dd>
              <dt>Jumlah pelawat</dt><dd><?php echo (int) $access_number; ?> orang</dd>
            </dl>
          </div>
          <form class="card contact-form" method="post" action="index.php">
            <h3>Hantar mesej</h3>
<?php if ($contact) { ?>
            <div class="flash <?php echo eh($contact['result'][0]); ?>" role="alert"><?php echo eh($contact['result'][1]); ?></div>
<?php } ?>
            <?php echo csrf_field(); ?>
            <label for="name">Nama</label>
            <input id="name" name="name" required maxlength="80" autocomplete="name" value="<?php echo $old('name'); ?>">
            <label for="email">Email anda</label>
            <input id="email" name="email" type="email" required maxlength="100" autocomplete="email" value="<?php echo $old('email'); ?>">
            <label for="message">Mesej</label>
            <textarea id="message" name="message" required maxlength="2000" rows="4"><?php echo $old('message'); ?></textarea>
            <div class="trap" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
            <?php turnstile_widget(); ?>
            <button type="submit" class="button solid">Hantar</button>
          </form>
        </div>
        <iframe class="map" title="Lokasi kolej" loading="lazy" allowfullscreen src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3986.539117911288!2d102.4074929147555!3d2.3231375983068756!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31d1e76871bc7973%3A0x92161db97fe50090!2sDATUK%20SERI%20ABU%20ZAHAR%20ISNIN%20VOCATIONAL%20COLLEGE!5e0!3m2!1sen!2smy!4v1567857606739!5m2!1sen!2smy"></iframe>
      </section>
    </div>
  </main>

  <a class="wa-float" href="<?php echo eh($wa); ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat di WhatsApp">&#128172;</a>

  <footer>
    <div class="wrap">Projek Tahun Akhir ini dikemukakan kepada Kolej Vokasional Datuk Seri Abu Zahar Isnin.</div>
  </footer>
</body>
</html>
