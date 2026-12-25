<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Maklumat kursus telah berjaya dikemaskini!";
$_SESSION['status_code'] = "success";
    //update kursus

	$idpat = mysqli_real_escape_string($hubung, $_POST['idpat'] ?? '');
	$kkursus = mysqli_real_escape_string($hubung, $_POST['kodkursus'] ?? '');
	$nkursus = mysqli_real_escape_string($hubung, $_POST['namakursus'] ?? '');
	$sem = mysqli_real_escape_string($hubung, $_POST['semester'] ?? '');
	$detail = mysqli_real_escape_string($hubung, $_POST['keterangan'] ?? '');
	$cl1 = mysqli_real_escape_string($hubung, $_POST['clo1'] ?? '');
	$cl2 = mysqli_real_escape_string($hubung, $_POST['clo2'] ?? '');
	$cl3 = mysqli_real_escape_string($hubung, $_POST['clo3'] ?? '');
	
	$c1s1 = mysqli_real_escape_string($hubung, $_POST['c1s1'] ?? '');
	$c1s2 = mysqli_real_escape_string($hubung, $_POST['c1s2'] ?? '');
	$c1s3 = mysqli_real_escape_string($hubung, $_POST['c1s3'] ?? '');

	$c2s1 = mysqli_real_escape_string($hubung, $_POST['c2s1'] ?? '');
	$c2s2 = mysqli_real_escape_string($hubung, $_POST['c2s2'] ?? '');
	$c2s3 = mysqli_real_escape_string($hubung, $_POST['c2s3'] ?? '');

	$c3s1 = mysqli_real_escape_string($hubung, $_POST['c3s1'] ?? '');
	$c3s2 = mysqli_real_escape_string($hubung, $_POST['c3s2'] ?? '');
	$c3s3 = mysqli_real_escape_string($hubung, $_POST['c3s3'] ?? '');

	$kemaskini = mysqli_query($hubung, 
		"UPDATE kursus SET kodkursus = '$kkursus',namakursus = '$nkursus',semester = '$sem',keterangan = '$detail',CLO1 = '$cl1',CLO2 = '$cl2',CLO3 = '$cl3',C1S1 = '$c1s1',C1S2 = '$c1s2',C1S3 = '$c1s3',C2S1 = '$c2s1',C2S2 = '$c2s2',C2S3 = '$c2s3',C3S1 = '$c3s1',C3S2 = '$c3s2',C3S3 = '$c3s3'
		 WHERE idkursus = '$idpat' ");

	echo "<script>
	      window.location = 'detailcourse.php'</script>";



?>