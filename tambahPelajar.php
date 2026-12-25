<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
include "sambung.php";
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['status'] = "Pendaftaran pelajar baru berjaya ditambah!";
$_SESSION['status_code'] = "success";

if(isset($_POST['fname'])) {

  // variable
     $fullname = mysqli_real_escape_string($hubung, $_POST['fname'] ?? '');
     $nomatrik = mysqli_real_escape_string($hubung, $_POST['matrik'] ?? '');
     $email = mysqli_real_escape_string($hubung, $_POST['email'] ?? '');
     $sesi = mysqli_real_escape_string($hubung, $_POST['sesi'] ?? '');
     $username = mysqli_real_escape_string($hubung, $_POST['uname'] ?? '');
     $password = temp_password();
     $password_hash = password_hash($password, PASSWORD_DEFAULT);
     $level = mysqli_real_escape_string($hubung, $_POST['level'] ?? '');

     $site = site_for_new($hubung, $_POST['site_id'] ?? 0);

     $tambah = "INSERT INTO akaun (username,password,level,fullname,nomatrik,email,sesi,status,site_id) VALUES 
     ('$username','$password_hash','$level','$fullname','$nomatrik','$email','$sesi','2',$site)";

     $activity = "INSERT INTO activity_history (activity,created_date,site_id) VALUES ('Pelajar baru telah ditambah $fullname', NOW()," . $site . ")";

     $hasil = mysqli_query($hubung,$tambah);
     $added_activity = mysqli_query($hubung,$activity);

     $_SESSION['status'] = "Pendaftaran berjaya. Kata laluan sementara: $password (salin sekarang)";

     echo "<script>
        window.location='addPelajar.php'</script>";

}

?>