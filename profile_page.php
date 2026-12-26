<?php
/**
 * Page profil untuk admin, pelajar dan pensyarah.
 * Maklumat akaun dan kata laluan ialah borang berasingan.
 */
require_once __DIR__ . '/shell.php';

function profile_done($message, $code = 'success')
{
    $_SESSION['status'] = $message;
    $_SESSION['status_code'] = $code;
    header('Location: ' . basename($_SERVER['SCRIPT_NAME']));
    exit;
}

function profile_save($db, $role, $table, $me)
{
    $id = (int) $_SESSION['id'];
    $action = (string) ($_POST['action'] ?? '');
    $current = (string) ($_POST['current'] ?? '');

    if ($action === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify($current, $me['password'])) {
            profile_done('Kata laluan semasa salah.', 'error');
        }
        if (strlen($new) < 8 || $new !== (string) ($_POST['confirm'] ?? '')) {
            profile_done('Kata laluan baharu mesti sekurang-kurangnya 8 aksara dan sama di kedua-dua ruang.', 'error');
        }
        $remembered = isset($_COOKIE['eaes_ingat']);
        remember_query($db, "UPDATE $table SET password = ? WHERE id = ?", 'si', password_hash($new, PASSWORD_DEFAULT), $id);
        // Peranti lain dilog keluar; peranti ini kekal diingati
        session_regenerate_id(true);
        $_SESSION['pw_at'] = time();
        if ($remembered) {
            remember_forget($db);
            remember_issue($db, $role, $id);
        }
        if ($role === 'admin') {
            audit_write($db, 'Tukar kata laluan sendiri');
        }
        profile_done('Kata laluan telah ditukar.');
    }

    if ($action !== 'info') {
        return;
    }
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        profile_done('Email tidak sah.', 'error');
    }
    // Email digunakan untuk reset kata laluan dan login Google, jadi perlu pengesahan
    if (strcasecmp($email, (string) $me['email']) !== 0 && !password_verify($current, $me['password'])) {
        profile_done('Kata laluan tidak sah. Email tidak ditukar.', 'error');
    }

    if ($role === 'admin') {
        remember_query($db, 'UPDATE akaun SET email = ?, notel = ? WHERE level = 3 AND id = ?', 'ssi', $email, trim((string) ($_POST['notel'] ?? '')), $id);
        audit_write($db, 'Kemaskini profil sendiri');
    } else {
        $name = trim((string) ($_POST['fname'] ?? ''));
        $old = (string) $me['fullname'];
        if ($name === '') {
            profile_done('Nama penuh tidak boleh kosong.', 'error');
        }
        // Rekod survey dikaitkan ikut nama penuh
        if ($name !== $old && remember_query($db, 'SELECT 1 FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE fullname = ? AND id <> ?', 'si', $name, $id)) {
            profile_done('Nama ini sudah digunakan oleh akaun lain.', 'error');
        }
        $shared = remember_query($db, 'SELECT 1 FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE fullname = ? AND id <> ?', 'si', $old, $id);
        remember_query($db, 'UPDATE akaun SET fullname = ?, nomatrik = ?, email = ? WHERE level IN (1,2) AND id = ?', 'sssi', $name, trim((string) ($_POST['matrik'] ?? '')), $email, $id);
        if ($name !== $old && !$shared) {
            remember_query($db, 'UPDATE entrance SET fullname = ? WHERE fullname = ?', 'ss', $name, $old);
            remember_query($db, 'UPDATE ext SET fullname = ? WHERE fullname = ?', 'ss', $name, $old);
        }
        $_SESSION['fullname'] = $name;
        $_SESSION['nomatrik'] = trim((string) ($_POST['matrik'] ?? ''));
        // Sesi hanya boleh diisi jika masih kosong (contohnya selepas daftar guna Google)
        $sesi = mb_substr(trim((string) ($_POST['sesi'] ?? '')), 0, 20);
        if ($sesi !== '' && (string) $me['sesi'] === '') {
            remember_query($db, 'UPDATE akaun SET sesi = ? WHERE level = 1 AND id = ?', 'si', $sesi, $id);
            $_SESSION['sesi'] = $sesi;
        }
        remember_query($db, 'INSERT INTO activity_history (activity, created_date, site_id) VALUES (?, NOW(), ?)', 'si', "Pengguna $name telah mengemaskini maklumat akaun", site_of_user($db, $id));
    }
    $_SESSION['email'] = $email;
    profile_done('Maklumat telah disimpan.');
}

function profile_count($db, $sql)
{
    return (int) mysqli_num_rows(mysqli_query($db, $sql));
}

function profile_field($label, $name, $value, $type = 'text', $extra = 'required')
{
    echo '<div class="form-group"><label>' . eh($label) . '</label><input class="form-control" type="' . $type . '"' . ($name ? ' name="' . $name . '"' : ' disabled') . ' value="' . eh($value) . '" ' . $extra . '></div>';
}

function profile_page($db)
{
    site_setup($db);
    $role = $_SESSION['role'];
    $table = 'akaun';
    $me = remember_account($db, $role, $_SESSION['id']);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        profile_save($db, $role, $table, $me);
    }

    if ($role === 'admin') {
        $title = rbac_position($db, (int) $me['id'])['name'];
        $stats = [
            'Pelajar' => profile_count($db, "SELECT id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '1' AND " . site_where('site_id')),
            'Pensyarah' => profile_count($db, "SELECT id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '2' AND " . site_where('site_id')),
            'Kursus' => profile_count($db, 'SELECT 1 FROM kursus WHERE ' . course_where()),
        ];
    } elseif ($role === 'pelajar') {
        $title = 'Pelajar · Sesi ' . ($me['sesi'] ?: '-');
        $mine = "fullname = '" . mysqli_real_escape_string($db, $me['fullname']) . "'";
        $stats = [
            'Entrance diisi' => profile_count($db, "SELECT 1 FROM entrance WHERE $mine"),
            'Exit diisi' => profile_count($db, "SELECT 1 FROM ext WHERE $mine"),
        ];
    } else {
        $title = 'Pensyarah';
        $stats = [
            'Pelajar' => profile_count($db, "SELECT id FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE level = '1' AND " . site_where('site_id')),
            'Entrance' => profile_count($db, 'SELECT 1 FROM entrance WHERE ' . site_where('site_id')),
            'Exit' => profile_count($db, 'SELECT 1 FROM ext WHERE ' . site_where('site_id')),
        ];
    }
    $display = $role === 'admin' ? $me['username'] : $me['fullname'];
    $upload = $role === 'admin' ? 'uploadprofile.php' : 'uploadprofileuser.php';

    shell_start('Profil', '');
    echo '<div class="card profile-hero"><label class="photo" title="Tukar gambar"><img class="js-avatar" src="' . eh(shell_avatar($db)) . '" alt="Gambar profil"><i class="fa fa-camera"></i><input type="file" id="photo" accept="image/*" style="display:none"></label>';
    echo '<div><h1>' . eh($display) . '</h1><span class="chip">' . eh($title) . '</span></div></div>';
    echo '<div class="stats">';
    foreach ($stats as $label => $number) {
        echo '<div class="card"><b>' . $number . '</b><span>' . eh($label) . '</span></div>';
    }
    echo '</div><div class="two"><div>';

    // Borang 1: maklumat akaun (kata laluan hanya jika email ditukar)
    echo '<form class="card" method="post" id="infoForm"><h2>Maklumat akaun</h2><p class="hint">Kata laluan hanya diminta jika email ditukar.</p>' . csrf_field() . '<input type="hidden" name="action" value="info">';
    profile_field('Username', '', $me['username'], 'text', '');
    if ($role === 'admin') {
        profile_field('Email', 'email', $me['email'], 'email', 'required id="email" data-old="' . eh($me['email']) . '"');
        profile_field('No. telefon', 'notel', $me['notel'], 'tel', '');
    } else {
        profile_field('Nama penuh', 'fname', $me['fullname']);
        profile_field('Nombor matrik', 'matrik', $me['nomatrik'], 'text', '');
        if ($role === 'pelajar' && (string) $me['sesi'] === '') {
            profile_field('Sesi', 'sesi', '', 'text', 'maxlength="20"');
        }
        profile_field('Email', 'email', $me['email'], 'email', 'required id="email" data-old="' . eh($me['email']) . '"');
    }
    echo '<input type="hidden" name="current">';
    echo '<button class="btn btn-primary btn-block btn-block-xs">Simpan maklumat</button></form></div><div>';

    // Borang 2: kata laluan sahaja
    echo '<form class="card" method="post" id="passwordForm"><h2>Tukar kata laluan</h2><p class="hint">Minimum 8 aksara. Peranti lain akan dilog keluar.</p>' . csrf_field() . '<input type="hidden" name="action" value="password">';
    foreach (['current' => ['Kata laluan semasa', 'current-password', ''], 'new' => ['Kata laluan baharu', 'new-password', 'minlength="8"'], 'confirm' => ['Sahkan kata laluan baharu', 'new-password', 'minlength="8"']] as $name => [$label, $auto, $extra]) {
        echo '<div class="form-group"><label>' . $label . '</label><input class="form-control" type="password" name="' . $name . '" autocomplete="' . $auto . '" ' . $extra . ' required></div>';
    }
    echo '<div class="checkbox"><label><input type="checkbox" id="showPassword"> Tunjuk kata laluan</label></div>';
    echo '<button class="btn btn-primary btn-block btn-block-xs">Tukar kata laluan</button></form>';

    if ($role === 'admin') {
        echo '<div class="card"><h2>Login Google</h2><p class="hint">Sambung akaun Google untuk log masuk tanpa kata laluan.</p><a class="btn btn-default btn-block btn-block-xs" href="google_admin.php"><i class="fa fa-google"></i> Urus akaun Google</a></div>';
    }
    echo '</div></div>';

    if ($role === 'admin') {
        echo '<div class="card"><h2>Aktiviti hari ini</h2>';
        $result = mysqli_query($db, 'SELECT activity, created_date FROM activity_history WHERE DATE(created_date) = CURRENT_DATE() AND ' . site_where('site_id') . ' ORDER BY created_date DESC LIMIT 20');
        $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
        foreach ($rows as $row) {
            echo '<div class="row-line"><div class="grow">' . eh($row['activity']) . '<small>' . eh(date('g:i a', strtotime($row['created_date']))) . '</small></div></div>';
        }
        echo $rows ? '</div>' : '<p class="hint">Belum ada aktiviti.</p></div>';
    } else {
        echo '<div class="card"><h2>Kursus</h2>';
        foreach (mysqli_fetch_all(mysqli_query($db, 'SELECT kodkursus, namakursus FROM kursus WHERE ' . course_where()), MYSQLI_ASSOC) as $course) {
            echo '<div class="row-line"><span class="chip">' . eh($course['kodkursus']) . '</span><div class="grow">' . eh($course['namakursus']) . '</div></div>';
        }
        echo '</div>';
    }

    echo '<div class="modal fade" id="cropModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><button type="button" class="close" data-dismiss="modal">×</button><h4 class="modal-title">Laraskan gambar</h4></div><div class="modal-body"><div style="max-height:60vh"><img id="cropImage" alt="" style="max-width:100%"></div></div><div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" id="cropSave">Guna gambar</button></div></div></div></div>';

    ob_start();
    ?>
<script src="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
(function () {
  // Tukar email: minta kata laluan melalui dialog sebelum dihantar
  var form = document.getElementById('infoForm'), email = document.getElementById('email');
  form.addEventListener('submit', function (event) {
    if (form.current.value || email.value.trim().toLowerCase() === email.dataset.old.toLowerCase()) return;
    event.preventDefault();
    var input = document.createElement('input');
    input.type = 'password';
    input.className = 'form-control';
    input.placeholder = 'Kata laluan semasa';
    input.autocomplete = 'current-password';
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') document.querySelector('.swal-button--confirm').click();
    });
    swal({ title: 'Sahkan tukar email', text: 'Masukkan kata laluan untuk tukar email kepada ' + email.value.trim(), content: input, buttons: ['Batal', 'Sahkan'] })
      .then(function (ok) {
        if (!ok) return;
        if (!input.value) { swal({ title: 'Kata laluan diperlukan.', icon: 'error' }); return; }
        form.current.value = input.value;
        form.submit();
      });
    setTimeout(function () { input.focus(); }, 100);
  });
  document.getElementById('showPassword').addEventListener('change', function () {
    var show = this.checked;
    document.querySelectorAll('#passwordForm input[name]:not([type=hidden])').forEach(function (i) { i.type = show ? 'text' : 'password'; });
  });
  var file = document.getElementById('photo'), image = document.getElementById('cropImage'), cropper;
  file.addEventListener('change', function () {
    if (!file.files[0] || !window.Cropper) return;
    image.src = URL.createObjectURL(file.files[0]);
    $('#cropModal').modal('show');
  });
  $('#cropModal').on('shown.bs.modal', function () {
    cropper = new Cropper(image, { aspectRatio: 1, viewMode: 1 });
  }).on('hidden.bs.modal', function () {
    if (cropper) cropper.destroy();
    file.value = '';
  });
  document.getElementById('cropSave').addEventListener('click', function () {
    var data = cropper.getCroppedCanvas({ width: 400, height: 400 }).toDataURL('image/png');
    $.ajax({ url: <?php echo json_encode($upload); ?>, method: 'POST', data: { image: data },
      headers: { 'X-CSRF-Token': <?php echo json_encode(csrf_token()); ?> } })
      .done(function (path) {
        $('.js-avatar').attr('src', path);
        $('#cropModal').modal('hide');
        swal({ title: 'Gambar dikemaskini.', icon: 'success' });
      })
      .fail(function () { swal({ title: 'Gambar gagal dimuat naik.', icon: 'error' }); });
  });
})();
</script>
<?php
    shell_end(ob_get_clean());
}
