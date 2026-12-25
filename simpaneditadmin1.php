<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();

	$old_password = $_POST['opw'];
	// $new_password = mysqli_real_escape_string($hubung, $_POST['npw'] ?? '');
	$confirm_password = $_POST['cpw'];
	$email = mysqli_real_escape_string($hubung, $_POST['email'] ?? '');
	$notel = mysqli_real_escape_string($hubung, $_POST['notel'] ?? '');

	$query = mysqli_query($hubung,"SELECT * FROM (SELECT * FROM akaun WHERE level = 3) admin WHERE id = ".(int) $_SESSION['id']."");
	$data = mysqli_fetch_array($query);
	$password_hash_db = $data['password'];

	if(password_verify($old_password, $password_hash_db)) 
	{
		$password_hash = password_hash($confirm_password, PASSWORD_DEFAULT);
		$kemaskini = mysqli_query($hubung, "UPDATE akaun SET password = '$password_hash',email = '$email',notel = '$notel' WHERE level = 3 AND id = ".(int) $_SESSION['id']);

		$_SESSION['status'] = "Maklumat anda telah berjaya dikemaskini!";
		$_SESSION['status_code'] = "success";

		echo "<script>
			window.location = 'editprofileadmin.php'</script>";
	}
	else
	{
		$_SESSION['status'] = "Maklumat gagal dikemaskini! Sila cuba lagi.";
		$_SESSION['status_code'] = "error";

		echo "<script>
		window.location = 'editprofileadmin.php'</script>";
	}

	
?>