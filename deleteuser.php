<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Akaun pengguna telah berjaya dipadamkan!";
$_SESSION['status_code'] = "success";

$id = (int) ($_GET['id_del'] ?? 0);

$padam = mysqli_query($hubung, "DELETE FROM user WHERE id = '$id'"); 
	echo "<script>
	      window.location = 'detailuser.php'</script>";
?>