<?php
// Cost & Budget: kutipan (bayaran yang ditunggu), peringatan WhatsApp dan timeline
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/chip_lib.php';
$user = cost_begin($hubung);
collect_generate($hubung);
chip_setup($hubung);
// Webhook disekat oleh hosting, jadi bil CHIP terkini milik pengguna disemak bila page ini dibuka
foreach (rbac_query($hubung, "SELECT p.collection_id FROM cost_chip_purchases p JOIN cost_collections k ON k.id = p.collection_id
    WHERE p.owner_id = ? AND k.status = 'pending' AND p.status = 'created' AND p.created_at > ? GROUP BY p.collection_id ORDER BY MAX(p.created_at) DESC LIMIT 5", 'ii', $user, time() - 3 * 86400) as $waiting) {
    chip_sync($hubung, $waiting['collection_id']);
}
$post = function ($key) {
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
};
$select = 'SELECT k.*, c.name AS customer, c.phone, c.email FROM cost_collections k JOIN cost_customers c ON c.id = k.customer_id WHERE ';
$find = function ($id) use ($hubung, $user, $select) {
    return rbac_query($hubung, $select . cost_scope($hubung, $user, 'k.') . ' AND k.id = ?', 'i', (int) $id)[0] ?? null;
};
if (isset($_GET['proof'])) {
    $row = $find($_GET['proof']);
    $file = $row && collect_can_edit($hubung, $user, $row) ? (rbac_query($hubung, 'SELECT mime, data FROM cost_collect_proofs WHERE collection_id = ?', 'i', (int) $row['id'])[0] ?? null) : null;
    if (!$file) {
        http_response_code(404);
        exit('Bukti tidak dijumpai.');
    }
    header('Content-Type: ' . $file['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    header('Content-Disposition: inline; filename="bukti-' . (int) $row['id'] . '.' . ($file['mime'] === 'application/pdf' ? 'pdf' : substr($file['mime'], 6)) . '"');
    echo $file['data'];
    exit;
}
$customers = rbac_query($hubung, 'SELECT * FROM cost_customers WHERE ' . cost_scope($hubung, $user) . ' AND id > ? ORDER BY name', 'i', 0);
$customers = array_column(array_filter($customers, function ($row) use ($hubung, $user) {
    return collect_can_edit($hubung, $user, $row);
}), null, 'id');

$message = $_SESSION['collect_flash'] ?? '';
unset($_SESSION['collect_flash']);
$type = 'success';
$preview = [];
$bad = 0;
$pasted = '';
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
        $file = $_FILES['invoice'] ?? null;
        $mime = '';
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $mime = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024 ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : 'x';
        }
        if ($mime !== '' && !in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            [$message, $type] = ['Invois mesti PDF atau gambar (JPG, PNG, WebP) bawah 2MB.', 'danger'];
        } elseif (!$customer || $title === '' || !$amount || (float) $amount <= 0 || ($post('due') !== '' && !$due) || ($row && $row['status'] !== 'pending')) {
            [$message, $type] = ['Pilih pelanggan, isi tujuan dan jumlah yang sah. Hanya rekod belum bayar boleh diubah.', 'danger'];
        } elseif ($row) {
            rbac_query($hubung, 'UPDATE cost_collections SET owner_id = ?, site_id = ?, customer_id = ?, title = ?, amount = ?, due = ?, ref = ? WHERE id = ?', 'iiissssi', (int) $customer['owner_id'], (int) $customer['site_id'], (int) $customer['id'], $title, $amount, $due, $ref, $id);
            collect_event($hubung, $id, 'Rekod diubah');
            $saved = $id;
            cost_log($hubung, $user, 'Ubah kutipan', "$title " . cost_money($amount));
            $message = 'Kutipan dikemas kini.';
        } else {
            $saved = collect_create($hubung, $customer, $title, $amount, $due, $ref);
            if ($post('repeat') === '1') {
                rbac_query($hubung, 'INSERT INTO cost_collect_rules (owner_id, customer_id, title, amount, due_day, made_month) VALUES (?, ?, ?, ?, ?, ?)', 'iissis', (int) $customer['owner_id'], (int) $customer['id'], $title, $amount, $due ? (int) substr($due, 8, 2) : null, $due ? substr($due, 0, 7) : date('Y-m'));
            }
            cost_log($hubung, $user, 'Tambah kutipan', "$title " . cost_money($amount) . ' - ' . $customer['name']);
            $message = 'Kutipan ditambah.';
        }
        if ($mime !== '' && !empty($saved)) {
            rbac_query($hubung, 'REPLACE INTO cost_collect_files (collection_id, mime, data) VALUES (?, ?, ?)', 'iss', $saved, $mime, file_get_contents($file['tmp_name']));
        }
    } elseif ($action === 'rule_stop') {
        $rule = rbac_query($hubung, 'SELECT * FROM cost_collect_rules WHERE id = ?', 'i', (int) $post('rule'))[0] ?? null;
        if ($rule && collect_can_edit($hubung, $user, $rule)) {
            rbac_query($hubung, 'DELETE FROM cost_collect_rules WHERE id = ?', 'i', (int) $rule['id']);
            cost_log($hubung, $user, 'Henti kutipan berulang', $rule['title']);
            $message = 'Ulangan dihentikan.';
        }
    } elseif (($action === 'preview' || $action === 'import') && eaes_can('cost.customers')) {
        $pasted = mb_substr($post('list'), 0, 5000);
        foreach (preg_split('/\R/u', $pasted) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = collect_parse_line($line);
            if ($parsed && count($preview) < 50) {
                $preview[] = $parsed;
            } else {
                $bad++;
            }
        }
        if (!$preview) {
            [$message, $type] = ['Tiada baris yang boleh dibaca. Contoh: Aina 0123456789 RM50 Baju Raya', 'warning'];
        } elseif ($action === 'import') {
            $due = cost_parse_date($post('due'));
            foreach ($preview as $entry) {
                // Guna pelanggan sendiri yang sama nombor (atau nama) jika sudah ada
                $found = $entry['phone'] !== ''
                    ? array_filter($customers, function ($c) use ($entry, $user) { return (int) $c['owner_id'] === $user && collect_wa_number($c['phone']) === collect_wa_number($entry['phone']); })
                    : array_filter($customers, function ($c) use ($entry, $user) { return (int) $c['owner_id'] === $user && mb_strtolower($c['name']) === mb_strtolower($entry['name']); });
                $customer = reset($found);
                if (!$customer) {
                    rbac_query($hubung, 'INSERT INTO cost_customers (owner_id, name, phone) VALUES (?, ?, ?)', 'iss', $user, $entry['name'], $entry['phone']);
                    $customer = ['id' => mysqli_insert_id($hubung), 'owner_id' => $user, 'site_id' => 0, 'name' => $entry['name'], 'phone' => $entry['phone']];
                    $customers[$customer['id']] = $customer;
                }
                collect_create($hubung, $customer, $entry['title'], $entry['amount'], $due);
            }
            cost_log($hubung, $user, 'Paste senarai kutipan', count($preview) . ' rekod');
            // Redirect supaya muat semula page tidak menambah rekod sekali lagi
            $_SESSION['collect_flash'] = count($preview) . ' kutipan ditambah.' . ($bad ? " $bad baris dilangkau." : '');
            header('Location: cost_collect.php');
            exit;
        }
    } elseif ($row && $action === 'receipt' && $row['status'] === 'paid') {
        $text = 'Hai ' . $row['customer'] . ', terima kasih. Bayaran *' . $row['title'] . '* sebanyak *' . cost_money($row['amount']) . "* sudah diterima.\n\nResit:\n" . collect_pay_url($row['token']);
        collect_event($hubung, $id, 'Resit WhatsApp dibuka');
        header('Location: https://wa.me/' . collect_wa_number($row['phone']) . '?text=' . rawurlencode($text));
        exit;
    } elseif ($row && $action === 'chip_check' && $row['status'] === 'pending') {
        [$message, $type] = chip_sync($hubung, $id) ? ['CHIP sahkan bayaran diterima.', 'success'] : ['CHIP belum tunjuk bayaran untuk rekod ini.', 'warning'];
    } elseif ($row && $action === 'proof_reject' && $row['status'] === 'pending') {
        rbac_query($hubung, 'DELETE FROM cost_collect_proofs WHERE collection_id = ?', 'i', $id);
        collect_event($hubung, $id, 'Bukti bayaran ditolak');
        cost_log($hubung, $user, 'Tolak bukti bayaran', $row['title'] . ' - ' . $row['customer']);
        $message = 'Bukti ditolak. Pembayar boleh hantar semula.';
    } elseif ($row && $action === 'email_log' && in_array($row['status'], ['pending', 'paid'], true)) {
        collect_event($hubung, $row['id'], $row['status'] === 'paid' ? 'Draf email resit dibuka' : 'Draf email peringatan dibuka');
        http_response_code(204);
        exit;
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
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kutipan-' . date('Y-m-d') . '.csv"');
    $safe = function ($value) {
        return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" . $value : (string) $value;
    };
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Pelanggan', 'No Telefon', 'Email', 'Tujuan', 'Rujukan', 'Jumlah', 'Due Date', 'Status', 'Tarikh Bayar'], ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map($safe, [$row['customer'], $row['phone'], $row['email'], $row['title'], $row['ref'], $row['amount'], $row['due'], COLLECT_STATUS[collect_status($row)], $row['paid_on']]), ',', '"', '');
    }
    exit;
}
$rules = rbac_query($hubung, 'SELECT r.*, c.name AS customer, c.site_id FROM cost_collect_rules r JOIN cost_customers c ON c.id = r.customer_id ORDER BY r.id');
$rules = array_filter($rules, function ($rule) use ($hubung, $user) {
    return collect_can_edit($hubung, $user, $rule);
});
$files = array_column(rbac_query($hubung, 'SELECT f.collection_id FROM cost_collect_files f JOIN cost_collections k ON k.id = f.collection_id WHERE ' . $scope . ' AND k.id > ?', 'i', 0), 'collection_id');
$chips = array_column(rbac_query($hubung, 'SELECT p.collection_id FROM cost_chip_purchases p JOIN cost_collections k ON k.id = p.collection_id WHERE ' . $scope . ' AND k.id > ?', 'i', 0), 'collection_id');
$proofs = array_column(rbac_query($hubung, 'SELECT f.collection_id FROM cost_collect_proofs f JOIN cost_collections k ON k.id = f.collection_id WHERE ' . $scope . ' AND k.id > ?', 'i', 0), 'collection_id');
$events = [];
foreach (rbac_query($hubung, 'SELECT e.* FROM cost_collection_events e JOIN cost_collections k ON k.id = e.collection_id WHERE ' . $scope . ' AND e.id > ? ORDER BY e.id', 'i', 0) as $event) {
    $events[(int) $event['collection_id']][] = $event;
}

cost_start('Kutipan', 'Bayaran yang anda tunggu daripada pelanggan.', $message, $type);
if (!collect_has_qr($hubung, $user) && !chip_account($hubung, $user)) {
    echo '<div class="alert alert-warning">Anda belum setup QR atau CHIP.' . (eaes_can('cost.settings') ? ' <a href="settings.php?tab=bayaran">Setup sekarang</a>' : ' Minta akses Settings untuk upload.') . '</div>';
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
    <div>
      <?php if (eaes_can('cost.customers')) { ?>
        <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#paste">Paste senarai</button>
        <a class="btn btn-default btn-sm" href="cost_customers.php">Pelanggan</a>
      <?php } ?>
      <a class="btn btn-default btn-sm" href="cost_collect.php?<?php echo eh(http_build_query(array_filter(['status' => $status, 'customer' => $filter, 'export' => 'csv']))); ?>">Export CSV</a>
    </div>
  </div>
  <?php if (eaes_can('cost.customers')) { ?>
    <div class="collapse<?php echo $preview ? ' in' : ''; ?>" id="paste">
      <form method="post" action="cost_collect.php" style="margin-bottom:14px">
        <?php echo $token; ?>
        <textarea class="form-control" name="list" rows="4" maxlength="5000" required placeholder="Aina 0123456789 RM50 Baju Raya&#10;Siti, 0171234567, RM80, Catering"><?php echo eh($pasted); ?></textarea>
        <div class="form-group" style="margin-top:8px"><label>Due date untuk semua (pilihan)</label><input class="form-control" type="text" name="due" value="<?php echo eh($post('due')); ?>" <?php echo COST_DATE_ATTR; ?>></div>
        <?php foreach ($preview as $entry) { ?>
          <div class="row-line"><div class="grow"><?php echo eh($entry['name']); ?><small><?php echo eh(trim($entry['phone'] . ' · ' . $entry['title'], ' ·')); ?></small></div><b><?php echo eh(cost_money($entry['amount'])); ?></b></div>
        <?php } ?>
        <?php if ($preview && $bad) { ?><p class="text-danger"><?php echo $bad; ?> baris tidak dapat dibaca dan akan dilangkau.</p><?php } ?>
        <p style="margin:10px 0 0">
          <button class="btn btn-default" name="action" value="preview">Semak</button>
          <?php if ($preview) { ?><button class="btn btn-primary" name="action" value="import">Tambah <?php echo count($preview); ?> kutipan</button><?php } ?>
        </p>
      </form>
    </div>
  <?php } ?>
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
      <?php if ($edit && $row['status'] === 'pending' && in_array($row['id'], $proofs)) { ?><div style="margin-top:4px"><span class="label label-info">Bukti bayaran diterima, sila sahkan</span></div><?php } ?>
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">
        <?php if ($edit && in_array($row['id'], $proofs)) { ?>
          <a class="btn btn-info btn-sm" target="_blank" href="cost_collect.php?proof=<?php echo (int) $row['id']; ?>">Lihat bukti</a>
          <?php if ($row['status'] === 'pending') { ?>
            <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="proof_reject" data-confirm="Tolak dan buang bukti ini?">Tolak bukti</button></form>
          <?php } ?>
        <?php } ?>
        <?php if ($edit && $row['status'] === 'pending') { ?>
          <?php if (collect_wa_number($row['phone']) !== '') { ?>
            <form method="post" target="_blank"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-success btn-sm" name="action" value="remind"><i class="fa fa-whatsapp"></i> Remind</button></form>
          <?php } ?>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-primary btn-sm" name="action" value="paid" data-confirm="Sahkan bayaran sudah diterima?">Terima</button></form>
          <button type="button" class="btn btn-default btn-sm js-edit" data-id="<?php echo (int) $row['id']; ?>" data-customer="<?php echo (int) $row['customer_id']; ?>" data-title="<?php echo eh($row['title']); ?>" data-amount="<?php echo eh($row['amount']); ?>" data-due="<?php echo eh(cost_date_input($row['due'])); ?>" data-ref="<?php echo eh($row['ref']); ?>">Ubah</button>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="cancel" data-confirm="Batalkan kutipan ini?">Batal</button></form>
          <?php if (in_array($row['id'], $chips)) { ?>
            <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="chip_check">Semak CHIP</button></form>
          <?php } ?>
        <?php } elseif ($edit) { ?>
          <form method="post"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-default btn-sm" name="action" value="reopen" data-confirm="Buka semula kutipan ini?">Buka semula</button></form>
        <?php } ?>
        <?php if ($edit && $row['email'] !== '' && in_array($row['status'], ['pending', 'paid'], true)) {
            $draft = collect_email_draft($row, (bool) rbac_query($hubung, 'SELECT 1 FROM cost_collect_files WHERE collection_id = ?', 'i', (int) $row['id'])); ?>
          <a class="btn btn-info btn-sm js-email" href="<?php echo eh(collect_mailto($draft)); ?>" data-gmail="<?php echo eh(collect_gmail_url($draft)); ?>" data-id="<?php echo (int) $row['id']; ?>"><i class="fa fa-envelope"></i> <?php echo $row['status'] === 'paid' ? 'Email resit' : 'Email'; ?></a>
        <?php } ?>
        <?php if ($edit && $row['status'] === 'paid' && collect_wa_number($row['phone']) !== '') { ?>
          <form method="post" target="_blank"><?php echo $token; ?><input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>"><button class="btn btn-success btn-sm" name="action" value="receipt"><i class="fa fa-whatsapp"></i> Hantar resit</button></form>
        <?php } ?>
        <?php if ($edit && in_array($row['id'], $files)) { ?><a class="btn btn-default btn-sm" target="_blank" href="pay.php?k=<?php echo eh($row['token']); ?>&amp;inv=1">Invois</a><?php } ?>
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

<?php if ($rules) { ?>
<div class="card">
  <h2>Berulang setiap bulan</h2>
  <?php foreach ($rules as $rule) { ?>
    <form method="post" action="cost_collect.php" class="row-line">
      <?php echo $token; ?><input type="hidden" name="rule" value="<?php echo (int) $rule['id']; ?>">
      <div class="grow"><?php echo eh($rule['customer']); ?><small><?php echo eh($rule['title'] . ($rule['due_day'] ? ' · due ' . $rule['due_day'] . 'hb' : '')); ?></small></div>
      <b><?php echo eh(cost_money($rule['amount'])); ?></b>
      <button class="btn btn-default btn-sm" name="action" value="rule_stop" data-confirm="Hentikan ulangan ini? Rekod sedia ada kekal.">Henti</button>
    </form>
  <?php } ?>
</div>
<?php } ?>

<div class="modal fade" id="collectModal" tabindex="-1" role="dialog"><div class="modal-dialog">
  <form method="post" action="cost_collect.php" class="modal-content" enctype="multipart/form-data">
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
      <div class="form-group"><label>Invois (pilihan, PDF atau gambar bawah 2MB)</label><input class="form-control" type="file" name="invoice" accept="application/pdf,image/jpeg,image/png,image/webp"></div>
      <div class="checkbox js-repeat"><label><input type="checkbox" name="repeat" value="1"> Ulang setiap bulan</label></div>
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
  form.elements.invoice.value = '';
  form.elements.repeat.checked = false;
  $('#collectModal .js-repeat').toggle(button.attr('data-id') === '');
  $('#collectModal').modal('show');
});
// Telefon: app email (mailto). Komputer: Gmail dalam tab baru.
$(document).on('click', '.js-email', function () {
  var link = $(this);
  $.post('cost_collect.php', { action: 'email_log', id: link.data('id'), _csrf: $('[name=_csrf]').val() });
  if (!/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) { link.attr({ href: link.data('gmail'), target: '_blank', rel: 'noopener' }); }
});
</script>
HTML
);
