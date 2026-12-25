<?php
require_once __DIR__ . '/auth.php';
eaes_require('pelajar', 'pensyarah');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();

	$old_password = $_POST['opw'];
	$confirm_password = $_POST['cpw'];

	$namapenuh = mysqli_real_escape_string($hubung, $_POST['fname'] ?? '');
	$nomatrik = mysqli_real_escape_string($hubung, $_POST['matrik'] ?? '');
	$email = mysqli_real_escape_string($hubung, $_POST['email'] ?? '');
	$id = (int) $_SESSION['id'];

	$query = mysqli_query($hubung,"SELECT * FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE id = '$id'");
	$data = mysqli_fetch_array($query);
	$password_hash_db = $data['password']; 

	if(password_verify($old_password, $password_hash_db))
	{
		$password_hash = password_hash($confirm_password, PASSWORD_DEFAULT);
		$kemaskini = mysqli_query($hubung, "UPDATE akaun SET password = '$password_hash',fullname = '".mysqli_real_escape_string($hubung, $namapenuh)."',nomatrik = '$nomatrik',email = '$email' WHERE level IN (1,2) AND id = '$id' ");

		//record user activity
		$activity = "INSERT INTO activity_history (activity,created_date,site_id) VALUES ('Pengguna $namapenuh telah mengemaskini maklumat akaun', NOW()," . site_of_user($hubung, $_SESSION['id']) . ")";
		$added_activity = mysqli_query($hubung,$activity);

		$_SESSION['status'] = "Data anda telah berjaya dikemaskini!";
		$_SESSION['status_code'] = "success";
		echo "<script>window.location = 'profilepelajar.php'</script>";
	}
	else
	{	
		$_SESSION['status'] = "Maklumat gagal dikemaskini! Sila cuba lagi.";
		$_SESSION['status_code'] = "error";
		echo "<script>window.location = 'profilepelajar.php'</script>";
	}

?>