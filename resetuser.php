<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
admin_confirm_password($hubung);
$temp = temp_password();
$_SESSION['status'] = "Kata laluan sementara: $temp (salin sekarang, dipaparkan sekali sahaja)";
$_SESSION['status_code'] = "success";

$id = (int) ($_POST['id_reset'] ?? 0);
$password_hash = password_hash($temp, PASSWORD_DEFAULT);
$reset = mysqli_query($hubung, "UPDATE akaun SET password = '$password_hash' WHERE level IN (1,2) AND id = '$id'"); 
	echo "<script>
	      window.location = 'detailuser.php'</script>";
?>