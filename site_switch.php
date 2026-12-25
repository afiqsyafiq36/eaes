<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
$_SESSION['site_filter'] = (int) ($_POST['site'] ?? 0);
$back = basename((string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH));
header('Location: ' . (preg_match('/^\w+\.php$/', $back) ? $back : 'dashboardadmin.php'));
exit;
