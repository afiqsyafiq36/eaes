<?php
//include
include "sambung.php";
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();

$username = mysqli_real_escape_string($hubung, $_POST['uname'] ?? '');
$password = $_POST['pass'];

//semakan data

$query = mysqli_query($hubung,"SELECT * FROM admin WHERE username = '$username'");

$cek = mysqli_num_rows($query);

    if($cek > 0) {

		$data = mysqli_fetch_array($query);
		$password_hash_db = $data['password'];

		if(password_verify($password, $password_hash_db))
		{
			//admin detail
			session_regenerate_id(true);
			$_SESSION = array();
			$_SESSION['role'] = 'admin';
			$_SESSION['uname'] = $data['username'];
			$_SESSION['email'] = $data['email'];
			$_SESSION['id'] = $data['id'];

			if(!empty($_POST['remember'])) 
			{
				//setcookie for remember function
				setcookie("admin_login",$username,time()+ (10 * 365 * 24 * 60 * 60));  
				setcookie("admin_password", "", time() - 3600);
			}
			else
			{
				//setcookie not checked remember
				if(isset($_COOKIE["admin_login"])) 
				{
					setcookie("admin_login", "");
				}
				if (isset($_COOKIE["admin_password"])) {
					setcookie("admin_password", "");
				}  
			}

			header("location:dashboardadmin.php");
		}
		else 
		{	
			echo "<script>alert('Maaf, kata laluan tidak sepadan. Sila cuba semula.')</script>";
	     	echo "<script>window.location.href='adminlogin.php';</script>";
		}
    }
    else {
		 //login gagal
	     echo "<script>alert('Maaf, akaun anda tiada padanan di dalam rekod')</script>";
	     echo "<script>window.location.href='adminlogin.php';</script>";
    }

?>