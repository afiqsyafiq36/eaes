<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Data telah berjaya dipadam!";
$_SESSION['status_code'] = "success";
$id = (int) ($_GET['id_delete'] ?? 0);

$padam = mysqli_query($hubung, "DELETE FROM ext WHERE idExt = '$id'"); 
	echo "<script>
	      window.location = 'total2.php'</script>";
?>