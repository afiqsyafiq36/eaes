<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Kata laluan pengguna telah berjaya di set semula!";
$_SESSION['status_code'] = "success";

$id = (int) ($_POST['id_reset'] ?? 0);
$password_hash = password_hash('123', PASSWORD_DEFAULT);
$reset = mysqli_query($hubung, "UPDATE user SET password = '$password_hash' WHERE id = '$id'"); 
	echo "<script>
	      window.location = 'detailuser.php'</script>";
?>