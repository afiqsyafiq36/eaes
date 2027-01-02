<?php
// Cost & Budget: pelanggan (orang yang perlu membayar)
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/collect_lib.php';
$user = cost_begin($hubung);
collect_setup($hubung);
$sites = cost_sites($hubung, $user);
$post = function ($key) {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
};
$find = function ($id) use ($hubung, $user) {
    return rbac_query($hubung, 'SELECT * FROM cost_customers WHERE id = ? AND ' . cost_scope($hubung, $user), 'i', (int) $id)[0] ?? null;
};

$message = '';
$type = 'success';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $id = (int) $post('id');
    $row = $id ? $find($id) : null;
    if ($id && (!$row || !collect_can_edit($hubung, $user, $row))) {
        [$message, $type] = ['Pelanggan tidak dijumpai atau anda tiada akses untuk ubah.', 'danger'];
    } elseif ($post('action') === 'delete' && $row) {
        if (rbac_query($hubung, 'SELECT 1 FROM cost_collections WHERE customer_id = ? LIMIT 1', 'i', $id)) {
            [$message, $type] = ['Pelanggan ini ada rekod kutipan, jadi tidak boleh dipadam.', 'warning'];
        } else {
            rbac_query($hubung, 'DELETE FROM cost_customers WHERE id = ?', 'i', $id);
            cost_log($hubung, $user, 'Padam pelanggan', $row['name']);
            $message = 'Pelanggan dipadam.';
        }
    } elseif ($post('action') === 'save') {
        $name = mb_substr($post('name'), 0, 80);
        $phone = mb_substr($post('phone'), 0, 20);
        $note = mb_substr($post('note'), 0, 255);
        $email = $post('email');
        $site = (int) $post('site');
        // Site asal rekod dibenarkan kekal walaupun pengubah bukan ahli site itu
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120)) {
            [$message, $type] = ['Format email tidak sah.', 'danger'];
        } elseif ($name === '' || ($phone !== '' && collect_wa_number($phone) === '') || ($site && !isset($sites[$site]) && $site !== (int) ($row['site_id'] ?? 0))) {
            [$message, $type] = ['Isi nama dan nombor WhatsApp yang sah (cth: 0123456789).', 'danger'];
        } elseif ($row) {
            rbac_query($hubung, 'UPDATE cost_customers SET site_id = ?, name = ?, phone = ?, email = ?, note = ? WHERE id = ?', 'issssi', $site, $name, $phone, $email, $note, $id);
            rbac_query($hubung, 'UPDATE cost_collections SET site_id = ? WHERE customer_id = ?', 'ii', $site, $id);
            cost_log($hubung, $user, 'Ubah pelanggan', $name);
            $message = 'Pelanggan dikemas kini.';
        } else {
            rbac_query($hubung, 'INSERT INTO cost_customers (owner_id, site_id, name, phone, email, note) VALUES (?, ?, ?, ?, ?, ?)', 'iissss', $user, $site, $name, $phone, $email, $note);
            cost_log($hubung, $user, 'Tambah pelanggan', $name);
            $message = 'Pelanggan ditambah.';
        }
    }
}

$rows = rbac_query($hubung, "SELECT c.*, COALESCE(SUM(CASE WHEN k.status = 'paid' THEN k.amount END), 0) AS paid,
    COALESCE(SUM(CASE WHEN k.status = 'pending' THEN k.amount END), 0) AS owed FROM cost_customers c
    LEFT JOIN cost_collections k ON k.customer_id = c.id WHERE " . cost_scope($hubung, $user, 'c.') . ' AND c.id > ? GROUP BY c.id ORDER BY c.name', 'i', 0);

cost_start('Pelanggan', 'Orang yang anda kutip bayaran daripadanya.', $message, $type);
$token = csrf_field();
?>
<div class="card">
  <div class="title-w-btn" style="flex-wrap:wrap">
    <button type="button" class="btn btn-primary js-edit" data-id="" data-name="" data-phone="" data-email="" data-note="" data-site="0"><i class="fa fa-plus"></i> Tambah pelanggan</button>
    <?php if (eaes_can('cost.collect')) { ?><a class="btn btn-default btn-sm" href="cost_collect.php">Kutipan</a><?php } ?>
  </div>
  <input class="form-control" type="search" placeholder="Cari nama, nombor atau email" data-filter=".customer" aria-label="Cari pelanggan">
  <?php foreach ($rows as $row) { ?>
    <div class="row-line customer">
      <div class="grow"><b><?php echo eh($row['name']); ?></b>
        <small><?php echo eh(trim($row['phone'] . ' · ' . $row['email'], ' ·')); ?><?php echo isset($sites[(int) $row['site_id']]) ? ' · ' . eh($sites[(int) $row['site_id']]) : ''; ?></small>
        <small>Dikutip <?php echo eh(cost_money($row['paid'])); ?> · Tertunggak <?php echo eh(cost_money($row['owed'])); ?></small>
        <?php if ($row['note'] !== '' && collect_can_edit($hubung, $user, $row)) { ?><small>📝 <?php echo eh($row['note']); ?></small><?php } ?>
      </div>
      <?php if (eaes_can('cost.collect')) { ?><a class="btn btn-default btn-sm" href="cost_collect.php?customer=<?php echo (int) $row['id']; ?>">Sejarah</a><?php } ?>
      <?php if (collect_can_edit($hubung, $user, $row)) { ?>
        <button type="button" class="btn btn-default btn-sm js-edit" aria-label="Ubah" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo eh($row['name']); ?>" data-phone="<?php echo eh($row['phone']); ?>" data-email="<?php echo eh($row['email']); ?>" data-note="<?php echo eh($row['note']); ?>" data-site="<?php echo (int) $row['site_id']; ?>"><i class="fa fa-pencil"></i></button>
      <?php } ?>
    </div>
  <?php } ?>
  <?php if (!$rows) { ?><p class="hint" style="margin-top:12px">Belum ada pelanggan.</p><?php } ?>
</div>

<div class="modal fade" id="customerModal" tabindex="-1" role="dialog"><div class="modal-dialog">
  <form method="post" action="cost_customers.php" class="modal-content">
    <?php echo $token; ?><input type="hidden" name="id">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Pelanggan</h4></div>
    <div class="modal-body">
      <button class="sr-only" name="action" value="save" tabindex="-1">Simpan</button>
      <div class="form-group"><label>Nama</label><input class="form-control" name="name" maxlength="80" required></div>
      <div class="form-group"><label>Nombor WhatsApp</label><input class="form-control" name="phone" maxlength="20" inputmode="tel" placeholder="0123456789"></div>
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" maxlength="120" placeholder="nama@contoh.com"></div>
      <div class="form-group"><label>System site</label><?php echo cost_select('site', [0 => 'Tiada (peribadi)'] + $sites, 0); ?></div>
      <div class="form-group"><label>Nota</label><textarea class="form-control" name="note" rows="2" maxlength="255"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-danger pull-left js-delete" name="action" value="delete" formnovalidate data-confirm="Padam pelanggan ini?">Padam</button>
      <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
      <button class="btn btn-primary" name="action" value="save">Simpan</button>
    </div>
  </form>
</div></div>
<?php
shell_end(<<<'HTML'
<script>
$(document).on('click', '.js-edit', function () {
  var button = $(this), form = $('#customerModal form')[0];
  ['id', 'name', 'phone', 'email', 'note', 'site'].forEach(function (key) { $(form.elements[key]).val(button.attr('data-' + key)).trigger('change'); });
  $('#customerModal .js-delete').toggle(button.attr('data-id') !== '');
  $('#customerModal').modal('show');
});
</script>
HTML
);
