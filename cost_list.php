<?php
// Cost & Budget: senarai bil, tambah/edit, bil berulang, bajet dan import
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
$owner = cost_begin($hubung);

$post = function ($key) {
    return trim((string) (is_string($_POST[$key] ?? '') ? ($_POST[$key] ?? '') : ''));
};
$done = function ($message, $code = 'success') {
    $_SESSION['status'] = $message;
    $_SESSION['status_code'] = $code;
    header('Location: cost_list.php');
    exit;
};
$item = function ($id) use ($hubung, $owner) {
    $row = rbac_query($hubung, 'SELECT * FROM cost_items WHERE id = ?', 'i', (int) $id)[0] ?? null;
    return $row && ((int) $row['owner_id'] === $owner || cost_all_access($hubung, $owner)) ? $row : null;
};
// Perubahan pada rekod orang lain turut dicatat dalam log pemiliknya
$logFor = function ($rowOwner, $action, $detail) use ($hubung, $owner) {
    cost_log($hubung, $owner, $action, $detail);
    if ($rowOwner !== $owner) {
        cost_log($hubung, $rowOwner, $action, $detail . ' oleh ' . ($_SESSION['uname'] ?? 'System Engineer'));
    }
};
$sites = cost_sites($hubung, $owner);
$label = function ($row) {
    return $row['name'] . ' ' . cost_month_name($row['month']) . ' ' . cost_money($row['amount']);
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $post('action');
    if ($action === 'link') {
        $site = (int) $post('site');
        if ($site !== 0 && !isset($sites[$site])) {
            $done('Site tidak dibenarkan.', 'error');
        }
        // Jana semula = link lama terus mati
        rbac_query($hubung, 'REPLACE INTO cost_links (owner_id, site_id, token, created_at) VALUES (?, ?, ?, ?)', 'iisi', $owner, $site, bin2hex(random_bytes(24)), time());
        cost_log($hubung, $owner, 'Jana link external', $site ? $sites[$site] : 'Semua site');
        header('Location: cost_list.php?external=1');
        exit;
    }
    if ($action === 'save') {
        $old = $post('id') !== '' ? $item($post('id')) : null;
        if ($post('id') !== '' && !$old) {
            $done('Rekod tidak dijumpai.', 'error');
        }
        // Rekod kekal milik pemilik asal walaupun diubah oleh System Engineer
        $rowOwner = $old ? (int) $old['owner_id'] : $owner;
        $date = cost_parse_date($post('date'));
        $category = mb_substr($post('category'), 0, 40);
        $name = mb_substr($post('name'), 0, 80);
        $amount = cost_parse_amount($post('amount'));
        if (!$date || $category === '' || $name === '' || $amount === false) {
            $done('Isi tarikh bil, kategori, nama bil dan jumlah yang sah.', 'error');
        }
        $month = substr($date, 0, 7);
        $site = (int) $post('site');
        if ($site !== 0 && !isset($sites[$site]) && !($old && (int) $old['site_id'] === $site)) {
            $done('Site tidak dibenarkan.', 'error');
        }
        $account = mb_substr($post('account'), 0, 60);
        if ($account === '') {
            $last = rbac_query($hubung, "SELECT account FROM cost_items WHERE owner_id = ? AND name = ? AND site_id = ? AND account <> '' ORDER BY month DESC LIMIT 1", 'isi', $rowOwner, $name, $site);
            $account = $last[0]['account'] ?? '';
        }
        // Bil dan bulan yang sama: kemas kini baris sedia ada, bukan tambah berganda
        $same = rbac_query($hubung, 'SELECT * FROM cost_items WHERE owner_id = ? AND site_id = ? AND month = ? AND category = ? AND name = ?', 'iisss', $rowOwner, $site, $month, $category, $name)[0] ?? null;
        if ($old && $same && (int) $same['id'] !== (int) $old['id']) {
            $done('Sudah ada bil dengan nama yang sama untuk bulan itu.', 'error');
        }
        $target = $old ?: $same;
        $paid = $post('paid') === '1' ? 1 : 0;
        $paidOn = $paid ? ($target && $target['paid'] ? $target['paid_on'] : date('Y-m-d')) : null;
        $due = cost_parse_date($post('due'));
        if ($target) {
            rbac_query($hubung, 'UPDATE cost_items SET site_id = ' . $site . ', month = ?, category = ?, name = ?, account = ?, amount = ?, due = ?, paid = ?, paid_on = ? WHERE id = ? AND owner_id = ?', 'ssssssisii', $month, $category, $name, $account, $amount, $due, $paid, $paidOn, (int) $target['id'], $rowOwner);
        } else {
            rbac_query($hubung, 'INSERT INTO cost_items (owner_id, site_id, month, category, name, account, amount, due, paid, paid_on) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', 'iissssssis', $owner, $site, $month, $category, $name, $account, $amount, $due, $paid, $paidOn);
        }
        $logFor($rowOwner, $target ? 'Kemaskini bil' : 'Tambah bil', $label(['name' => $name, 'month' => $month, 'amount' => $amount]) . ($paid ? ' (Dah Bayar)' : ' (Belum)'));
        $done($target ? 'Bil dikemaskini.' : 'Bil ditambah.');
    }
    if (in_array($action, ['pay', 'unpay', 'delete'], true)) {
        $row = $item($post('id'));
        if (!$row) {
            $done('Rekod tidak dijumpai.', 'error');
        }
        $rowOwner = (int) $row['owner_id'];
        if ($action === 'delete') {
            rbac_query($hubung, 'DELETE FROM cost_receipts WHERE item_id = ? AND owner_id = ?', 'ii', (int) $row['id'], $rowOwner);
            rbac_query($hubung, 'DELETE FROM cost_items WHERE id = ? AND owner_id = ?', 'ii', (int) $row['id'], $rowOwner);
            $logFor($rowOwner, 'Padam bil', $label($row));
            $done('Bil dipadam.');
        }
        if ($action === 'unpay') {
            rbac_query($hubung, 'UPDATE cost_items SET paid = 0, paid_on = NULL WHERE id = ? AND owner_id = ?', 'ii', (int) $row['id'], $rowOwner);
            $logFor($rowOwner, 'Tanda belum bayar', $label($row));
            $done('Ditanda belum bayar.');
        }
        if ($row['amount'] === null) {
            $done('Isi jumlah bil dahulu sebelum tanda dah bayar.', 'error');
        }
        $paidOn = cost_parse_date($post('paid_on')) ?: date('Y-m-d');
        rbac_query($hubung, 'UPDATE cost_items SET paid = 1, paid_on = ? WHERE id = ? AND owner_id = ?', 'sii', $paidOn, (int) $row['id'], $rowOwner);
        // Resit (pilihan): disimpan dalam database, bukan dalam folder yang boleh dibuka sesiapa
        $note = '';
        $file = $_FILES['receipt'] ?? null;
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $info = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1048576 ? @getimagesize($file['tmp_name']) : false;
            if ($info && in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
                rbac_query($hubung, 'REPLACE INTO cost_receipts (item_id, owner_id, mime, data) VALUES (?, ?, ?, ?)', 'iiss', (int) $row['id'], $rowOwner, $info['mime'], file_get_contents($file['tmp_name']));
            } else {
                $note = ' Resit tidak disimpan: guna gambar JPG/PNG/WebP bawah 2MB.';
            }
        }
        $logFor($rowOwner, 'Dah bayar', $label($row));
        $done('Ditanda dah bayar.' . $note, $note === '' ? 'success' : 'warning');
    }
    if ($action === 'rule') {
        $category = mb_substr($post('category'), 0, 40);
        $name = mb_substr($post('name'), 0, 80);
        $amount = cost_parse_amount($post('amount'));
        $day = (int) $post('due_day');
        if ($category === '' || $name === '' || $amount === false || $day < 0 || $day > 31) {
            $done('Isi kategori dan nama bil; hari due antara 1 dan 31.', 'error');
        }
        $rule = ['category' => $category, 'name' => $name, 'account' => mb_substr($post('account'), 0, 60), 'amount' => $amount, 'due_day' => $day ?: null];
        rbac_query($hubung, 'INSERT INTO cost_recurring (owner_id, category, name, account, amount, due_day, made_month) VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE account = VALUES(account), amount = VALUES(amount), due_day = VALUES(due_day)', 'issssis', $owner, $category, $name, $rule['account'], $amount, $rule['due_day'], date('Y-m'));
        cost_insert_blank($hubung, $owner, date('Y-m'), $rule);
        cost_log($hubung, $owner, 'Simpan bil berulang', "$name ($category)");
        $done('Bil berulang disimpan. Ia akan muncul setiap bulan.');
    }
    if ($action === 'rule_delete') {
        $rule = rbac_query($hubung, 'SELECT * FROM cost_recurring WHERE id = ? AND owner_id = ?', 'ii', (int) $post('id'), $owner)[0] ?? null;
        if ($rule) {
            rbac_query($hubung, 'DELETE FROM cost_recurring WHERE id = ? AND owner_id = ?', 'ii', (int) $rule['id'], $owner);
            cost_log($hubung, $owner, 'Padam bil berulang', $rule['name']);
        }
        $done('Bil berulang dibuang. Rekod sedia ada kekal.');
    }
    if ($action === 'budget') {
        $category = mb_substr($post('category'), 0, 40);
        $amount = cost_parse_amount($post('amount'));
        if ($category === '' || $amount === false) {
            $done('Isi kategori dan jumlah yang sah.', 'error');
        }
        if ($amount === null) {
            rbac_query($hubung, 'DELETE FROM cost_budget WHERE owner_id = ? AND category = ?', 'is', $owner, $category);
        } else {
            rbac_query($hubung, 'REPLACE INTO cost_budget (owner_id, category, amount) VALUES (?, ?, ?)', 'iss', $owner, $category, $amount);
        }
        cost_log($hubung, $owner, 'Tetapkan bajet', "$category " . cost_money($amount));
        $done('Bajet disimpan.');
    }
    if ($action === 'import') {
        $added = $exists = $bad = 0;
        foreach (array_slice(preg_split('/\r\n|\r|\n/', (string) ($_POST['rows'] ?? '')), 0, 2000) as $text) {
            if (trim($text) === '' || stripos(trim($text), 'Bulan') === 0) {
                continue;
            }
            $row = cost_parse_row($text);
            if (!$row) {
                $bad++;
                continue;
            }
            // Rekod sedia ada tidak ditimpa, jadi selamat untuk paste dua kali
            if (rbac_query($hubung, 'SELECT 1 FROM cost_items WHERE owner_id = ? AND site_id = ? AND month = ? AND category = ? AND name = ?', 'iisss', $owner, (int) array_search($row['site'], $sites, true), $row['month'], $row['category'], $row['name'])) {
                $exists++;
                continue;
            }
            rbac_query($hubung, 'INSERT INTO cost_items (owner_id, site_id, month, category, name, account, amount, due, paid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', 'iissssssi', $owner, (int) array_search($row['site'], $sites, true), $row['month'], $row['category'], $row['name'], $row['account'], $row['amount'], $row['due'], $row['paid']);
            $added++;
        }
        $result = "Import: $added ditambah, $exists sudah wujud, $bad tidak difahami.";
        cost_log($hubung, $owner, 'Import', $result);
        $done($result, $bad ? 'warning' : 'success');
    }
    $done('Tindakan tidak dikenali.', 'error');
}

$categories = cost_categories($hubung, $owner);
$months = array_column(rbac_query($hubung, 'SELECT DISTINCT month FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND id > ? ORDER BY month DESC', 'i', 0), 'month');
$rules = rbac_query($hubung, 'SELECT * FROM cost_recurring WHERE owner_id = ? ORDER BY category, name', 'i', $owner);
$budgets = rbac_query($hubung, 'SELECT * FROM cost_budget WHERE owner_id = ? ORDER BY category', 'i', $owner);
$names = array_column(rbac_query($hubung, 'SELECT DISTINCT name FROM cost_items WHERE owner_id = ? ORDER BY name', 'i', $owner), 'name');
$month = in_array($_GET['month'] ?? '', $months, true) ? $_GET['month'] : '';
$status = in_array($_GET['status'] ?? '', ['paid', 'unpaid'], true) ? $_GET['status'] : '';

cost_start('List', 'Bil anda dan bil system site anda. Tekan nama bil anda untuk edit.');
$modal = function ($id, $title, $body, $footer, $extra = '') {
    echo '<div class="modal fade" id="' . $id . '" tabindex="-1" role="dialog"><div class="modal-dialog"><form method="post" action="cost_list.php" class="modal-content" ' . $extra . '>' . csrf_field()
        . '<div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">' . $title . '</h4></div><div class="modal-body">' . $body . '</div><div class="modal-footer">' . $footer . '</div></form></div></div>';
};
$group = function ($text, $input) {
    return '<div class="form-group"><label>' . $text . '</label>' . $input . '</div>';
};
$input = function ($name, $type = 'text', $extra = '') {
    return '<input class="form-control" type="' . $type . '" name="' . $name . '" ' . $extra . '>';
};
$close = '<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>';
?>
<div class="card">
  <div class="title-w-btn" style="flex-wrap:wrap">
    <button type="button" class="btn btn-primary" id="addBill"><i class="fa fa-plus"></i> Tambah bil</button>
    <div>
      <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#rules">Bil berulang</button>
      <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#budget">Bajet</button>
      <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#import">Import</button>
      <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#external"><i class="fa fa-link"></i> External Form</button>
    </div>
  </div>
  <form method="get" class="filters">
    <?php echo cost_select('month', ['' => 'Semua bulan'] + ($months ? array_combine($months, array_map('cost_month_name', $months)) : []), $month, 'aria-label="Bulan" style="width:auto;flex:1" onchange="this.form.submit()"');
    echo cost_select('status', ['' => 'Semua status', 'unpaid' => 'Belum', 'paid' => 'Dah Bayar'], $status, 'aria-label="Status" style="width:auto;flex:1" onchange="this.form.submit()"'); ?>
  </form>
  <div class="table-responsive">
    <table class="table table-bordered table-striped table-condensed table-hover cost-table" id="costTable" width="100%">
      <thead><tr><th>Bulan</th><th>Bil</th><th>Jumlah</th><th>Status</th></tr></thead><tbody></tbody>
    </table>
  </div>
</div>
<?php
// Select2 dengan "tags": pilih yang sedia ada atau taip yang baru
$pickList = function ($name, $options, $placeholder) {
    return cost_select($name, ['' => $placeholder] + ($options ? array_combine($options, $options) : []), '', 'data-tags="1" required');
};
$category = $pickList('category', $categories, 'Pilih atau taip kategori');
$name = $pickList('name', $names, 'Pilih atau taip nama bil');
$modal('billModal', 'Bil', '<button class="sr-only" name="action" value="save" tabindex="-1">Simpan</button><input type="hidden" name="id">'
    . $group('System site', cost_select('site', [0 => 'Tiada site'] + $sites, 0)) . $group('Tarikh bil (tentukan bulan)', $input('date', 'text', 'required ' . COST_DATE_ATTR)) . $group('Kategori', $category) . $group('Nama bil', $name)
    . $group('No akaun (kosong = guna yang lama)', $input('account', 'text', 'maxlength="60"')) . $group('Jumlah (RM)', $input('amount', 'number', 'step="0.01" min="0" inputmode="decimal"'))
    . $group('Due date', $input('due', 'text', COST_DATE_ATTR)) . $group('Status', cost_select('paid', ['0' => 'Belum', '1' => 'Dah Bayar'], '0'))
    . '<p id="receiptLink"></p>',
    '<button class="btn btn-danger pull-left" name="action" value="delete" formnovalidate data-confirm="Padam bil ini?">Padam</button>' . $close . '<button class="btn btn-primary" name="action" value="save">Simpan</button>');
$modal('payModal', 'Dah bayar', '<input type="hidden" name="id"><p id="payName"></p>' . $group('Tarikh bayar', $input('paid_on', 'text', 'required ' . COST_DATE_ATTR))
    . $group('Gambar resit (pilihan, bawah 2MB)', $input('receipt', 'file', 'accept="image/jpeg,image/png,image/webp"')),
    $close . '<button class="btn btn-success" name="action" value="pay">Sahkan</button>', 'enctype="multipart/form-data"');

$list = '';
foreach ($rules as $rule) {
    $list .= '<div class="row-line"><div class="grow">' . eh($rule['name']) . '<small>' . eh($rule['category'] . ($rule['due_day'] ? ' · due ' . $rule['due_day'] . 'hb' : '') . ($rule['amount'] !== null ? ' · ' . cost_money($rule['amount']) : '')) . '</small></div>'
        . '<button class="btn btn-default btn-sm" name="id" value="' . (int) $rule['id'] . '" formnovalidate onclick="this.form.elements.action.value=\'rule_delete\'">Buang</button></div>';
}
$modal('rules', 'Bil berulang', '<input type="hidden" name="action" value="rule"><button class="sr-only" tabindex="-1">Simpan</button>' . $list . '<p class="hint" style="margin-top:12px">Tambah, atau isi nama yang sama untuk kemas kini. Jumlah kosong = isi setiap bulan.</p>'
    . $group('Kategori', $category) . $group('Nama bil', $name) . $group('No akaun', $input('account', 'text', 'maxlength="60"'))
    . $group('Jumlah tetap (RM, pilihan)', $input('amount', 'number', 'step="0.01" min="0"')) . $group('Hari due setiap bulan (pilihan)', $input('due_day', 'number', 'min="1" max="31"')),
    $close . '<button class="btn btn-primary">Simpan</button>');

$list = '';
foreach ($budgets as $row) {
    $list .= '<div class="row-line"><div class="grow">' . eh($row['category']) . '</div><b>' . cost_money($row['amount']) . '</b></div>';
}
$modal('budget', 'Bajet bulanan', $list . '<p class="hint" style="margin-top:12px">Kosongkan jumlah untuk buang bajet.</p>' . $group('Kategori', $category) . $group('Had sebulan (RM)', $input('amount', 'number', 'step="0.01" min="0"')),
    $close . '<button class="btn btn-primary" name="action" value="budget">Simpan</button>');
$modal('import', 'Import dari Google Sheets', '<p class="hint">Buka tab Rekod, pilih baris data (Bulan hingga Status), Copy, kemudian Paste di bawah. Rekod yang sudah wujud tidak ditimpa.</p>'
    . '<textarea class="form-control" name="rows" rows="8" required placeholder="2026-12 Dis, Rumah, TM, no akaun, 95.00, , Dah Bayar"></textarea>',
    $close . '<button class="btn btn-primary" name="action" value="import">Import</button>');

// External Form: satu kad bagi setiap system site
$links = [];
foreach (rbac_query($hubung, 'SELECT site_id, token FROM cost_links WHERE owner_id = ?', 'i', $owner) as $row) {
    $links[(int) $row['site_id']] = $row['token'];
}
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$base = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/cost_form.php?k=';
$cards = '<p class="hint">Sesiapa yang ada link boleh hantar rekod tanpa login, dan terus masuk ke List anda. Mereka tidak nampak data anda. Kalau link tersebar, tekan Revoke.</p>';
foreach ([0 => 'Semua site'] + $sites as $id => $name) {
    $cards .= '<div class="link-card"><b>' . eh($name) . '</b>';
    if (isset($links[$id])) {
        $url = $base . $links[$id];
        $cards .= '<input class="form-control" readonly value="' . eh($url) . '" aria-label="Link ' . eh($name) . '" onclick="this.select()">'
            . '<button type="button" class="btn btn-primary btn-sm copy-link"><i class="fa fa-clone"></i> Salin</button> '
            . '<button type="button" class="btn btn-default btn-sm show-qr"><i class="fa fa-qrcode"></i> QR Code</button> '
            . '<a class="btn btn-success btn-sm share-link" data-name="' . eh($name) . '" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=' . eh(rawurlencode($url)) . '"><i class="fa fa-whatsapp"></i> Share</a> '
            . '<button class="btn btn-default btn-sm pull-right" name="site" value="' . (int) $id . '" data-confirm="Revoke link ini? Link dan QR lama terus tidak boleh digunakan.">Revoke</button><div class="qr-box"></div>';
    } else {
        $cards .= '<div><button class="btn btn-default btn-sm" name="site" value="' . (int) $id . '">Jana link</button></div>';
    }
    $cards .= '</div>';
}
$modal('external', 'External Form', '<input type="hidden" name="action" value="link"><button type="button" class="sr-only" tabindex="-1"></button>' . $cards, $close);

$query = http_build_query(['month' => $month, 'status' => $status]);
ob_start();
echo '<link rel="stylesheet" href="./adminlte/bower_components/bootstrap-datepicker/dist/css/bootstrap-datepicker.min.css">';
echo '<script src="./adminlte/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script><script src="js/cost-date.js?v=' . filemtime(__DIR__ . '/js/cost-date.js') . '"></script>';
echo '<script src="js/qrcode.js"></script>';
echo cost_table_script('#costTable', 'cost_list_datatable.php?' . $query, [[0, 'desc']]);
?>
<script>
$(function () {
  var today = <?php echo json_encode(date('d/m/Y')); ?>;
  function fill(modal, values) {
    var form = modal.find('form')[0];
    form.reset();
    Object.keys(values).forEach(function (key) {
      var field = form.elements[key];
      // Nilai baharu yang belum ada dalam senarai (cth. baru dihantar melalui external form)
      if (field.dataset && field.dataset.tags && !$(field).find('option').filter(function () { return this.value === values[key]; }).length) {
        $(field).append(new Option(values[key], values[key]));
      }
      field.value = values[key];
    });
    form.querySelectorAll('input[data-date]').forEach(function (input) { $(input).datepicker('update'); });
    modal.find('select').trigger('change.select2');
    modal.modal('show');
  }
  if (/[?&]external=1/.test(location.search)) $('#external').modal('show');
  $('#external').on('click', '.copy-link', function () {
    var input = $(this).siblings('input')[0], button = this;
    input.select();
    if (navigator.clipboard) navigator.clipboard.writeText(input.value); else document.execCommand('copy');
    button.textContent = 'Disalin ✓';
  });
  // QR dijana dalam browser: link rahsia tidak dihantar ke mana-mana
  // PNG dengan sempadan putih supaya boleh diimbas walaupun dalam chat gelap
  function qrImage(text) {
    var qr = qrcode(0, 'M');
    qr.addData(text);
    qr.make();
    var size = qr.getModuleCount(), cell = 8, pad = 32, canvas = document.createElement('canvas');
    canvas.width = canvas.height = size * cell + pad * 2;
    var draw = canvas.getContext('2d');
    draw.fillStyle = '#fff';
    draw.fillRect(0, 0, canvas.width, canvas.height);
    draw.fillStyle = '#000';
    for (var row = 0; row < size; row++) {
      for (var col = 0; col < size; col++) {
        if (qr.isDark(row, col)) draw.fillRect(pad + col * cell, pad + row * cell, cell, cell);
      }
    }
    return canvas.toDataURL('image/png');
  }
  // Share gambar QR bersama link. wa.me hanya boleh teks, jadi guna menu share telefon jika disokong
  $('#external').on('click', '.share-link', function (event) {
    var link = $(this).closest('.link-card').find('input')[0].value;
    var bytes = atob(qrImage(link).split(',')[1]), data = new Uint8Array(bytes.length);
    for (var i = 0; i < bytes.length; i++) data[i] = bytes.charCodeAt(i);
    var message = { files: [new File([data], 'qr-external-form.png', { type: 'image/png' })], text: 'Isi rekod bil (' + this.dataset.name + '):\n' + link };
    if (!navigator.canShare || !navigator.canShare(message)) return;
    event.preventDefault();
    navigator.share(message).catch(function () {});
  });
  $('#external').on('click', '.show-qr', function () {
    var card = $(this).closest('.link-card'), box = card.find('.qr-box');
    if (box.children().length) return box.empty();
    var image = qrImage(card.find('input')[0].value);
    $('<img alt="QR Code">').attr('src', image).appendTo(box);
    $('<a class="btn btn-default btn-sm" download="qr-external-form.png"><i class="fa fa-download"></i> Simpan QR</a>').attr('href', image).appendTo(box);
  });
  $('#addBill').on('click', function () {
    fill($('#billModal'), { id: '', date: today, site: '0' });
    $('#billModal button[value=delete]').hide();
    $('#receiptLink').empty();
  });
  $('#costTable').on('click', '.open-bill', function (event) {
    event.preventDefault();
    var bill = JSON.parse(this.dataset.bill), link = bill.receipt;
    delete bill.receipt;
    fill($('#billModal'), bill);
    $('#billModal button[value=delete]').show();
    $('#receiptLink').empty();
    if (link) $('<a target="_blank">Lihat resit</a>').attr('href', link).appendTo('#receiptLink');
  });
  $('#costTable').on('click', '.pay-bill', function () {
    fill($('#payModal'), { id: this.dataset.id, paid_on: today });
    $('#payName').text(this.dataset.name);
  });
});
</script>
<?php
shell_end(ob_get_clean());
