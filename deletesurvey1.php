<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_post();
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
admin_confirm_password($hubung);

$id = (int) ($_POST['id_delete'] ?? 0);

if ($id != null) {

	$padam = mysqli_query($hubung, "DELETE FROM entrance WHERE idEnt = '$id'"); 
	$_SESSION['status'] = "Data telah berjaya dipadam!";
	$_SESSION['status_code'] = "success";
	echo "<script>window.location = 'total.php'</script>";

} else {
	$_SESSION['status'] = "Ralat telah terjadi. Sila rujuk admin sistem.";
	$_SESSION['status_code'] = "error";
}
?>