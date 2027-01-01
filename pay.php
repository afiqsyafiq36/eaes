<?php
// Halaman bayaran awam: hanya dengan link rahsia kutipan. ?mine=1 = pratonton QR sendiri.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/auth_layout.php';
require_once __DIR__ . '/chip_lib.php';
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, no-store');
cost_setup($hubung);
collect_setup($hubung);
chip_setup($hubung);

$send = function ($owner) use ($hubung) {
    $qr = rbac_query($hubung, 'SELECT mime, data FROM cost_payment_qr WHERE owner_id = ?', 'i', (int) $owner)[0] ?? null;
    if (!$qr) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $qr['mime']);
    header('X-Content-Type-Options: nosniff');
    if (isset($_GET['dl'])) {
        header('Content-Disposition: attachment; filename="qr-bayaran.' . substr($qr['mime'], 6) . '"');
    }
    echo $qr['data'];
    exit;
};
if (isset($_GET['mine']) && !empty($_SESSION['role'])) {
    $send($_SESSION['id']);
}

$token = is_string($_GET['k'] ?? null) ? $_GET['k'] : '';
$row = preg_match('/^[a-f0-9]{48}$/', $token)
    ? (rbac_query($hubung, 'SELECT k.*, c.name AS customer, a.username, a.fullname FROM cost_collections k JOIN cost_customers c ON c.id = k.customer_id JOIN akaun a ON a.id = k.owner_id WHERE k.token = ?', 's', $token)[0] ?? null)
    : null;
// Pemilik yang hilang akses: link turut mati
if ($row && !in_array('cost.collect', rbac_admin_permissions($hubung, (int) $row['owner_id']), true)) {
    $row = null;
}
if (!$row) {
    http_response_code(404);
    auth_start('Bayaran', 'Link tidak sah', 'Link ini tidak lengkap atau sudah tidak aktif.', 'Cost & Budget');
    auth_end();
    exit;
}
// Selepas balik dari CHIP, sahkan status terus dengan CHIP (parameter URL tidak dipercayai)
if ($row['status'] === 'pending' && isset($_GET['chip']) && chip_sync($hubung, $row['id'])) {
    $row['status'] = 'paid';
    $row['paid_on'] = date('Y-m-d');
}
$pending = $row['status'] === 'pending';
$account = $pending ? chip_account($hubung, $row['owner_id']) : null;
$hasQr = $pending && collect_has_qr($hubung, $row['owner_id']);
// Cara bayaran dipilih pembayar; jika hanya satu disediakan, terus guna yang itu
$method = isset($_GET['chip']) ? 'chip' : (string) (is_string($_GET['m'] ?? null) ? $_GET['m'] : '');
if (!$account || !$hasQr) {
    $method = $account ? 'chip' : ($hasQr ? 'qr' : '');
} elseif ($method !== 'chip' && $method !== 'qr') {
    $method = '';
}
$error = '';
if ($pending && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'proof' && $hasQr) {
        $method = 'qr';
        $file = $_FILES['proof'] ?? null;
        $mime = $file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024 ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        $today = rbac_query($hubung, "SELECT COUNT(*) AS n FROM cost_collection_events WHERE collection_id = ? AND action = 'Bukti bayaran dihantar' AND at > ?", 'ii', (int) $row['id'], time() - 86400)[0]['n'];
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            $error = 'Pilih gambar atau PDF bawah 2MB.';
        } elseif ($today >= 5) {
            $error = 'Had muat naik hari ini sudah dicapai. Hubungi penerima.';
        } else {
            rbac_query($hubung, 'REPLACE INTO cost_collect_proofs (collection_id, mime, data, at) VALUES (?, ?, ?, ?)', 'issi', (int) $row['id'], $mime, file_get_contents($file['tmp_name']), time());
            collect_event($hubung, $row['id'], 'Bukti bayaran dihantar');
            header('Location: pay.php?k=' . $token . '&m=qr');
            exit;
        }
    } elseif ($account) {
        $method = 'chip';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $error = 'Isi email yang sah.';
        } elseif ($url = chip_checkout($hubung, $account, $row, $email)) {
            header('Location: ' . $url);
            exit;
        } else {
            $error = 'Bayaran online tidak dapat dibuka sekarang. Cuba lagi atau guna cara lain.';
        }
    }
}
if (isset($_GET['qr'])) {
    if (!$pending) {
        http_response_code(404);
        exit;
    }
    $send($row['owner_id']);
}

if (isset($_GET['inv'])) {
    $file = $row['status'] !== 'cancelled' ? (rbac_query($hubung, 'SELECT mime, data FROM cost_collect_files WHERE collection_id = ?', 'i', (int) $row['id'])[0] ?? null) : null;
    if (!$file) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $file['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="invois-' . (int) $row['id'] . '.' . ($file['mime'] === 'application/pdf' ? 'pdf' : substr($file['mime'], 6)) . '"');
    echo $file['data'];
    exit;
}

$payee = trim((string) $row['fullname']) ?: $row['username'];
$paid = $row['status'] === 'paid';
auth_start($paid ? 'Resit' : 'Bayaran', cost_money($row['amount']), $row['title'] . ($row['due'] ? ' · due ' . cost_date($row['due']) : ''), ($paid ? 'Resit RS-' . str_pad($row['id'], 6, '0', STR_PAD_LEFT) . ' · ' : 'Bayaran kepada ') . $payee);
echo '<p>Untuk: <b>' . eh($row['customer']) . '</b>' . ($row['ref'] !== '' ? '<br>Rujukan: ' . eh($row['ref']) : '') . '</p>';
if ($row['status'] !== 'cancelled' && rbac_query($hubung, 'SELECT 1 FROM cost_collect_files WHERE collection_id = ?', 'i', (int) $row['id'])) {
    echo '<p><a href="pay.php?k=' . eh($token) . '&amp;inv=1" target="_blank">Lihat invois</a></p>';
}
if ($paid) {
    echo '<div class="flash success">Bayaran ini sudah diterima pada ' . eh(cost_date($row['paid_on'])) . '. Terima kasih.</div><button type="button" class="btn" onclick="window.print()">Cetak / simpan PDF</button>';
} elseif (!$pending) {
    echo '<div class="flash success">' . 'Kutipan ini sudah dibatalkan. Jangan buat bayaran.' . '</div>';
} else {
    $self = 'pay.php?k=' . eh($token);
    if ($account && $hasQr) {
        echo '<span class="choice-label">Pilih cara bayaran</span><div class="choices">';
        foreach (['chip' => 'Online (CHIP)', 'qr' => 'QR'] as $value => $label) {
            echo '<a class="choice' . ($method === $value ? ' active' : '') . '" href="' . $self . '&amp;m=' . $value . '">' . $label . '</a>';
        }
        echo '</div>';
    }
    if ($error !== '') {
        echo '<div class="flash error" role="alert">' . eh($error) . '</div>';
    }
    if ($method === 'chip') {
        if (isset($_GET['chip'])) {
            echo '<div class="flash">Bayaran belum disahkan. Jika anda sudah bayar, tunggu sebentar dan muat semula halaman ini.</div>';
        }
        echo '<form method="post" action="' . $self . '&amp;m=chip">' . csrf_field()
            . '<label for="email">Email (untuk resit CHIP)</label><input id="email" type="email" name="email" maxlength="120" required autocomplete="email">'
            . '<button class="btn">Bayar online</button></form>';
    } elseif ($method === 'qr') {
        echo '<p><img src="' . $self . '&amp;qr=1" alt="QR bayaran" style="width:100%;max-width:300px;display:block;margin:0 auto;border-radius:12px"></p>';
        echo '<a class="btn ghost" href="' . $self . '&amp;qr=1&amp;dl=1" download>Muat turun QR</a>';
        echo '<p>Scan QR, atau muat turun dan buka dalam app bank. Masukkan jumlah <b>' . eh(cost_money($row['amount'])) . '</b>, kemudian hantar bukti bayaran di bawah.</p>';
        $proof = rbac_query($hubung, 'SELECT at FROM cost_collect_proofs WHERE collection_id = ?', 'i', (int) $row['id'])[0] ?? null;
        if ($proof) {
            echo '<div class="flash success">Bukti dihantar pada ' . date('j/n/Y g:i a', (int) $proof['at']) . '. Menunggu pengesahan penerima.</div>';
        }
        echo '<form method="post" enctype="multipart/form-data" action="' . $self . '&amp;m=qr">' . csrf_field() . '<input type="hidden" name="action" value="proof">'
            . '<label for="proof">' . ($proof ? 'Ganti bukti' : 'Bukti bayaran') . ' (gambar atau PDF, bawah 2MB)</label><input id="proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required style="padding-top:12px">'
            . '<button class="btn">Hantar bukti</button></form>';
    } elseif (!$account && !$hasQr) {
        echo '<div class="flash error">Penerima belum sediakan cara bayaran. Sila hubungi beliau.</div>';
    }
}
auth_end();
