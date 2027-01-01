<?php
// Cost & Budget: kutipan (bayaran yang ditunggu), peringatan WhatsApp dan timeline
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/collect_lib.php';
$user = cost_begin($hubung);
collect_setup($hubung);
$post = function ($key) {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
};
$select = 'SELECT k.*, c.name AS customer, c.phone FROM cost_collections k JOIN cost_customers c ON c.id = k.customer_id WHERE ';
$find = function ($id) use ($hubung, $user, $select) {
    return rbac_query($hubung, $select . cost_scope($hubung, $user, 'k.') . ' AND k.id = ?', 'i', (int) $id)[0] ?? null;
};
$customers = rbac_query($hubung, 'SELECT * FROM cost_customers WHERE ' . cost_scope($hubung, $user) . ' AND id > ? ORDER BY name', 'i', 0);
$customers = array_column(array_filter($customers, function ($row) use ($hubung, $user) {
    return collect_can_edit($hubung, $user, $row);
}), null, 'id');

$message = '';
$type = 'success';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $post('action');
    $id = (int) $post('id');
    $row = $id ? $find($id) : null;
    if ($id && (!$row || !collect_can_edit($hubung, $user, $row))) {
        [$message, $type] = ['Rekod tidak dijumpai atau anda tiada akses untuk ubah.', 'danger'];
    } elseif ($action === 'save') {
        $customer = $customers[(int) $post('customer')] ?? null;
        $title = mb_substr($post('title'), 0, 100);
        $ref = mb_substr($post('ref'), 0, 40);
        $amount = cost_parse_amount($post('amount'));
        $due = cost_parse_date($post('due'));
        if (!$customer || $title === '' || !$amount || (float) $amount <= 0 || ($post('due') !== '' && !$due) || ($row && $row['status'] !== 'pending')) {
            [$message, $type] = ['Pilih pelanggan, isi tujuan dan jumlah yang sah. Hanya rekod belum bayar boleh diubah.', 'danger'];
        } elseif ($row) {
            rbac_query($hubung, 'UPDATE cost_collections SET owner_id = ?, site_id = ?, customer_id = ?, title = ?, amount = ?, due = ?, ref = ? WHERE id = ?', 'iiissssi', (int) $customer['owner_id'], (int) $customer['site_id'], (int) $customer['id'], $title, $amount, $due, $ref, $id);
            collect_event($hubung, $id, 'Rekod diubah');
            cost_log($hubung, $user, 'Ubah kutipan', "$title " . cost_money($amount));
            $message = 'Kutipan dikemas kini.';
        } else {
            // Kutipan milik pemilik pelanggan, supaya QR beliau yang dipaparkan
            rbac_query($hubung, 'INSERT INTO cost_collections (owner_id, site_id, customer_id, title, amount, due, ref, token) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', 'iiisssss', (int) $customer['owner_id'], (int) $customer['site_id'], (int) $customer['id'], $title, $amount, $due, $ref, bin2hex(random_bytes(24)));
            collect_event($hubung, mysqli_insert_id($hubung), 'Kutipan dicipta');
            cost_log($hubung, $user, 'Tambah kutipan', "$title " . cost_money($amount) . ' - ' . $customer['name']);
            $message = 'Kutipan ditambah.';
        }
    } elseif ($row && $action === 'paid' && $row['status'] === 'pending') {
        rbac_query($hubung, "UPDATE cost_collections SET status = 'paid', paid_on = ? WHERE id = ?", 'si', date('Y-m-d'), $id);
        collect_event($hubung, $id, 'Bayaran diterima');
        cost_log($hubung, $user, 'Terima bayaran', $row['title'] . ' ' . cost_money($row['amount']) . ' - ' . $row['customer']);
        $message = 'Ditanda sudah dibayar.';
    } elseif ($row && $action === 'cancel' && $row['status'] === 'pending') {
        rbac_query($hubung, "UPDATE cost_collections SET status = 'cancelled' WHERE id = ?", 'i', $id);
        collect_event($hubung, $id, 'Dibatalkan');
        cost_log($hubung, $user, 'Batal kutipan', $row['title'] . ' - ' . $row['customer']);
        $message = 'Kutipan dibatalkan.';
    } elseif ($row && $action === 'reopen' && $row['status'] !== 'pending') {
        rbac_query($hubung, "UPDATE cost_collections SET status = 'pending', paid_on = NULL WHERE id = ?", 'i', $id);
        collect_event($hubung, $id, 'Dibuka semula');
        cost_log($hubung, $user, 'Buka semula kutipan', $row['title'] . ' - ' . $row['customer']);
        $message = 'Kutipan dibuka semula.';
    } elseif ($row && $action === 'remind' && $row['status'] === 'pending') {
        // Mesej disediakan sahaja; pengguna sendiri yang tekan hantar di WhatsApp
        $text = 'Hai ' . $row['customer'] . ', peringatan mesra untuk bayaran *' . $row['title'] . '* sebanyak *' . cost_money($row['amount']) . '*'
            . ($row['due'] ? ' (due ' . cost_date($row['due']) . ')' : '') . ".\n\nButiran dan QR bayaran:\n" . collect_pay_url($row['token']) . "\n\nTerima kasih!";
        collect_event($hubung, $id, 'Peringatan WhatsApp dibuka');
        header('Location: https://wa.me/' . collect_wa_number($row['phone']) . '?text=' . rawurlencode($text));
        exit;
    }
}

$scope = cost_scope($hubung, $user, 'k.');
$all = rbac_query($hubung, $select . $scope . " AND k.id > ? ORDER BY k.status = 'pending' DESC, k.due IS NULL, k.due, k.id DESC", 'i', 0);
$filter = (int) ($_GET['customer'] ?? 0);
if ($filter) {
    $all = array_values(array_filter($all, function ($row) use ($filter) {
        return (int) $row['customer_id'] === $filter;
    }));
}
$totals = array_fill_keys(array_keys(COLLECT_STATUS), 0.0);
foreach ($all as $row) {
    $totals[collect_status($row)] += (float) $row['amount'];
}
$outstanding = $totals['pending'] + $totals['overdue'];
$rate = $totals['paid'] + $outstanding > 0 ? round($totals['paid'] / ($totals['paid'] + $outstanding) * 100) : 0;
// "Belum bayar" merangkumi yang overdue
$status = isset(COLLECT_STATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$rows = array_filter($all, function ($row) use ($status) {
    return $status === '' || collect_status($row) === $status || ($status === 'pending' && $row['status'] === 'pending');
});
$events = [];
foreach (rbac_query($hubung, 'SELECT e.* FROM cost_collection_events e JOIN cost_collections k ON k.id = e.collection_id WHERE ' . $scope . ' AND e.id > ? ORDER BY e.id', 'i', 0) as $event) {
    $events[(int) $event['collection_id']][] = $event;
}

cost_start('Kutipan', 'Bayaran yang anda tunggu daripada pelanggan.', $message, $type);
if (!collect_has_qr($hubung, $user)) {
    echo '<div class="alert alert-warning">Anda belum upload QR bayaran.' . (eaes_can('cost.settings') ? ' <a href="settings.php?tab=bayaran">Setup sekarang</a>' : ' Minta akses Settings untuk upload.') . '</div>';
}
echo '<div class="tiles">';
foreach (['Tertunggak' => cost_money($outstanding), 'Dikutip' => cost_money($totals['paid']), 'Overdue' => cost_money($totals['overdue']), 'Kadar kutipan' => $rate . '%'] as $label => $value) {
    echo '<div class="card"><span>' . $label . '</span><br><b style="font-size:20px">' . $value . '</b></div>';
}
echo '</div>';
$token = csrf_field();
?>
<div class="card">
  <div class="title-w-btn" style="flex-wrap:wrap">
    <?php if ($customers) { ?>
      <button type="button" class="btn btn-primary js-edit" data-id="" data-customer="<?php echo isset($customers[$filter]) ? $filter : ''; ?>" data-title="" data-amount="" data-due="" data-ref=""><i class="fa fa-plus"></i> Tambah kutipan</button>
    <?php } else { ?>
      <p class="hint" style="margin:0">Tambah pelanggan dahulu.</p>
    <?php } ?>
    <?php if (eaes_can('cost.customers')) { ?><a class="btn btn-default btn-sm" href="cost_customers.php">Pelanggan</a><?php } ?>
  </div>
  <div class="filters">
    <?php foreach (['' => 'Semua'] + COLLECT_STATUS as $value => $label) {
        echo '<a class="chip' . ($status === $value ? ' active' : '') . '" href="cost_collect.php?' . eh(http_build_query(array_filter(['status' => $value, 'customer' => $filter]))) . '">' . $label . '</a>';
    } ?>
    <?php if ($filter) { ?><a class="chip" href="cost_collect.php">&times; Semua pelanggan</a><?php } ?>
  </div>
  <input class="form-control" type="search" placeholder="Cari pelanggan atau tujuan" data-filter=".collection" aria-label="Cari kutipan">
  <?php foreach ($rows as $row) {
      $state = collect_status($row);
      $color = ['pending' => 'warning', 'overdue' => 'danger', 'paid' => 'success', 'cancelled' => 'default'][$state];
      $edit = collect_can_edit($hubung, $user, $row); ?>
    <div class="collection" style="border-bottom:1px solid var(--line);padding:10px 0">
      <div class="row-line" style="border:0;padding:0">
        <div class="grow"><b><?php echo eh($row['customer']); ?></b>
          <small><?php echo eh($row['title'] . ($row['ref'] !== '' ? ' · ' . $row['ref'] : '') . ($row['due'] ? ' · due ' . cost_date($row['due']) : '')); ?></small></div>
        <span class="label label-<?php echo $color; ?>"><?php echo COLLECT_STATUS[$state]; ?></span>
        <b><?php echo eh(cost_money($row['amount'])); ?></b>
      </div>
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
        <?php if ($edit && $row['status'] === 'pending') { ?>
          <?php if (collect_wa_number($row['phone']) !== '') { ?>
            <form method="post" target="_blank"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-success btn-sm" name="action" value="remind"><i class="fa fa-whatsapp"></i> Remind</button></form>
          <?php } ?>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-primary btn-sm" name="action" value="paid" data-confirm="Sahkan bayaran sudah diterima?">Terima</button></form>
          <button type="button" class="btn btn-default btn-sm js-edit" data-id="<?php echo (int) $row['id']; ?>" data-customer="<?php echo (int) $row['customer_id']; ?>" data-title="<?php echo eh($row['title']); ?>" data-amount="<?php echo eh($row['amount']); ?>" data-due="<?php echo eh(cost_date_input($row['due'])); ?>" data-ref="<?php echo eh($row['ref']); ?>">Ubah</button>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="cancel" data-confirm="Batalkan kutipan ini?">Batal</button></form>
        <?php } elseif ($edit) { ?>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="reopen" data-confirm="Buka semula kutipan ini?">Buka semula</button></form>
        <?php } ?>
        <?php if ($edit) { ?><button type="button" class="btn btn-default btn-sm" data-copy="<?php echo eh(collect_pay_url($row['token'])); ?>">Salin link</button><?php } ?>
        <button type="button" class="btn btn-link btn-sm" data-toggle="collapse" data-target="#time<?php echo (int) $row['id']; ?>">Timeline</button>
      </div>
      <div class="collapse" id="time<?php echo (int) $row['id']; ?>">
        <?php foreach ($events[(int) $row['id']] ?? [] as $event) { ?><small style="display:block;color:var(--muted)"><?php echo eh(date('j/n/Y H:i', (int) $event['at']) . ' · ' . $event['action']); ?></small><?php } ?>
      </div>
    </div>
  <?php } ?>
  <?php if (!$rows) { ?><p class="hint" style="margin-top:12px">Tiada rekod.</p><?php } ?>
</div>

<div class="modal fade" id="collectModal" tabindex="-1" role="dialog"><div class="modal-dialog">
  <form method="post" action="cost_collect.php" class="modal-content">
    <?php echo $token; ?><input type="hidden" name="id">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Kutipan</h4></div>
    <div class="modal-body">
      <div class="form-group"><label>Pelanggan</label><?php echo cost_select('customer', ['' => 'Pilih pelanggan'] + array_map(function ($row) {
          return $row['name'];
      }, $customers), '', 'required'); ?></div>
      <div class="form-group"><label>Jumlah (RM)</label><input class="form-control" type="number" name="amount" step="0.01" min="0.01" inputmode="decimal" required></div>
      <div class="form-group"><label>Tujuan</label><input class="form-control" name="title" maxlength="100" required placeholder="cth: Bil rumah"></div>
      <div class="form-group"><label>Due date</label><input class="form-control" type="text" name="due" <?php echo COST_DATE_ATTR; ?>></div>
      <div class="form-group"><label>No. rujukan (pilihan)</label><input class="form-control" name="ref" maxlength="40"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
      <button class="btn btn-primary" name="action" value="save">Simpan</button>
    </div>
  </form>
</div></div>
<?php
shell_end(<<<'HTML'
<script src="./adminlte/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script><script src="js/cost-date.js"></script>
<script>
$(document).on('click', '.js-edit', function () {
  var button = $(this), form = $('#collectModal form')[0];
  ['id', 'customer', 'title', 'amount', 'due', 'ref'].forEach(function (key) { $(form.elements[key]).val(button.attr('data-' + key)).trigger('change'); });
  $(form.elements.due).datepicker('update');
  $('#collectModal').modal('show');
});
</script>
HTML
);
