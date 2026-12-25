<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac_layout.php';
require_once __DIR__ . '/login_extras.php';
rbac_setup($hubung);

rbac_start('Log Tindakan');
if (eaes_can('system.view')) {
    // Status sahaja; nilai kunci dan kata laluan tidak dipaparkan
    $status = [
        'PHP ' . PHP_VERSION => true,
        'smtp_config.php (email)' => is_file(__DIR__ . '/smtp_config.php'),
        'Turnstile' => turnstile_on(),
        'Google sign-in' => google_on(),
        'cURL' => function_exists('curl_init'),
    ];
    echo '<p>';
    foreach ($status as $label => $ok) {
        echo '<span class="label label-' . ($ok ? 'success' : 'default') . '" style="display:inline-block;margin:0 6px 6px 0">' . eh($label) . ': ' . ($ok ? 'ada' : 'tiada') . '</span>';
    }
    echo '</p>';
}
echo '<div class="table-responsive"><table class="table table-condensed table-striped"><tr><th>Masa</th><th>Oleh</th><th>Tindakan</th><th>Sasaran</th><th>IP</th></tr>';
// Admin terhad hanya nampak tindakan admin dalam sitenya
$mine = site_allowed($hubung);
$only = $mine === null ? '' : ' WHERE actor IN (SELECT a.username FROM admin a JOIN admin_sites s ON s.admin_id = a.id WHERE s.site_id IN (' . implode(',', $mine) . '))';
foreach (rbac_query($hubung, "SELECT * FROM audit_log$only ORDER BY id DESC LIMIT 200") as $row) {
    echo '<tr><td style="white-space:nowrap">' . eh(date('d/m H:i', (int) $row['at'])) . '</td><td>' . eh($row['actor']) . '</td><td>' . eh($row['action']) . '</td><td>' . eh($row['target']) . '</td><td>' . eh($row['ip']) . '</td></tr>';
}
echo '</table></div>';
rbac_end();
