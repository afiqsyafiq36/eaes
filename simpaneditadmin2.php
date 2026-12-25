<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Data pengguna telah berjaya dikemaskini!";
$_SESSION['status_code'] = "success";
//update user
	   
	   $fullname = mysqli_real_escape_string($hubung, $_POST['fname'] ?? '');
	   $nomatrik = mysqli_real_escape_string($hubung, $_POST['matrik'] ?? '');
	   $email = mysqli_real_escape_string($hubung, $_POST['email'] ?? '');
	   $sesi = mysqli_real_escape_string($hubung, $_POST['sesi'] ?? '');
	   $sayaA = mysqli_real_escape_string($hubung, $_POST['papa2'] ?? '');

	   $userUpdate = mysqli_query($hubung, "UPDATE akaun SET fullname = '$fullname', nomatrik = '$nomatrik',email = '$email', sesi = '$sesi' WHERE level IN (1,2) AND id = '$sayaA' ");
	   
	   echo "<script>
	         window.location = 'detailuser.php'</script>";
?>