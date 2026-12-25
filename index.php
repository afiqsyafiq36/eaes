<?php
  $namapage = "index.php";
  include "countVisitor.php";
  $access_number = visitor($namapage);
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
  <link rel="stylesheet" href="./css/portal.css">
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
        <a href="#portal">Log Masuk</a>
        <a href="#tentang">Tentang</a>
        <a href="#panduan">Panduan</a>
        <a href="#pembangun">Pembangun</a>
        <a href="#hubungi">Hubungi</a>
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
          <h1>Entrance &amp; Exit Survey</h1>
          <p>Sistem Pengurusan Pangkalan Data dan Aplikasi Web, Diploma IPD. Satu portal untuk pelajar, pensyarah dan pentadbir.</p>
        </div>
        <img src="./images/hero-survey.svg" alt="">
      </div>
    </div>

    <div class="wrap">
      <div class="cards" id="portal">
        <a class="card" href="userlogin.php">
          <span class="emoji" aria-hidden="true">&#127891;</span>
          <h3>Pelajar</h3>
          <p>Jawab borang Entrance dan Exit Survey.</p>
          <span class="go">Log masuk &rarr;</span>
        </a>
        <a class="card" href="userlogin.php">
          <span class="emoji" aria-hidden="true">&#128214;</span>
          <h3>Pensyarah</h3>
          <p>Semak maklum balas dan rekod pelajar.</p>
          <span class="go">Log masuk &rarr;</span>
        </a>
        <a class="card" href="adminlogin.php">
          <span class="emoji" aria-hidden="true">&#128736;</span>
          <h3>Pentadbir</h3>
          <p>Urus pengguna, kursus dan data sistem.</p>
          <span class="go">Log masuk &rarr;</span>
        </a>
      </div>

      <section class="block" id="tentang">
        <h2>Tentang survey</h2>
        <div class="two">
          <article class="card">
            <h3>Entrance Survey</h3>
            <p>Diisi pada permulaan kursus untuk mengukur tahap pengetahuan awal pelajar.</p>
          </article>
          <article class="card">
            <h3>Exit Survey</h3>
            <p>Diisi pada akhir kursus untuk menilai pencapaian selepas pembelajaran.</p>
          </article>
        </div>
      </section>

      <section class="block" id="panduan">
        <h2>Cara guna</h2>
        <ol class="steps">
          <li class="card"><h3>Log masuk</h3><p>Guna akaun yang telah didaftarkan.</p></li>
          <li class="card"><h3>Isi borang</h3><p>Pilih Entrance atau Exit Survey dan jawab semua soalan.</p></li>
          <li class="card"><h3>Semak rekod</h3><p>Lihat semula rekod melalui dashboard.</p></li>
        </ol>
      </section>

      <section class="block" id="pembangun">
        <h2>Pembangun</h2>
        <div class="card dev">
          <img src="./images/avatar-dev.svg" alt="Avatar Afiq Syafiq" width="120" height="120">
          <div>
            <h3>Afiq Syafiq</h3>
            <p>Pembangun sistem EAES sebagai Projek Tahun Akhir di KV Datuk Seri Abu Zahar Isnin.</p>
            <p><em>&ldquo;My Life, Opportunity and Learning&rdquo;</em></p>
            <ul class="dev-links">
              <li><a href="https://github.com/afiqsyafiq36" target="_blank" rel="noopener">GitHub</a></li>
              <li><a href="https://linkedin.com/in/afiqsyafiq36" target="_blank" rel="noopener">LinkedIn</a></li>
              <li><a href="https://instagram.com/afiqsyafiq36" target="_blank" rel="noopener">Instagram</a></li>
              <li><a href="https://zaap.bio/afiqsyafiq36" target="_blank" rel="noopener">Semua pautan</a></li>
            </ul>
          </div>
        </div>
      </section>

      <section class="block" id="hubungi">
        <h2>Hubungi kami</h2>
        <div class="contact">
          <dl class="card">
            <dt>Emel</dt><dd><a href="mailto:kvjasin2014@gmail.com">kvjasin2014@gmail.com</a></dd>
            <dt>Telefon</dt><dd><a href="tel:+6065291010">06-529 1010</a></dd>
            <dt>Jumlah pelawat</dt><dd><?php echo (int) $access_number; ?> orang</dd>
          </dl>
          <iframe class="map" title="Lokasi kolej" loading="lazy" allowfullscreen src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3986.539117911288!2d102.4074929147555!3d2.3231375983068756!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31d1e76871bc7973%3A0x92161db97fe50090!2sDATUK%20SERI%20ABU%20ZAHAR%20ISNIN%20VOCATIONAL%20COLLEGE!5e0!3m2!1sen!2smy!4v1567857606739!5m2!1sen!2smy"></iframe>
        </div>
      </section>
    </div>
  </main>

  <footer>
    <div class="wrap">Projek Tahun Akhir ini dikemukakan kepada Kolej Vokasional Datuk Seri Abu Zahar Isnin.</div>
  </footer>
</body>
</html>
