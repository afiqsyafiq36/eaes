<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
admin_confirm_password($hubung);
$_SESSION['status'] = "Data kursus telah berjaya dipadam!";
$_SESSION['status_code'] = "success";

$id = (int) ($_POST['id_del'] ?? 0);

$padam = mysqli_query($hubung, "DELETE FROM kursus WHERE idkursus = '$id'"); 
	echo "<script>
	      window.location = 'detailcourse.php'</script>";
?>