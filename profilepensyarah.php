<?php
require_once __DIR__ . '/auth.php';
eaes_require('pensyarah');


include "sambung.php";

if (session_status() === PHP_SESSION_NONE) session_start();
if (!$_SESSION['uname']) {
  header("location:userlogin.php");
}

//update
$id = $_SESSION['id'];
$fname = $_SESSION['fullname'];

$kemaskini = mysqli_query($hubung,"SELECT * FROM user WHERE id = '$id'");

while($editData = mysqli_fetch_array($kemaskini) ) {

  $user = $editData['username'];
  $pass = $editData['password'];
  $nama = $editData['fullname'];
  $matrik = $editData['nomatrik'];
  $email = $editData['email'];
  $sesiP = $editData['sesi'];
}

//total ent ext
$ags = mysqli_query($hubung,"SELECT * FROM entrance WHERE " . site_where('site_id') . "");
$Gent = mysqli_num_rows($ags);

//total ext ent
$agz = mysqli_query($hubung,"SELECT * FROM ext WHERE " . site_where('site_id') . "");
$Gext = mysqli_num_rows($agz);

$totalKira = $Gent + $Gext;

//jumlah pelajar
$tPelajar = mysqli_query($hubung,"SELECT * FROM user WHERE level = '1' AND " . site_where('site_id') . "");
$jumPelajar = mysqli_num_rows($tPelajar);

//jumlah kursus
$pKursus = mysqli_query($hubung,"SELECT * FROM kursus WHERE " . course_where());
$jumKursus = mysqli_num_rows($pKursus);

//include user query for image path
include "Quser.php";
?>


<!DOCTYPE html>
<html>
<head>
  
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Profile Pensyarah</title>
  <?php include "importdesign.php"; ?>
  <!-- Image Overlay Icon -->
  <link rel="stylesheet" href="./style/overlay-image.css">
  <?php include __DIR__ . '/theme.php'; ?>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <header class="main-header">
    <!-- Logo -->
    <a href="profilepensyarah.php" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b>EAES</b></span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg"><b>Pensyarah</b></span>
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
              <img id="uploaded_image1" src="<?= eh($imgPath); ?>" class="user-image" alt="User Image">
              <span class="hidden-xs"><?php echo eh($_SESSION['fullname']); ?></span>
            </a>
            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <img id="uploaded_image2" src="<?= eh($imgPath); ?>" class="img-circle" alt="User Image">

                <p>
                  <?php echo eh($_SESSION['uname']); ?> - Lecturer
                  <small><?php echo eh($_SESSION['email']); ?></small><br>
                </p>
              </li>
              <!--menu body-->
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="profilepensyarah.php" class="btn btn-default btn-flat">Profile</a>
                </div>
                <div class="pull-right">
                  <a href="logoutuser.php" class="btn btn-default btn-flat">Log out</a>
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
          <img id="uploaded_image3" src="<?= eh($imgPath); ?>" class="img-circle" alt="User Image">
        </div>
        <div class="pull-left info">
          <p><?php echo wordwrap(eh($_SESSION['fullname']),22,"<br>\n"); ?></p>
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
          <a href="dashboardpensyarah.php">
            <i class="fa fa-dashboard"></i> <span>Dashboard</span>
          </a>
        </li>

        
        <li class="treeview">
          <a href="#">
            <i class="fa fa-file-text"></i>
            <span>Analisis dan Laporan</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li><a href="entpensyarah.php"><i class="fa fa-circle-o text-aqua"></i> Entrance Survey</a></li>
            <li><a href="extpensyarah.php"><i class="fa fa-circle-o text-red"></i> Exit Survey</a></li>
            <li><a href="entextpensyarah.php"><i class="fa fa-circle-o"></i> Entrance & Exit Survey</a></li>
          </ul>
        </li>
        <li>
          <a href="rekodpelajarpensyarah.php">
            <i class="fa fa-inbox"></i> <span>Rekod Pelajar</span>
          </a>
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
        <small><?php echo eh($_SESSION['fullname']); ?></small>
      </h1>
      <ol class="breadcrumb">
        <li><a href="profilepensyarah.php"><i class="fa fa-user"></i> Profile</a></li>
        <li class="active"><?php echo eh($_SESSION['fullname']); ?></li>
      </ol>
    </section>

<!-- Main content -->
    <section class="content">

      <div class="row">
        <div class="col-md-3">

          <!-- Profile Image -->
          <div class="box box-primary">
            <div class="box-body box-profile">
              <div class="container">
                <form method="POST"><?php echo csrf_field(); ?>
                    <img id="uploaded_image4" src="<?= eh($imgPath) ?>" class="profile-user-img img-responsive img-circle" title="User Profile">
                    <label for="upload_image" class="overlay">
                        <i class="fa fa-camera" title="User Profile"></i>
                    </label>
                    <input type="file" name="image" class="image" id="upload_image" style="display:none" />
                </form>
              </div>

              <h3 class="profile-username text-center"><?php echo eh($_SESSION['uname']); ?></h3>

              <p class="text-muted text-center">Lecturer</p>

              <ul class="list-group list-group-unbordered">
                <li class="list-group-item">
                  <b>Ent & Ext</b> <a class="pull-right"><?php echo eh($totalKira); ?> borang</a>
                </li>
                <li class="list-group-item">
                  <b>Sesi Pengajian</b> <a class="pull-right"><?php echo eh($sesiP); ?></a>
                </li>
                <li class="list-group-item">
                  <b>Jumlah Pelajar</b> <a class="pull-right"><?php echo eh($jumPelajar); ?></a>
                </li>
                <li class="list-group-item">
                  <b>Jumlah Kursus</b> <a class="pull-right"><?php echo eh($jumKursus); ?></a>
                </li>
              </ul>

              <a href="rekodpelajarpensyarah.php" class="btn btn-primary btn-block"><b>More Detail  <i class="fa fa-arrow-circle-right"></i></b></a>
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
                    <h4 class="modal-title">User Profile Image</h4>
                  </div>
                    <!--modal body-->
                    <div class="modal-body">
                      <div class="img-container">
                          <div class="row">
                              <div class="col-md-8">
                                  <img src="" id="sample_image" class="img-responsive" />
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

              <strong><i class="fa fa-folder-open margin-r-5"></i> Senarai Kursus</strong>
<?php
   $no = 1;
   $kpd = mysqli_query($hubung,"SELECT * FROM kursus WHERE " . course_where());

while($dataCourse = mysqli_fetch_array($kpd)) {
     $kodkursus = $dataCourse['kodkursus'];
     $namakursus = $dataCourse['namakursus'];

?>

              <p class="text-muted"><li><?php echo eh($kodkursus.''.$namakursus) ?></li></p>
<?php
$no++;
}
?>
            
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
        </div>
        <!-- /.col -->
        <div class="col-md-9">
          <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
              <li class="active"><a href="#settings" data-toggle="tab">Settings</a></li>
            </ul>
            <div class="tab-content">
              
              <div class="active tab-pane" id="settings">
                <form class="form-horizontal" name="chngpwd" action="simpaneditpensyarah.php" method="POST" onSubmit="return valid();"><?php echo csrf_field(); ?>
                  <div class="form-group">
                    <label for="inputName" class="col-sm-2 control-label">Username</label>

                    <div class="col-sm-10">
                      <input disabled="" class="form-control" value="<?php echo eh($user); ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="inputName" class="col-sm-2 control-label">Nama Penuh</label>
                    <div class="col-sm-10">
                      <input type="text" name="fname" class="form-control" value="<?php echo eh($nama); ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="inputName" class="col-sm-2 control-label">Nombor Matrik</label>

                    <div class="col-sm-10">
                      <input type="text" name="matrik" class="form-control" value="<?php echo eh($matrik); ?>" required>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="inputEmail" class="col-sm-2 control-label">Email</label>

                    <div class="col-sm-10">
                      <input type="email" name="email" class="form-control" value="<?php echo eh($email); ?>" required>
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
                 <input type="hidden" name="idk" value="<?php echo eh($id); ?>">
                </form>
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
<?php include "importjs.php"; ?>
<script type="text/javascript">
    // $(document).on('click', ':not(form)[data-confirm]', function(e){
    //     if(!confirm($(this).data('confirm'))){
    //       e.stopImmediatePropagation();
    //       e.preventDefault();
    //     }
    // });
$(document).ready(function() {

//variable
var $modal = $('#myModal');
var image = document.getElementById('sample_image');
var cropper;
var uname = '<?= ejs(eh($user)) ?>';
var id = '<?= ejs(eh($id)) ?>';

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
        url:'uploadprofileuser.php',
					headers: { 'X-CSRF-Token': '<?php echo csrf_token(); ?>' },
        method:'POST',
        data:{image:base64data, username:uname, id_user:id},
        success:function(data)
        {
          $modal.modal('hide');
          $('#uploaded_image1').attr('src', data);
          $('#uploaded_image2').attr('src', data);
          $('#uploaded_image3').attr('src', data);
          $('#uploaded_image4').attr('src', data);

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
