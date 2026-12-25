<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');


include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
if (!$_SESSION['uname']) {
  header("location:adminlogin.php");
}

$admin_id = $_SESSION['id'] ?? 0;
$imgPath = '';
$query_admin = mysqli_query($hubung,"SELECT * FROM admin WHERE id = '$admin_id'");
while($detail = mysqli_fetch_array($query_admin) ) {
  // Why ?? '': local DB may not have an "image" column / value yet (PHP 8+ warning)
  $imgPath = $detail['image'] ?? '';
}

$ciri = mysqli_query($hubung,"SELECT * FROM entrance WHERE " . site_where('site_id') . "");
$ciri2 = mysqli_query($hubung,"SELECT * FROM ext WHERE " . site_where('site_id') . "");
$ciri3 = mysqli_query($hubung,"SELECT * FROM user WHERE " . site_where('site_id') . "");
$ciri4 = mysqli_query($hubung,"SELECT * FROM kursus WHERE " . course_where());

$entrance = mysqli_num_rows($ciri);
$exit = mysqli_num_rows($ciri2);
$user = mysqli_num_rows($ciri3);
$kursus = mysqli_num_rows($ciri4);

$donut1 = mysqli_query($hubung,"SELECT * FROM visitor WHERE id = '8'");
$donut2 = mysqli_query($hubung,"SELECT * FROM visitor WHERE id = '10'");
$donut3 = mysqli_query($hubung,"SELECT * FROM visitor WHERE id = '5'");
$dPelajar = mysqli_fetch_array($donut1);
$dPensyarah = mysqli_fetch_array($donut2);
$dPelawat = mysqli_fetch_array($donut3);

// Safe defaults if visitor rows are missing locally
$countPelajar = (int) ($dPelajar['access_counter'] ?? 0);
$countPensyarah = (int) ($dPensyarah['access_counter'] ?? 0);
$countPelawat = (int) ($dPelawat['access_counter'] ?? 0);
?>

<!DOCTYPE html>
<html>
<head>
  <link rel="icon" 
      type="image/png" 
      href="./img/logo.jpg">
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Pejabat Maya</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!-- Bootstrap 3.3.7 -->
  <link rel="stylesheet" href="./adminlte/bower_components/bootstrap/dist/css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="./adminlte/bower_components/font-awesome/css/font-awesome.min.css">
  <!-- Ionicons -->
  <link rel="stylesheet" href="./adminlte/bower_components/Ionicons/css/ionicons.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="./adminlte/dist/css/AdminLTE.min.css">
  <!-- AdminLTE Skins. Choose a skin from the css/skins
       folder instead of downloading all of them to reduce the load. -->
  <link rel="stylesheet" href="./adminlte/dist/css/skins/_all-skins.min.css">
  <!-- Morris chart -->
  <link rel="stylesheet" href="./adminlte/bower_components/morris.js/morris.css">
  <!-- jvectormap -->
  <link rel="stylesheet" href="./adminlte/bower_components/jvectormap/jquery-jvectormap.css">
  <!-- Date Picker -->
  <link rel="stylesheet" href="./adminlte/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css">
  <!-- Daterange picker -->
  <link rel="stylesheet" href="./adminlte/bower_components/bootstrap-daterangepicker/daterangepicker.css">
  <!-- bootstrap wysihtml5 - text editor -->
  <link rel="stylesheet" href="./adminlte/plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.min.css">

  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
  <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->

  <!-- Google Font -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">
  <?php include __DIR__ . '/theme.php'; ?>
  <link rel="stylesheet" href="css/overview.css?v=<?php echo filemtime(__DIR__ . '/css/overview.css'); ?>">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <header class="main-header">
    <!-- Logo -->
    <a href="dashboardadmin.php" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b>EAES</b></span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg"><b>Administrator</b></span>
    </a>
    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
            
          <!-- User Account: style can be found in dropdown.less -->
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <?php if($imgPath != null) { ?>
                    <img src="<?= eh($imgPath); ?>" class="user-image" alt="User Image">
              <?php } else { ?>
                    <img src="./images/ipit.png" class="user-image" alt="User Image">
              <?php } ?>
              <span class="hidden-xs"><?php echo eh($_SESSION['uname']); ?></span>
            </a>
            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <?php if($imgPath != null) { ?>
                      <img src="<?= eh($imgPath) ?>" class="img-circle" alt="User Image">
                <?php } else { ?>
                      <img src="./images/ipit.png" class="img-circle" alt="User Image">
                <?php } ?>

                <p>
                  <?php echo eh($_SESSION['uname']); ?> - System Administrator
                  <small><?php echo eh($_SESSION['email']); ?></small>
                </p>
              </li>
              <!--menu body-->
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="editprofileadmin.php" class="btn btn-default btn-flat">Profile</a>
                </div>
                <div class="pull-right">
                  <a href="logoutadmin.php" class="btn btn-default btn-flat">Log out</a>
                </div>
              </li>
            </ul>
          </li>
          <!-- Control Sidebar Toggle Button -->
          <li>
            <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
          </li>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Left side column. contains the logo and sidebar -->
  <aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
      <!-- Sidebar user panel -->
      <div class="user-panel">
        <div class="pull-left image">
          <?php if($imgPath != null) { ?>
                <img id="uploaded_image3" src="<?= eh($imgPath) ?>" class="img-circle" alt="User Image">
          <?php } else { ?>
                <img id="uploaded_image3" src="./images/ipit.png" class="img-circle" alt="User Image">
          <?php } ?>
        </div>
        <div class="pull-left info">
          <p><?php echo eh($_SESSION['uname']); ?></p>
          <i class="fa fa-circle text-success"></i> Online
        </div>
      </div>
      <!-- search form -->
      <form action="#" method="get" class="sidebar-form">
        <div class="input-group">
          <input type="text" name="q" class="form-control" placeholder="Search...">
          <span class="input-group-btn">
                <button type="submit" name="search" id="search-btn" class="btn btn-flat"><i class="fa fa-search"></i>
                </button>
              </span>
        </div>
      </form>
      <!-- /.search form -->
      <!-- sidebar menu: : style can be found in sidebar.less -->
      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MENU UTAMA</li>
        <li>
          <a href="dashboardadmin.php">
            <i class="fa fa-dashboard"></i> <span>Dashboard</span>
          </a>
        </li>
        <li><a href="overview.php"><i class="fa fa-trophy"></i> <span>Overview</span></a></li>
        <li class="active"><a href="office.php"><i class="fa fa-building"></i> <span>Pejabat Maya</span></a></li>

        
        <li class="treeview">
          <a href="#">
            <i class="fa fa-bar-chart"></i>
            <span>Analisis</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="ent.php"><i class="fa fa-circle-o text-aqua"></i> Entrance Survey</a></li>
            <li><a href="ext.php"><i class="fa fa-circle-o text-aqua"></i> Exit Survey</a></li>
            <li><a href="entext.php"><i class="fa fa-circle-o text-red"></i> Entrance & Exit Survey</a></li>
            <li><a href="total.php"><i class="fa fa-circle-o"></i> Rekod Borang Soal Selidik</a></li>
          </ul>
        </li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-user-plus"></i>
            <span>Daftar Pengguna</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="addPensyarah.php"><i class="fa fa-circle-o"></i> Pensyarah</a></li>
            <li><a href="addPelajar.php"><i class="fa fa-circle-o"></i> Pelajar</a></li>
          </ul>
        </li>
        <li>
          <a href="addCourse.php">
            <i class="fa fa-folder-open"></i> <span>Tambah Kursus</span>
          </a>
        </li>
        
        
        <li class="header">PENGURUSAN</li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-fw fa-file-text-o"></i>
            <span>Data Maklumat</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="detailcourse.php"><i class="fa fa-circle-o text-yellow"></i> Kursus</a></li>
            <li><a href="detailuser.php"><i class="fa fa-circle-o text-yellow"></i> Pengguna</a></li>
          </ul>
        </li>

      </ul>
    </section>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <section class="content-header">
      <h1>Pejabat Maya <small>siapa berada di mana</small></h1>
    </section>
    <section class="content ov">
      <div class="of-legend">
        <span>🟢 Online <b id="of-online">0</b></span><span>🌙 Idle <b id="of-idle">0</b></span><span>💤 Offline <b id="of-offline">0</b></span>
        <small id="ofUpdated">Memuatkan...</small>
      </div>
      <div class="box">
        <div class="box-header with-border"><h3 class="box-title">🏢 Pejabat EAES · Model 3D</h3></div>
        <div class="box-body">
          <div class="of-tools">
            <button type="button" class="btn btn-default btn-sm" data-view="3d">3D</button>
            <button type="button" class="btn btn-default btn-sm" data-view="top">Pelan atas</button>
            <button type="button" class="btn btn-primary btn-sm" data-view="walk">🚶 Jalan sendiri</button>
            <button type="button" class="btn btn-default btn-sm" id="ofTime" title="Klik untuk tukar masa">Masa</button>
            <button type="button" class="btn btn-default btn-sm" id="ofWeather" title="Klik untuk tukar cuaca">Cuaca</button>
            <label><input type="checkbox" data-layer="walls" checked> Dinding</label>
            <label><input type="checkbox" data-layer="furniture" checked> Perabot</label>
            <label><input type="checkbox" data-layer="outside" checked> Persekitaran</label>
            <label><input type="checkbox" data-layer="names" checked> Label</label>
          </div>
          <div class="of-wrap">
            <div class="of-view">
              <div class="of-stage" id="ofStage" role="img" aria-label="Model 3D pejabat menunjukkan kedudukan pengguna"></div>
              <div class="of-where" id="ofWhere" aria-live="polite" hidden></div>
              <div class="of-pad" id="ofPad" hidden>
                <button type="button" data-key="ArrowLeft" aria-label="Pusing kiri">↺</button>
                <button type="button" data-key="KeyW" aria-label="Ke depan">▲</button>
                <button type="button" data-key="ArrowRight" aria-label="Pusing kanan">↻</button>
                <button type="button" data-key="KeyA" aria-label="Ke kiri">◀</button>
                <button type="button" data-key="KeyS" aria-label="Ke belakang">▼</button>
                <button type="button" data-key="KeyD" aria-label="Ke kanan">▶</button>
              </div>
            </div>
            <aside class="of-info" id="ofInfo" aria-live="polite"></aside>
          </div>
          <p class="ov-empty">Seret untuk pusing, scroll atau cubit untuk zoom. Klik bilik atau watak untuk butiran. Mod jalan: WASD / anak panah untuk bergerak, Shift untuk laju, seret untuk pandang, Esc untuk keluar.</p>
        </div>
      </div>
    </section>
  </div>
  <footer class="main-footer"><strong>Projek Tahun Akhir ini dikemukakan kepada Kolej Vokasional Datuk Seri Abu Zahar Isnin</strong></footer>
</div>
<script src="./adminlte/bower_components/jquery/dist/jquery.min.js"></script>
<script src="./adminlte/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="./adminlte/dist/js/adminlte.min.js"></script>
<script src="js/vendor/three.min.js"></script>
<script src="js/office-sky.js?v=<?php echo filemtime(__DIR__ . '/js/office-sky.js'); ?>"></script>
<script src="js/office-avatar.js?v=<?php echo filemtime(__DIR__ . '/js/office-avatar.js'); ?>"></script>
<script src="js/office-scene.js?v=<?php echo filemtime(__DIR__ . '/js/office-scene.js'); ?>"></script>
<script src="js/office.js?v=<?php echo filemtime(__DIR__ . '/js/office.js'); ?>"></script>
</body>
</html>
