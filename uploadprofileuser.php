<?php
require_once __DIR__ . '/auth.php';
eaes_require('pelajar', 'pensyarah');
include "sambung.php";

if (isset($_POST['image'])) {
	$parts = explode(',', $_POST['image'], 2);
	$data = isset($parts[1]) ? base64_decode($parts[1], true) : false;
	$info = $data ? @getimagesizefromstring($data) : false;

	// Terima PNG sahaja, maksimum 2MB
	if (!$info || $info[2] !== IMAGETYPE_PNG || strlen($data) > 2 * 1024 * 1024) {
		http_response_code(400);
		exit('Gambar tidak sah');
	}

	// Nama fail dijana oleh server, bukan daripada input pengguna
	$image_name = 'images/' . bin2hex(random_bytes(12)) . '.png';
	file_put_contents($image_name, $data);

	$id = (int) $_SESSION['id'];
	mysqli_query($hubung, "UPDATE akaun SET image = '$image_name' WHERE level IN (1,2) AND id = $id");

	echo eh($image_name);
}
