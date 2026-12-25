<?php
// Rangka ringkas untuk page Admin, Position dan Log
function rbac_start($title, $message = '', $type = 'success')
{
    ?><!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo eh($title); ?> · EAES</title>
  <link rel="stylesheet" href="./adminlte/bower_components/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
  <style>
    body{font-family:'Plus Jakarta Sans',sans-serif;background:#f4f6fb;padding-bottom:40px}
    .top{background:#172a86;padding:12px 15px;margin-bottom:20px}
    .top a{color:#fff;font-weight:600;margin-right:16px;display:inline-block;padding:4px 0}
    .panel{border-radius:12px;overflow:hidden}
    td,th{vertical-align:middle!important}
  </style>
</head>
<body>
  <nav class="top">
    <a href="dashboardadmin.php">← Dashboard</a>
    <?php if (eaes_can('admin.manage')) { ?><a href="admins.php">Akaun Admin</a><?php } ?>
    <?php if (eaes_can('role.manage')) { ?><a href="positions.php">Position &amp; Akses</a><?php } ?>
    <?php if (eaes_can('site.manage')) { ?><a href="sites.php">Site</a><?php } ?>
    <?php if (eaes_can('log.view')) { ?><a href="auditlog.php">Log</a><?php } ?>
  </nav>
  <main class="container">
    <h2><?php echo eh($title); ?></h2>
    <?php if ($message !== '') { echo '<div class="alert alert-' . eh($type) . '">' . eh($message) . '</div>'; }
}

function rbac_end()
{
    echo '</main></body></html>';
}
