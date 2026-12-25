<?php
//include
include "sambung.php";
require_once __DIR__ . '/auth.php';
require_post();
csrf_check();

$username = mysqli_real_escape_string($hubung, $_POST['uname'] ?? '');
$password = (string) ($_POST['pass'] ?? '');

require_once __DIR__ . '/login_guard.php';
$login_name = (string) ($_POST['uname'] ?? '');
if (login_blocked($hubung, $login_name)) {
    login_reject('Terlalu banyak cubaan. Sila cuba lagi selepas 15 minit.', 'adminlogin.php');
}

require_once __DIR__ . '/login_extras.php';
if (!turnstile_passed()) {
    login_reject('Sila lengkapkan semakan keselamatan dan cuba lagi.', 'adminlogin.php');
}

//semakan data

$query = mysqli_query($hubung,"SELECT * FROM admin WHERE username = '$username'");

$cek = mysqli_num_rows($query);

    if($cek > 0) {

		$data = mysqli_fetch_array($query);
		$password_hash_db = $data['password'];

		if(password_verify($password, $password_hash_db))
		{
			//admin detail
			login_succeeded($hubung, $login_name);
			session_regenerate_id(true);
			$_SESSION = array();
			$_SESSION['role'] = 'admin';
			$_SESSION['uname'] = $data['username'];
			$_SESSION['email'] = $data['email'];
			$_SESSION['id'] = $data['id'];
			$_SESSION['pw_at'] = time();
			if (!empty($_POST['remember'])) {
				remember_issue($hubung, 'admin', $data['id']);
			} else {
				remember_forget($hubung);
			}
			require_once __DIR__ . '/presence.php';
			record_login($hubung, 'admin', $data['id']);
			audit_write($hubung, 'Log masuk', 'kata laluan');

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
			login_failed($hubung, $login_name);
			login_reject('Username atau kata laluan tidak sah.', 'adminlogin.php');
		}
    }
    else {
		 //login gagal
	     login_failed($hubung, $login_name);
			login_reject('Username atau kata laluan tidak sah.', 'adminlogin.php');
    }

?>