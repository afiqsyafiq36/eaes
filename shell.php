<?php
/**
 * Rangka page (header + menu navigasi) yang dikongsi oleh page Profil dan Akses Admin.
 */
// Satu menu untuk semua pengguna; setiap item dipaparkan ikut akses
function shell_items()
{
    global $hubung;
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin', 'pelajar', 'pensyarah'], true)) {
        return [];
    }
    $can = 'eaes_can';
    $analysis = $can('survey.view') || $can('lecturer.analysis')
        ? [['analisis.php?jenis=entrance', 'Entrance Survey'], ['analisis.php?jenis=exit', 'Exit Survey'], ['analisis.php?jenis=banding', 'Entrance & Exit']]
        : [];
    if ($can('survey.view')) {
        $analysis[] = ['total.php', 'Rekod Borang'];
    }
    $forms = array_merge($can('form.entrance') ? [['borangent.php', 'Entrance Survey']] : [], $can('form.exit') ? [['borangexit.php', 'Exit Survey']] : []);
    $tabs = rbac_tabs();
    // [label, ikon, href atau senarai sub menu]
    $items = [
        ['Dashboard', 'fa-dashboard', 'dashboard.php'],
        ['Overview', 'fa-trophy', $can('office.view') ? 'overview.php' : null],
        ['Pejabat Maya', 'fa-building', $can('office.view') ? 'office.php' : null],
        ['Borang', 'fa-file-text', $forms],
        ['Rekod Saya', 'fa-inbox', $can('record.own') ? [['rekodent.php', 'Entrance Survey'], ['rekodext.php', 'Exit Survey']] : []],
        ['Analisis', 'fa-bar-chart', $analysis],
        ['Rekod Pelajar', 'fa-inbox', $can('lecturer.students') ? 'rekodpelajarpensyarah.php' : null],
        ['Daftar Pengguna', 'fa-user-plus', $can('user.manage') && !$can('admin.manage') ? [['addPensyarah.php', 'Pensyarah'], ['addPelajar.php', 'Pelajar']] : []],
        ['Tambah Kursus', 'fa-folder-open', $can('course.manage') ? 'addCourse.php' : null],
        ['Data Maklumat', 'fa-file-text-o', array_merge($can('course.view') ? [['detailcourse.php', 'Kursus']] : [], $can('user.view') ? [['detailuser.php', 'Pengguna']] : [])],
        ['Cost & Budget', 'fa-money', array_merge(
            $can('cost.overview') ? [['cost_overview.php', 'Overview']] : [],
            $can('cost.list') ? [['cost_list.php', 'List']] : [],
            $can('cost.collect') ? [['cost_collect.php', 'Kutipan']] : [],
            $can('cost.customers') ? [['cost_customers.php', 'Pelanggan']] : [],
            $can('cost.report') ? [['cost_report.php', 'Report']] : [],
            $can('cost.logs') ? [['cost_logs.php', 'Logs']] : []
        )],
        ['IoT', 'fa-wifi', $can('iot.tools') ? [['iot_tools.php', 'Tools']] : []],
        ['Settings', 'fa-cog', $can('cost.settings') ? 'settings.php' : null],
        ['Access Control', 'fa-key', $tabs ? $tabs[0][0] : null],
    ];
    return array_filter($items, function ($item) {
        return !empty($item[2]);
    });
}

function shell_menu()
{
    $current = $GLOBALS['shell_active'] ?? '';
    if (strpos($current, '?') === false) {
        $current = rbac_script() . '.php';
    }
    foreach (shell_items() as [$label, $icon, $target]) {
        if (is_array($target)) {
            $open = in_array($current, array_column($target, 0), true);
            echo '<li class="treeview' . ($open ? ' active menu-open' : '') . '"><a href="#"><i class="fa ' . $icon . '"></i> <span>' . eh($label) . '</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a><ul class="treeview-menu"' . ($open ? ' style="display:block"' : '') . '>';
            foreach ($target as [$href, $name]) {
                echo '<li' . ($href === $current ? ' class="active"' : '') . '><a href="' . $href . '"><i class="fa fa-circle-o"></i> ' . eh($name) . '</a></li>';
            }
            echo '</ul></li>';
        } else {
            echo '<li' . ($target === $current ? ' class="active"' : '') . '><a href="' . $target . '"><i class="fa ' . $icon . '"></i> <span>' . eh($label) . '</span></a></li>';
        }
    }
}

// Gambar profil: fail yang hilang dianggap tiada gambar
function avatar_file($image)
{
    return $image && is_file(__DIR__ . '/' . $image) ? $image : '';
}

function shell_avatar($db)
{
    $role = $_SESSION['role'];
    $row = mysqli_fetch_assoc(mysqli_query($db, 'SELECT image FROM akaun WHERE id = ' . (int) $_SESSION['id']));
    return avatar_file($row['image'] ?? '')
        ?: ['admin' => './images/ipit.png', 'pelajar' => './img/asg.png', 'pensyarah' => './img/asgp.png'][$role];
}

// Bulatan dalam senarai user: gambar kalau ada, jika tidak huruf awal nama
function person_dot($image, $name)
{
    $file = avatar_file($image);
    return $file
        ? '<img class="dot" src="' . eh($file) . '" alt="">'
        : '<span class="dot">' . eh(mb_substr($name, 0, 1)) . '</span>';
}

// $active: page dalam menu yang perlu ditanda
function shell_start($title, $active = '')
{
    global $hubung;
    $role = $_SESSION['role'];
    $name = $role === 'admin' ? ($_SESSION['uname'] ?? '') : ($_SESSION['fullname'] ?? '');
    // Menu guna username supaya tidak terpotong; nama penuh ada dalam dropdown
    $short = $_SESSION['uname'] ?? $name;
    $avatar = shell_avatar($hubung);
    $home = 'dashboard.php';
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
          <a href="#" class="dropdown-toggle" data-toggle="dropdown"><img src="<?php echo eh($avatar); ?>" class="user-image js-avatar" alt="Menu akaun"> <span class="hidden-xs"><?php echo eh($short); ?></span></a>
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
      <div class="pull-left info"><p><?php echo eh($short); ?></p><i class="fa fa-circle text-success"></i> Online</div>
    </div>
    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">MENU UTAMA</li>
      <?php shell_menu(); ?>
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
