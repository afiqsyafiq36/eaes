<?php
// Settings. Tab Cost & Budget: rules untuk rekod transaksi daripada teks notification
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/chip_lib.php';
$owner = cost_begin($hubung);
cost_capture_setup($hubung);
collect_setup($hubung);
chip_setup($hubung);
$tab = ($_GET['tab'] ?? '') === 'bayaran' ? 'bayaran' : 'rules';
$sites = cost_sites($hubung, $owner);
$post = function ($key) {
    return trim((string) (is_string($_POST[$key] ?? '') ? ($_POST[$key] ?? '') : ''));
};
$rules = rbac_query($hubung, 'SELECT * FROM cost_capture_rules WHERE owner_id = ? ORDER BY CHAR_LENGTH(keyword) DESC, id', 'i', $owner);

$message = '';
$type = 'success';
$text = '';
$found = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $post('action');
    if ($action === 'qr') {
        $file = $_FILES['qr'] ?? null;
        $info = $file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024 ? @getimagesize($file['tmp_name']) : false;
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            [$message, $type] = ['Pilih gambar QR (JPG, PNG atau WebP) bawah 2MB.', 'danger'];
        } else {
            rbac_query($hubung, 'REPLACE INTO cost_payment_qr (owner_id, mime, data) VALUES (?, ?, ?)', 'iss', $owner, $info['mime'], file_get_contents($file['tmp_name']));
            cost_log($hubung, $owner, 'Upload QR bayaran');
            $message = 'QR disimpan.';
        }
    } elseif ($action === 'qr_delete') {
        rbac_query($hubung, 'DELETE FROM cost_payment_qr WHERE owner_id = ?', 'i', $owner);
        cost_log($hubung, $owner, 'Buang QR bayaran');
        $message = 'QR dibuang.';
    } elseif ($action === 'chip') {
        $brand = strtolower($post('brand_id'));
        $secret = $post('secret');
        $current = chip_account($hubung, $owner);
        $secret = $secret === '' ? ($current['secret'] ?? '') : $secret;
        $key = chip_master_key();
        if (!preg_match('/^[a-f0-9]{8}(-[a-f0-9]{4}){3}-[a-f0-9]{12}$/', $brand) || !preg_match('/^[\x21-\x7e]{10,300}$/', $secret)) {
            [$message, $type] = ['Isi Brand ID (format UUID) dan secret key daripada portal CHIP.', 'danger'];
        } elseif (!$key) {
            [$message, $type] = ['Server tidak dapat cipta kunci penyulitan, jadi secret key tidak disimpan.', 'danger'];
        } else {
            [$code] = chip_request($secret, 'GET', 'payment_methods/?currency=MYR&brand_id=' . $brand);
            if ($code >= 400 && $code < 500) {
                [$message, $type] = ['CHIP menolak Brand ID atau secret key itu. Tidak disimpan.', 'danger'];
            } else {
                rbac_query($hubung, 'REPLACE INTO cost_payment_chip (owner_id, brand_id, secret) VALUES (?, ?, ?)', 'iss', $owner, $brand, chip_encrypt($secret, $key));
                cost_log($hubung, $owner, 'Simpan tetapan CHIP');
                [$message, $type] = $code === 200 ? ['CHIP disambungkan.', 'success'] : ['Disimpan, tetapi server tidak dapat sahkan dengan CHIP sekarang.', 'warning'];
            }
        }
    } elseif ($action === 'chip_delete') {
        rbac_query($hubung, 'DELETE FROM cost_payment_chip WHERE owner_id = ?', 'i', $owner);
        cost_log($hubung, $owner, 'Buang tetapan CHIP');
        $message = 'CHIP diputuskan.';
    } elseif ($action === 'rule') {
        $keyword = mb_substr($post('keyword'), 0, 60);
        $category = mb_substr($post('category'), 0, 40);
        $name = mb_substr($post('name'), 0, 80);
        $site = (int) $post('site');
        if (mb_strlen($keyword) < 2 || $category === '' || $name === '' || ($site && !isset($sites[$site]))) {
            [$message, $type] = ['Isi kata kunci (sekurang-kurangnya 2 huruf), kategori dan nama bil.', 'danger'];
        } else {
            rbac_query($hubung, 'INSERT INTO cost_capture_rules (owner_id, site_id, keyword, category, name) VALUES (?, ?, ?, ?, ?)', 'iisss', $owner, $site, $keyword, $category, $name);
            $message = 'Rule disimpan.';
        }
    } elseif ($action === 'delete') {
        rbac_query($hubung, 'DELETE FROM cost_capture_rules WHERE id = ? AND owner_id = ?', 'ii', (int) $post('id'), $owner);
        $message = 'Rule dipadam.';
    } elseif ($action === 'check' || $action === 'record') {
        $text = mb_substr($post('text'), 0, 500);
        $result = cost_capture_match($text, $rules);
        if (!is_array($result)) {
            [$message, $type] = [$result, 'warning'];
        } elseif ($action === 'check') {
            $found = $result;
        } else {
            [$rule, $amount] = $result;
            $hash = hash('sha256', date('Y-m-d') . '|' . preg_replace('/\s+/', ' ', $text));
            if (rbac_query($hubung, 'SELECT 1 FROM cost_capture_seen WHERE owner_id = ? AND hash = ?', 'is', $owner, $hash)) {
                [$message, $type] = ['Notification ini sudah direkod hari ini.', 'warning'];
            } else {
                $month = date('Y-m');
                $site = (int) $rule['site_id'];
                $same = rbac_query($hubung, 'SELECT id, amount, paid FROM cost_items WHERE owner_id = ? AND site_id = ? AND month = ? AND category = ? AND name = ?', 'iisss', $owner, $site, $month, $rule['category'], $rule['name'])[0] ?? null;
                if ($same) {
                    // Sudah bayar: jumlah transaksi ditambah. Belum bayar: jumlah diganti dengan yang dibayar.
                    $total = number_format($same['paid'] ? (float) $same['amount'] + $amount : $amount, 2, '.', '');
                    rbac_query($hubung, 'UPDATE cost_items SET amount = ?, paid = 1, paid_on = ? WHERE id = ? AND owner_id = ?', 'ssii', $total, date('Y-m-d'), (int) $same['id'], $owner);
                } else {
                    rbac_query($hubung, 'INSERT INTO cost_items (owner_id, site_id, month, category, name, account, amount, paid, paid_on) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)', 'iissssss', $owner, $site, $month, $rule['category'], $rule['name'], '', number_format($amount, 2, '.', ''), date('Y-m-d'));
                }
                rbac_query($hubung, 'INSERT INTO cost_capture_seen (owner_id, hash, at) VALUES (?, ?, ?)', 'isi', $owner, $hash, time());
                cost_log($hubung, $owner, 'Rekod dari notification', $rule['name'] . ' ' . cost_money($amount));
                $message = 'Direkod: ' . $rule['name'] . ' ' . cost_money($amount) . ' (' . cost_month_name($month) . ').';
                $text = '';
            }
        }
    }
    $rules = rbac_query($hubung, 'SELECT * FROM cost_capture_rules WHERE owner_id = ? ORDER BY CHAR_LENGTH(keyword) DESC, id', 'i', $owner);
}
$token = '<input type="hidden" name="_csrf" value="' . eh(csrf_token()) . '">';

cost_start('Settings', 'Tetapan modul sistem.', $message, $type);
?>
<ul class="nav nav-tabs" style="margin-bottom:14px">
  <li<?php echo $tab === 'rules' ? ' class="active"' : ''; ?>><a href="settings.php">Cost &amp; Budget</a></li>
  <li<?php echo $tab === 'bayaran' ? ' class="active"' : ''; ?>><a href="settings.php?tab=bayaran">Bayaran</a></li>
</ul>

<?php if ($tab === 'bayaran') {
    // Logo rasmi CHIP dipaparkan jika failnya diletakkan di img/chip-logo.png
    $logo = is_file(__DIR__ . '/img/chip-logo.png'); ?>
<div class="card">
  <h4>QR bayaran</h4>
  <p class="text-muted">QR DuitNow atau bank anda. Ia dipaparkan pada link bayaran yang dihantar kepada pelanggan.</p>
  <?php if (collect_has_qr($hubung, $owner)) { ?>
    <p><img src="pay.php?mine=1&amp;v=<?php echo time(); ?>" alt="QR bayaran anda" style="max-width:220px;width:100%;border:1px solid var(--line);border-radius:12px"></p>
  <?php } ?>
  <form method="post" action="settings.php?tab=bayaran" enctype="multipart/form-data">
    <?php echo $token; ?><input type="hidden" name="action" value="qr">
    <div class="form-group"><input class="form-control" type="file" name="qr" accept="image/jpeg,image/png,image/webp" required aria-label="Gambar QR"></div>
    <button class="btn btn-primary">Upload QR</button>
  </form>
  <?php if (collect_has_qr($hubung, $owner)) { ?>
    <form method="post" action="settings.php?tab=bayaran" style="margin-top:8px"><?php echo $token; ?><button class="btn btn-link text-danger" name="action" value="qr_delete" data-confirm="Buang QR ini?" style="padding:0">Buang QR</button></form>
  <?php } ?>
</div>
<?php $chip = chip_account($hubung, $owner); ?>
<div class="card">
  <h4>Payment gateway: <?php echo $logo ? '<img src="img/chip-logo.png" alt="CHIP" style="max-height:24px">' : '<b style="letter-spacing:2px">CHIP</b>'; ?>
    <?php if ($chip) { ?><span class="label label-success">Disambungkan</span><?php } ?></h4>
  <p class="text-muted">Pelanggan boleh bayar guna FPX, kad atau e-wallet terus ke akaun CHIP anda. Ambil Brand ID dan secret key dari portal CHIP (bahagian Developers). Guna key mod ujian dahulu.</p>
  <form method="post" action="settings.php?tab=bayaran" autocomplete="off">
    <?php echo $token; ?><input type="hidden" name="action" value="chip">
    <div class="form-group"><label>Brand ID</label><input class="form-control" name="brand_id" maxlength="36" required value="<?php echo eh($chip['brand_id'] ?? ''); ?>"></div>
    <div class="form-group"><label>Secret key</label><input class="form-control" type="password" name="secret" maxlength="300" autocomplete="new-password"<?php echo $chip ? ' placeholder="Tersimpan. Kosongkan jika tidak tukar"' : ' required'; ?>></div>
    <button class="btn btn-primary">Simpan</button>
  </form>
  <?php if ($chip) { ?>
    <form method="post" action="settings.php?tab=bayaran" style="margin-top:8px"><?php echo $token; ?><button class="btn btn-link text-danger" name="action" value="chip_delete" data-confirm="Putuskan CHIP?" style="padding:0">Putuskan CHIP</button></form>
  <?php } ?>
</div>
<?php shell_end(); exit; } ?>

<div class="card">
  <h4>Rekod daripada notification</h4>
  <p class="text-muted">Salin teks notification bank atau e-wallet, paste di sini, kemudian semak.</p>
  <form method="post">
    <?php echo $token; ?>
    <textarea class="form-control" name="text" id="captureText" rows="3" maxlength="500" required placeholder="cth: You have paid RM12.50 to KEDAI ALI"><?php echo eh($text); ?></textarea>
    <?php if ($found) { ?>
      <div class="alert alert-info" style="margin:10px 0 0">Akan direkod: <b><?php echo eh($found[0]['name']); ?></b> (<?php echo eh($found[0]['category']); ?>) <b><?php echo eh(cost_money($found[1])); ?></b>, Dah Bayar.</div>
    <?php } ?>
    <p style="margin:10px 0 0">
      <button class="btn btn-default" name="action" value="check">Semak</button>
      <button class="btn btn-primary" name="action" value="record">Rekod</button>
    </p>
  </form>
</div>

<div class="card">
  <h4>Rules</h4>
  <p class="text-muted">Jika teks mengandungi kata kunci, jumlah RM yang pertama direkod ke bil tersebut.</p>
  <?php foreach ($rules as $rule) { ?>
    <form method="post" style="display:flex;justify-content:space-between;gap:10px;align-items:center;border-bottom:1px solid var(--line);padding:8px 0">
      <?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $rule['id']; ?>">
      <span>Ada <b><?php echo eh($rule['keyword']); ?></b> &rarr; <?php echo eh($rule['category'] . ' / ' . $rule['name']); ?><?php echo isset($sites[(int) $rule['site_id']]) ? ' · ' . eh($sites[(int) $rule['site_id']]) : ''; ?></span>
      <button class="btn btn-link text-danger" name="action" value="delete" data-confirm="Padam rule ini?">Padam</button>
    </form>
  <?php } ?>
  <?php if (!$rules) { ?><p class="text-muted">Belum ada rule.</p><?php } ?>
  <form method="post" style="margin-top:14px">
    <?php echo $token; ?><input type="hidden" name="action" value="rule">
    <div class="form-group"><label>Kata kunci dalam notification</label><input class="form-control" name="keyword" maxlength="60" required placeholder="cth: TNB"></div>
    <div class="form-group"><label>Kategori</label><input class="form-control" name="category" maxlength="40" required placeholder="cth: Rumah"></div>
    <div class="form-group"><label>Nama bil</label><input class="form-control" name="name" maxlength="80" required placeholder="cth: TNB"></div>
    <div class="form-group"><label>System site</label><?php echo cost_select('site', [0 => 'Tiada (peribadi)'] + $sites, 0); ?></div>
    <button class="btn btn-primary">Tambah rule</button>
  </form>
</div>
<?php
// Teks boleh diisi melalui #t=... (bahagian selepas # tidak dihantar ke server)
shell_end(<<<'HTML'
<script>
(function () {
  if (location.hash.indexOf('#t=') !== 0) return;
  var text = location.hash.slice(3);
  try { text = decodeURIComponent(text); } catch (e) {}
  document.getElementById('captureText').value = text.slice(0, 500);
  history.replaceState(null, '', location.pathname);
})();
</script>
HTML
);
