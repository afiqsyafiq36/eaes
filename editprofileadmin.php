<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');


include "sambung.php";


if (session_status() === PHP_SESSION_NONE) session_start();
if (!$_SESSION['uname']) {
  header("location:adminlogin.php");
}

$id = $_SESSION['id'];
$tukar = mysqli_query($hubung,"SELECT * FROM admin ");

while($editDetail = mysqli_fetch_array($tukar) ) {

  $user = $editDetail['username'];
  $pass = $editDetail['password'];
  $email = $editDetail['email'];
  $notel = $editDetail['notel'];
  $imgPath = $editDetail['image'] ?? '';
}



$ag1 = mysqli_query($hubung,"SELECT * FROM user WHERE level = '1' AND " . site_where('site_id') . "");
$ag2 = mysqli_query($hubung, "SELECT * FROM user WHERE level = '2' AND " . site_where('site_id') . "");
$ag3 = mysqli_query($hubung, "SELECT * FROM kursus WHERE " . course_where());

$pelajar = mysqli_num_rows($ag1);
$pensyarah = mysqli_num_rows($ag2);
$kursus = mysqli_num_rows($ag3);

?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Profile Admin</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <!--import head-->
  <?php include "importdesign.php"; ?>
  <!-- Image Overlay Icon -->
  <link rel="stylesheet" href="./style/overlay-image.css">
  <?php include __DIR__ . '/theme.php'; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <header class="main-header">
    <!-- Logo -->
    <a href="editprofileadmin.php" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b>EAES</b></span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg"><b>Administrator</b></span>
    </a>
    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
        <span class="sr-only">Toggle navigation</span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
            
          <!-- User Account: style can be found in dropdown.less -->
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <?php if($imgPath != null) { ?>
                    <img id="uploaded_image1" src="<?= eh($imgPath); ?>" class="user-image" alt="User Image">
              <?php } else { ?>
                    <img id="uploaded_image1" src="./images/ipit.png" class="user-image" alt="User Image">
              <?php } ?>
              <span class="hidden-xs"><?php echo eh($_SESSION['uname']); ?></span>
            </a>
            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <?php if($imgPath != null) { ?>
                      <img id="uploaded_image2" src="<?= eh($imgPath) ?>" class="img-circle" alt="User Image">
                <?php } else { ?>
                      <img id="uploaded_image2" src="./images/ipit.png" class="img-circle" alt="User Image">
                <?php } ?>
                <p>
                  <?php echo eh($_SESSION['uname']); ?> - System Administrator
                  <small><?php echo eh($_SESSION['email']); ?></small>
                </p>
              </li>
              <!--menu body-->
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="editprofileadmin.php" class="btn btn-default btn-flat">Profile</a>
                </div>
                <div class="pull-right">
                  <a href="logoutadmin.php" class="btn btn-default btn-flat">Log out</a>
                </div>
              </li>
            </ul>
          </li>
          <!-- Control Sidebar Toggle Button -->
          <li>
            <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
          </li>
        </ul>
      </div>
    </nav>
  </header>
  <!-- Left side column. contains the logo and sidebar -->
  <aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
      <!-- Sidebar user panel -->
      <div class="user-panel">
        <div class="pull-left image">
          <?php if($imgPath != null) { ?>
                <img id="uploaded_image3" src="<?= eh($imgPath) ?>" class="img-circle" alt="User Image">
          <?php } else { ?>
                <img id="uploaded_image3" src="./images/ipit.png" class="img-circle" alt="User Image">
          <?php } ?>
        </div>
        <div class="pull-left info">
          <p><?php echo eh($_SESSION['uname']); ?></p>
          <i class="fa fa-circle text-success"></i> Online
        </div>
      </div>
      <!-- search form -->
      <form action="#" method="get" class="sidebar-form">
        <div class="input-group">
          <input type="text" name="q" class="form-control" placeholder="Search...">
          <span class="input-group-btn">
                <button type="submit" name="search" id="search-btn" class="btn btn-flat"><i class="fa fa-search"></i>
                </button>
              </span>
        </div>
      </form>
      <!-- /.search form -->
      <!-- sidebar menu: : style can be found in sidebar.less -->
      <ul class="sidebar-menu" data-widget="tree">
        <li class="header">MENU UTAMA</li>
        <li>
          <a href="dashboardadmin.php">
            <i class="fa fa-dashboard"></i> <span>Dashboard</span>
          </a>
        </li>
        <li><a href="overview.php"><i class="fa fa-trophy"></i> <span>Overview</span></a></li>
        <li><a href="office.php"><i class="fa fa-building"></i> <span>Pejabat Maya</span></a></li>

        
        <li class="treeview">
          <a href="#">
            <i class="fa fa-bar-chart"></i>
            <span>Analisis</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="ent.php"><i class="fa fa-circle-o text-aqua"></i> Entrance Survey</a></li>
            <li><a href="ext.php"><i class="fa fa-circle-o text-aqua"></i> Exit Survey</a></li>
            <li><a href="entext.php"><i class="fa fa-circle-o text-red"></i> Entrance & Exit Survey</a></li>
            <li><a href="total.php"><i class="fa fa-circle-o"></i> Rekod Borang Soal Selidik</a></li>
          </ul>
        </li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-user-plus"></i>
            <span>Daftar Pengguna</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="addPensyarah.php"><i class="fa fa-circle-o"></i> Pensyarah</a></li>
            <li><a href="addPelajar.php"><i class="fa fa-circle-o"></i> Pelajar</a></li>
          </ul>
        </li>
        <li>
          <a href="addCourse.php">
            <i class="fa fa-folder-open"></i> <span>Tambah Kursus</span>
          </a>
        </li>
        
        
        <li class="header">PENGURUSAN</li>
        <li class="treeview">
          <a href="#">
            <i class="fa fa-fw fa-file-text-o"></i>
            <span>Data Maklumat</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="detailcourse.php"><i class="fa fa-circle-o text-yellow"></i> Kursus</a></li>
            <li><a href="detailuser.php"><i class="fa fa-circle-o text-yellow"></i> Pengguna</a></li>
          </ul>
        </li>

      </ul>
    </section>
    <!-- /.sidebar -->
  </aside>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        Profile
        <small><?php echo eh($_SESSION['uname']); ?></small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="editprofileadmin.php"><i class="fa fa-user"></i> Profile</a></li>
        <li class="active"><?php echo eh($_SESSION['uname']); ?></li>
      </ol>
    </section>


    <!-- Main content -->
    <section class="content">

      <div class="row">
        <div class="col-md-3">

          <!-- Profile Image -->
          <div class="box box-primary">
            <div class="box-body box-profile">
              <div class="container text-center">
                <form method="POST" onsubmit="return false;"><?php echo csrf_field(); ?>
                  <div class="profile-avatar-wrap">
                    <?php if($imgPath != null) { ?>
                          <img id="uploaded_image4" src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8'); ?>" class="profile-user-img img-responsive img-circle" title="Klik untuk lihat profil" alt="Admin Profile" role="button" tabindex="0" aria-label="Lihat gambar profil">
                    <?php } else { ?>
                          <img id="uploaded_image4" src="./images/ipit.png" class="profile-user-img img-responsive img-circle" title="Klik untuk lihat profil" alt="Admin Profile" role="button" tabindex="0" aria-label="Lihat gambar profil">
                    <?php } ?>
                    <label for="upload_image" class="camera-badge" title="Tukar gambar profil" aria-label="Tukar gambar profil" tabindex="0">
                        <i class="fa fa-camera" aria-hidden="true"></i>
                    </label>
                    <input type="file" name="image" class="image" id="upload_image" accept="image/*" style="display:none" />
                  </div>
                </form>
              </div>
              <h3 class="profile-username text-center"><?php echo htmlspecialchars($_SESSION['uname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>

              <p class="text-muted text-center">System Administrator</p>

              <ul class="list-group list-group-unbordered">
                <li class="list-group-item">
                  <b>Pelajar</b> <a class="pull-right"><?php echo eh($pelajar); ?> orang</a>
                </li>
                <li class="list-group-item">
                  <b>Pensyarah</b> <a class="pull-right"><?php echo eh($pensyarah); ?> orang</a>
                </li>
                <li class="list-group-item">
                  <b>Kursus</b> <a class="pull-right"><?php echo eh($kursus); ?> kursus</a>
                </li>
              </ul>

              <a href="resetVisitor.php" class="btn btn-primary btn-block"><b>Reset User Log Session</b></a>
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->

          <!-- Profile Modal -->
            <!--modal start-->
            <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
              <div class="modal-dialog modal-lg">
                <div class="modal-content">
                  <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                    <h4 class="modal-title">Admin Profile Image</h4>
                  </div>
                    <!--modal body-->
                    <div class="modal-body">
                      <div class="img-container">
                          <div class="row">
                              <div class="col-md-8">
                                  <img src="" id="sample_image" class="img-responsive" />
                                  <!-- <img src="./images/pic3.jpg" class="img-responsive" /> -->
                                  <!-- <img src="./images/160550972716112020.png" class="img-responsive" /> -->
                              </div>
                              <div class="col-md-4">
                                  <div class="preview"></div>
                              </div>
                          </div>
                      </div>
                    </div>
                    <!--modal footer-->
                  <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="crop">Save changes</button>
                  </div>
                </div>
                <!-- /.modal-content -->
              </div>
              <!-- /.modal-dialog -->
            </div> 
            <!--modal end-->

          <!-- Photocard view modal (klik gambar = lihat; camera = upload) -->
          <div class="modal fade" id="profileViewModal" tabindex="-1" role="dialog" aria-labelledby="profileViewModalLabel" aria-hidden="true">
            <div class="modal-dialog photocard-dialog" role="document">
              <div class="modal-content photocard-content">
                <div class="modal-header photocard-header">
                  <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                  <h4 class="modal-title" id="profileViewModalLabel">Kad Profil</h4>
                </div>
                <div class="modal-body photocard-body">
                  <img id="profileViewPhoto" class="photocard-photo" src="./images/ipit.png" alt="Gambar profil">
                  <h3 class="photocard-name"><?php echo htmlspecialchars($_SESSION['uname'] ?? ($user ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                  <p class="photocard-role">System Administrator</p>
                  <p class="photocard-email"><?php echo htmlspecialchars($_SESSION['email'] ?? ($email ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="modal-footer photocard-footer">
                  <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                  <button type="button" class="btn btn-primary" id="btnChangeFromCard">
                    <i class="fa fa-camera"></i> Tukar gambar
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="box box-primary">
            <div class="box-body">
              <a class="btn btn-default btn-block" href="google_admin.php"><i class="fa fa-google margin-r-5"></i> Akaun Google</a>
            </div>
          </div>

          <!-- About Me Box -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">About </h3>
            </div>
            <!-- /.box-header -->
            <div class="box-body">
              <strong><i class="fa fa-book margin-r-5"></i>  Institusi</strong>

              <p class="text-muted">
                Kolej Vokasional Datuk Seri Abu Zahar Isnin
              </p>

              <hr>

              <strong><i class="fa fa-pencil margin-r-5"></i> Program</strong>

              <p class="text-muted">Teknologi Sistem Pengurusan Pangkalan Data dan Aplikasi Web</p>

              <hr>

              <strong><i class="fa fa-file-text-o margin-r-5"></i> Peringatan</strong>

              <div class="box-body">
              <blockquote>
                <p>Admin adalah seorang yang berdedikasi dalam mengekalkan privasi data maklumat pengguna dengan sebaiknya.</p>
                <small>Muhd Syafiq <cite title="Source Title"><a href="https://linktr.ee/afiqsyafiq36">@afiqsyafiq36</a></cite></small>
              </blockquote>
            </div>
            <!-- /.box-body -->
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
        </div>
        <!-- /.col -->
        <div class="col-md-9">
          <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
              <li class="active"><a href="#profile" data-toggle="tab">Activity</a></li>
              <li><a href="#settings" data-toggle="tab">Settings</a></li>
            </ul>
            <div class="tab-content">
              
              <div class="tab-pane" id="settings">
                <form class="form-horizontal" name="chngpwd" action="simpaneditadmin1.php" method="POST" onSubmit="return valid();"><?php echo csrf_field(); ?>
                  <div class="form-group">
                    <label for="inputName" class="col-sm-2 control-label">Username</label>

                    <div class="col-sm-10">
                      <input disabled="" class="form-control" value="<?php echo eh($user); ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="inputEmail" class="col-sm-2 control-label">Email</label>
                    
                    <div class="col-sm-10">
                      <input type="email" name="email" class="form-control" value="<?php echo eh($email); ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="inputName" class="col-sm-2 control-label">Nombor Telefon</label>

                    <div class="col-sm-10">
                      <input type="text" name="notel" class="form-control" value="<?php echo eh($notel); ?>" required>
                    </div>
                  </div>

                  <hr>
                  <div class="form-group">
                    <label for="inputPassword" class="col-sm-2 control-label">Old Password</label>
                    <div class="col-sm-10">
                      <input type="password" name="opw" class="form-control" placeholder="Recent password" required>
                    </div>
                  </div>

                  <div class="form-group">
                    <label for="inputPassword" class="col-sm-2 control-label">New Password</label>
                    <div class="col-sm-10">
                      <input type="password" name="npw" class="form-control" placeholder="New Password.." required>
                    </div>
                  </div>

                  <div class="form-group">
                    <label for="inputPassword" class="col-sm-2 control-label">Confirm Password</label>
                    <div class="col-sm-10">
                      <input type="password" name="cpw" class="form-control" placeholder="Retype your password.." required>
                    </div>
                  </div>

                  <div class="form-group">
                    <div class="col-sm-offset-2 col-sm-10">
                      <button type="submit" class="btn btn-danger" name="submit">Update</button>
                    </div>
                  </div>

                </form>
              </div>
              <!-- /.tab-pane -->
              <div class="active tab-pane" id="profile">
              <?php
                $query = mysqli_query($hubung,"SELECT * FROM activity_history WHERE DATE(created_date) = CURRENT_DATE() AND " . site_where('site_id') . " ORDER BY created_date DESC");
                $activity_count = ($query) ? mysqli_num_rows($query) : 0;
                if ($activity_count > 0) {
                  while($data = mysqli_fetch_array($query)) {
                    $activity = $data['activity'] ?? '';
                    $date_create = $data['created_date'] ?? '';
                    $date_display = $date_create !== '' ? date('Y-m-d H:i:s', strtotime($date_create)) : '';
              ?>
                <!-- Post -->
                <div class="post">
                  <div class="user-block">
                    <img class="img-circle img-bordered-sm" src="./images/bot.png" alt="user image">
                        <span class="username">
                          <a href="#">System bot</a>
                        </span>
                    <span class="description">System information - <time class="timeago" datetime="<?= htmlspecialchars($date_display, ENT_QUOTES, 'UTF-8'); ?>"></time></span>
                  </div>
                  <!-- /.user-block -->
                  <p>
                    <?= htmlspecialchars($activity, ENT_QUOTES, 'UTF-8'); ?>
                  </p>
                </div>
                <!-- /.post -->
              <?php
                  }
                } else {
              ?>
              <!-- Post -->
              <div class="post">
                  <div class="user-block">
                    <img class="img-circle img-bordered-sm" src="./images/bot.png" alt="user image">
                        <span class="username">
                          <a href="#">System bot</a>
                        </span>
                    <span class="description">System information - today</span>
                  </div>
                  <!-- /.user-block -->
                  <p>
                    No recent activity..
                  </p>
                </div>
                <!-- /.post -->
              <?php
                }
              ?>
                
                
              </div>
              <!-- /.tab-pane -->

            </div>
            <!-- /.tab-content -->
          </div>
          <!-- /.nav-tabs-custom -->
        </div>
        <!-- /.col -->
      </div>
      <!-- /.row -->

    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

   <footer class="main-footer">
    <div class="pull-right hidden-xs">
      <b>Version</b> 2
    </div>
    <strong>Projek Tahun Akhir ini dikemukakan kepada Kolej Vokasional Datuk Seri Abu Zahar Isnin</strong> Editor @afiqsyafiq36.
  </footer>


  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark" style="display: none;">
    <!-- Create the tabs -->
    <ul class="nav nav-tabs nav-justified control-sidebar-tabs">
    </ul>
    <!-- Tab panes -->
    <div class="tab-content">
      <!-- Home tab content -->
      <div class="tab-pane" id="control-sidebar-home-tab">
       

      </div>
      <!-- /.tab-pane -->
      
    </div>
  </aside>
  <!-- /.control-sidebar -->
  <!-- Add the sidebar's background. This div must be placed
       immediately after the control sidebar -->
  <div class="control-sidebar-bg"></div>
</div>
<!-- ./wrapper -->

<?php include "importfungsi.php"; ?>
<script type="text/javascript">
                           
$(document).ready(function() {

  //prevent user open the contextmenu (inspect elemen but can be open by f12 key)
  document.addEventListener('contextmenu', function(e) {
    e.preventDefault();
  });
  
  //variable
  var $modal = $('#myModal');
  var $viewModal = $('#profileViewModal');
  var image = document.getElementById('sample_image');
  var cropper;
  var uname = '<?= htmlspecialchars($user ?? '', ENT_QUOTES, 'UTF-8'); ?>';

  // Why separate from crop modal: click photo = view photocard; camera badge = upload
  function openProfilePhotocard() {
    var currentSrc = $('#uploaded_image4').attr('src') || './images/ipit.png';
    $('#profileViewPhoto').attr('src', currentSrc);
    $viewModal.modal('show');
  }

  $('#uploaded_image4').on('click', function (e) {
    e.preventDefault();
    openProfilePhotocard();
  }).on('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      openProfilePhotocard();
    }
  });

  $('#btnChangeFromCard').on('click', function () {
    $viewModal.modal('hide');
    // Open file picker after view modal starts closing
    setTimeout(function () {
      $('#upload_image').trigger('click');
    }, 250);
  });

  $('#upload_image').change(function(event){
		var files = event.target.files;

		var done = function(url){
			image.src = url;
			$modal.modal('show');
		};

		if(files && files.length > 0)
		{
			reader = new FileReader();
			reader.onload = function(event)
			{
				done(reader.result);
			};
			reader.readAsDataURL(files[0]);
		}
	});

	$modal.on('shown.bs.modal', function() {
		cropper = new Cropper(image, {
			aspectRatio: 1,
			viewMode: 3,
			preview:'.preview',
      responsive: true
		});
	}).on('hidden.bs.modal', function(){
		cropper.destroy();
   		cropper = null;
	});

	$('#crop').click(function(){
		canvas = cropper.getCroppedCanvas({
			width:400,
			height:400
		});

		canvas.toBlob(function(blob){
			url = URL.createObjectURL(blob);
			var reader = new FileReader();
			reader.readAsDataURL(blob);
			reader.onloadend = function(){
				var base64data = reader.result;
				$.ajax({
					url:'uploadprofile.php',
					headers: { 'X-CSRF-Token': '<?php echo csrf_token(); ?>' },
					method:'POST',
					data:{image:base64data, username:uname},
					success:function(data)
					{
						$modal.modal('hide');
						$('#uploaded_image1').attr('src', data);
            $('#uploaded_image2').attr('src', data);
            $('#uploaded_image3').attr('src', data);
            $('#uploaded_image4').attr('src', data);
            $('#profileViewPhoto').attr('src', data);

            //sweetalert
            swal({
              title: "Tahniah!",
              text: "Gambar telah berjaya di muat naik.",
              icon: "success",
            });
					}
				});
			};
		});
	});

  //modal close
  $('#close').modal('hide');

  //timeago function
  $("time.timeago").timeago();

});

//valid password changes
function valid()
{
  if(document.chngpwd.opw.value == null)
  {
    swal({ title: "Warning!", text: "Please fill out your old password", icon: "warning",});
    document.chngpwd.opw.focus();

    return false;
  }
  else if(document.chngpwd.npw.value == null)
  {
    swal({ title: "Warning!", text: "Please fill out your new password", icon: "warning",});
    document.chngpwd.npw.focus();

    return false;
  }
  else if(document.chngpwd.cpw.value == null)
  {
    swal({ title: "Warning!", text: "Please retype your password to confirm a new one", icon: "warning",});
    document.chngpwd.cpw.focus();

    return false;
  }
  else if(document.chngpwd.npw.value != document.chngpwd.cpw.value)
  {
    swal({ title: "Warning!", text: "Your new password and confirm password do not match", icon: "warning",});
    document.chngpwd.cpw.focus();

    return false;
  }

  return true;
}
</script> 

</body>
</html>

