<?php 
include "sambung.php";
//umpukan nilai variable bagi input daripada login pengguna


require_once __DIR__ . '/auth.php';
require_post();
csrf_check();
$username = mysqli_real_escape_string($hubung, $_POST['uname'] ?? '');
$password = (string) ($_POST['pass'] ?? '');

require_once __DIR__ . '/login_guard.php';
$login_name = (string) ($_POST['uname'] ?? '');
if (login_blocked($hubung, $login_name)) {
    login_reject('Terlalu banyak cubaan. Sila cuba lagi selepas 15 minit.', 'userlogin.php');
}

$query = mysqli_query($hubung,"SELECT * FROM user WHERE username = '$username'");
$cek = mysqli_num_rows($query);


require_once __DIR__ . '/login_extras.php';
if (!turnstile_passed()) {
    login_reject('Sila lengkapkan semakan keselamatan dan cuba lagi.', 'userlogin.php');
}

//semakan

  	if($cek > 0) {

		 $data = mysqli_fetch_array($query);
		 $password_hash_db = $data['password'];

		if(password_verify($password, $password_hash_db))
		{
			login_succeeded($hubung, $login_name);
			session_regenerate_id(true);
			$_SESSION = array();
			$_SESSION['role'] = $data['level'] == '1' ? 'pelajar' : ($data['level'] == '2' ? 'pensyarah' : '');
			$_SESSION['uname'] = $data['username'];
			$_SESSION['id'] = $data['id'];
			require_once __DIR__ . '/presence.php';
			record_login($hubung, $_SESSION['role'], $data['id']);
			$_SESSION['fullname'] = $data['fullname'];
			$_SESSION['nomatrik'] = $data['nomatrik'];
			$_SESSION['email'] = $data['email'];
			$_SESSION['sesi'] = $data['sesi'];
			$_SESSION['level'] = $data['level'];

			if (!empty($_POST['remember']) && $_SESSION['role'] !== '') {
				remember_issue($hubung, $_SESSION['role'], $data['id']);
			} else {
				remember_forget($hubung);
			}

			
			if ($_SESSION['level'] != $data['level']) {
				echo "<script>alert('Akses tidak dibenarkan')</script>";
				echo "<script>window.location.href='userlogin.php';</script>";
			}
			elseif($_SESSION['level'] AND $data['level'] == '1') {
				
				//counter pages
				$page_name = "Dashboard Pelajar";
				include "countVisitor.php";
				$access_number = visitor($page_name);

				if (!empty($_POST['remember'])) 
				{
					//setcookie for remember function
					setcookie("user_login", $username, time() + (10 * 365 * 24 * 60 * 60));
					setcookie("user_password", "", time() - 3600);
				} 
				else 
				{
					//setcookie not checked remember
					if (isset($_COOKIE["user_login"])) {
						setcookie("user_login", "");
					}
					if (isset($_COOKIE["user_password"])) {
						setcookie("user_password","");
					}
				}

				header("location:dashboardpelajar.php");
			}
			elseif ($_SESSION['level'] AND $data['level'] == '2') {

				
				$page_name = "Dashboard Pensyarah";
				include "countVisitor.php";
				$access_number = visitor($page_name);

				if (!empty($_POST['remember'])) 
				{
					//setcookie for remember function
					setcookie("user_login", $username, time() + (10 * 365 * 24 * 60 * 60));
					setcookie("user_password", "", time() - 3600);
				} 
				else 
				{
					//setcookie not checked remember
					if (isset($_COOKIE["user_login"])) {
						setcookie("user_login", "");
					}
					if (isset($_COOKIE["user_password"])) {
						setcookie("user_password","");
					}
				}

				header("location:dashboardpensyarah.php");
			} 
			else {
				header("location:404page.php");
			}
		}
		else 
		{
			login_failed($hubung, $login_name);
			login_reject('Username atau kata laluan tidak sah.', 'userlogin.php');
		}
	     
	     
    }
    else {
	     //login gagal
	     login_failed($hubung, $login_name);
			login_reject('Username atau kata laluan tidak sah.', 'userlogin.php');
    }


?>