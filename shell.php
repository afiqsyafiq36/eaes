<?php
/**
 * Rangka page (header + menu navigasi) yang dikongsi oleh page Profil dan Akses Admin.
 */
function shell_menu($role)
{
    $menus = [
        'admin' => [
            ['dashboardadmin.php', 'Dashboard', 'fa-dashboard'],
            ['overview.php', 'Overview', 'fa-trophy'],
            ['office.php', 'Pejabat Maya', 'fa-building'],
            ['Analisis', 'fa-bar-chart', [['ent.php', 'Entrance Survey'], ['ext.php', 'Exit Survey'], ['entext.php', 'Entrance & Exit'], ['total.php', 'Rekod Borang']]],
            ['Daftar Pengguna', 'fa-user-plus', [['addPensyarah.php', 'Pensyarah'], ['addPelajar.php', 'Pelajar']]],
            ['addCourse.php', 'Tambah Kursus', 'fa-folder-open'],
            ['Data Maklumat', 'fa-file-text-o', [['detailcourse.php', 'Kursus'], ['detailuser.php', 'Pengguna']]],
        ],
        'pelajar' => [
            ['dashboardpelajar.php', 'Dashboard', 'fa-dashboard'],
            ['Borang', 'fa-file-text', [['borangent.php', 'Entrance Survey'], ['borangexit.php', 'Exit Survey']]],
            ['Rekod', 'fa-inbox', [['rekodent.php', 'Entrance Survey'], ['rekodext.php', 'Exit Survey']]],
        ],
        'pensyarah' => [
            ['dashboardpensyarah.php', 'Dashboard', 'fa-dashboard'],
            ['Analisis dan Laporan', 'fa-file-text', [['entpensyarah.php', 'Entrance Survey'], ['extpensyarah.php', 'Exit Survey'], ['entextpensyarah.php', 'Entrance & Exit']]],
            ['rekodpelajarpensyarah.php', 'Rekod Pelajar', 'fa-inbox'],
        ],
    ];
    foreach ($menus[$role] as $item) {
        if (is_array($item[2])) {
            echo '<li class="treeview"><a href="#"><i class="fa ' . $item[1] . '"></i> <span>' . eh($item[0]) . '</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a><ul class="treeview-menu">';
            foreach ($item[2] as [$href, $label]) {
                echo '<li><a href="' . $href . '"><i class="fa fa-circle-o"></i> ' . eh($label) . '</a></li>';
            }
            echo '</ul></li>';
        } else {
            echo '<li><a href="' . $item[0] . '"><i class="fa ' . $item[2] . '"></i> <span>' . eh($item[1]) . '</span></a></li>';
        }
    }
}

function shell_avatar($db)
{
    $role = $_SESSION['role'];
    $table = $role === 'admin' ? 'admin' : 'user';
    $row = mysqli_fetch_assoc(mysqli_query($db, "SELECT image FROM $table WHERE id = " . (int) $_SESSION['id']));
    if (!empty($row['image'])) {
        return $row['image'];
    }
    return ['admin' => './images/ipit.png', 'pelajar' => './img/asg.png', 'pensyarah' => './img/asgp.png'][$role];
}

// $active: page dalam menu yang perlu ditanda
function shell_start($title, $active = '')
{
    global $hubung;
    $role = $_SESSION['role'];
    $name = $role === 'admin' ? ($_SESSION['uname'] ?? '') : ($_SESSION['fullname'] ?? '');
    $avatar = shell_avatar($hubung);
    $home = 'dashboard' . $role . '.php';
    $profile = $role === 'admin' ? 'editprofileadmin.php' : "profile$role.php";
    $logout = $role === 'admin' ? 'logoutadmin.php' : 'logoutuser.php';
    $GLOBALS['shell_active'] = $active;
    ?><!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <title><?php echo eh($title); ?> · EAES</title>
  <?php include __DIR__ . '/importdesign.php'; ?>
  <?php include __DIR__ . '/theme.php'; ?>
  <link rel="stylesheet" href="css/panel.css?v=<?php echo filemtime(__DIR__ . '/css/panel.css'); ?>">
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <header class="main-header">
    <a href="<?php echo $home; ?>" class="logo"><span class="logo-mini"><b>EAES</b></span><span class="logo-lg"><b>EAES</b></span></a>
    <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button"><span class="sr-only">Buka menu</span></a>
      <div class="navbar-custom-menu"><ul class="nav navbar-nav">
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown"><img src="<?php echo eh($avatar); ?>" class="user-image js-avatar" alt="Menu akaun"> <span class="hidden-xs"><?php echo eh($name); ?></span></a>
          <ul class="dropdown-menu">
            <li class="user-header"><img src="<?php echo eh($avatar); ?>" class="img-circle js-avatar" alt=""><p><?php echo eh($name); ?><small><?php echo eh($_SESSION['email'] ?? ''); ?></small></p></li>
            <li class="user-footer">
              <div class="pull-left"><a href="<?php echo $profile; ?>" class="btn btn-default btn-flat">Profile</a></div>
              <div class="pull-right"><a href="<?php echo $logout; ?>" class="btn btn-default btn-flat">Log out</a></div>
            </li>
          </ul>
        </li>
      </ul></div>
    </nav>
  </header>
  <aside class="main-sidebar"><section class="sidebar">
    <div class="user-panel">
      <div class="pull-left image"><img src="<?php echo eh($avatar); ?>" class="img-circle js-avatar" alt=""></div>
      <div class="pull-left info"><p><?php echo eh($name); ?></p><i class="fa fa-circle text-success"></i> Online</div>
    </div>
    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">MENU UTAMA</li>
      <?php shell_menu($role); ?>
    </ul>
  </section></aside>
  <div class="content-wrapper">
    <section class="content panel-page">
<?php
}

function shell_end($extra = '')
{
    ?>
    </section>
  </div>
</div>
<script src="./adminlte/bower_components/jquery/dist/jquery.min.js"></script>
<script src="./adminlte/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="./adminlte/dist/js/adminlte.min.js"></script>
<script src="./js/sweetalert.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var link = document.querySelector('.sidebar-menu a[href="' + <?php echo json_encode($GLOBALS['shell_active'] ?? ''); ?> + '"]');
  if (link) link.parentElement.classList.add('active');
  document.querySelectorAll('[data-filter]').forEach(function (box) {
    box.addEventListener('input', function () {
      var q = box.value.trim().toLowerCase();
      document.querySelectorAll(box.dataset.filter).forEach(function (item) {
        item.style.display = item.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
      });
    });
  });
  document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      navigator.clipboard.writeText(button.dataset.copy).then(function () { button.textContent = 'Disalin'; });
    });
  });
});
</script>
<?php
    if (!empty($_SESSION['status'])) {
        echo '<script>swal({title: "' . ejs($_SESSION['status']) . '", icon: "' . ejs($_SESSION['status_code'] ?? 'info') . '"});</script>';
        unset($_SESSION['status']);
    }
    echo $extra . '</body></html>';
}
