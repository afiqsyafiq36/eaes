<?php
// Permohonan daftar: admin luluskan atau tolak
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
require_once __DIR__ . '/register_lib.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_confirm_password($hubung);
}
register_setup($hubung);

$message = '';
$type = 'success';
$action = (string) ($_POST['action'] ?? '');
$where = site_where('site_id');

if ($action === 'approve' || $action === 'reject') {
    $request = rbac_query($hubung, "SELECT * FROM akaun_mohon WHERE id = ? AND $where", 'i', (int) ($_POST['id'] ?? 0))[0] ?? null;
    $error = $request && $action === 'approve' ? register_conflict($hubung, $request['username'], $request['email'], $request['fullname']) : null;
    if (!$request) {
        $message = 'Permohonan tidak dijumpai.';
        $type = 'danger';
    } elseif ($error) {
        $message = $error . ' Permohonan ini boleh ditolak.';
        $type = 'danger';
    } else {
        if ($action === 'approve' && !register_create($hubung, $request['level'], $request['username'], $request['password'], $request['fullname'], $request['nomatrik'], $request['sesi'], $request['email'], $request['site_id'])) {
            $message = 'Akaun gagal dicipta.';
            $type = 'danger';
        } else {
            rbac_query($hubung, 'DELETE FROM akaun_mohon WHERE id = ?', 'i', (int) $request['id']);
            $done = $action === 'approve' ? 'diluluskan' : 'ditolak';
            audit_write($hubung, "Permohonan $done", $request['username']);
            $message = "Permohonan {$request['fullname']} $done.";
        }
    }
}

$requests = rbac_query($hubung, "SELECT * FROM akaun_mohon WHERE $where ORDER BY requested_at");
$sites = site_names($hubung);
rbac_start('Permohonan', $message, $type);
echo '<div class="card"><h2>Permohonan daftar (' . count($requests) . ')</h2><p class="hint">Semak identiti pemohon sebelum luluskan.</p>';
foreach ($requests as $request) {
    $details = [$request['level'] === '1' ? 'Pelajar' : 'Pensyarah', $request['username'], $request['email'], $request['nomatrik'], $request['sesi'], $sites[(int) $request['site_id']] ?? '', date('j/n/Y g:i a', (int) $request['requested_at'])];
    echo '<div class="row-line"><div class="grow">' . eh($request['fullname']) . '<small>' . eh(implode(' · ', array_filter($details))) . '</small></div>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $request['id'] . '">';
    echo '<button class="btn btn-primary btn-sm" name="action" value="approve">Lulus</button> ';
    echo '<button class="btn btn-default btn-sm" name="action" value="reject" data-confirm="Tolak permohonan ini?">Tolak</button></form></div>';
}
echo $requests ? '' : '<p class="hint">Tiada permohonan.</p>';
echo '</div>';
rbac_end();
