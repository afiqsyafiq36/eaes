<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
admin_confirm_password($hubung);
$_SESSION['status'] = "Akaun pengguna telah berjaya dipadamkan!";
$_SESSION['status_code'] = "success";

$id = (int) ($_POST['id_del'] ?? 0);

$padam = mysqli_query($hubung, "DELETE FROM akaun WHERE level IN (1,2) AND id = '$id'"); 
	echo "<script>
	      window.location = 'detailuser.php'</script>";
?>