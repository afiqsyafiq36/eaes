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
echo '<div class="card"><h2>Log tindakan</h2><p class="hint">200 tindakan terkini.</p><input class="form-control" type="search" data-filter=".log-row" placeholder="Cari nama atau tindakan..." aria-label="Cari log">';
// Admin terhad hanya nampak tindakan admin dalam sitenya
$mine = site_allowed($hubung);
$only = $mine === null ? '' : ' WHERE actor IN (SELECT a.username FROM (SELECT * FROM akaun WHERE level = 3) a JOIN admin_sites s ON s.admin_id = a.id WHERE s.site_id IN (' . implode(',', $mine) . '))';
$rows = rbac_query($hubung, "SELECT * FROM audit_log$only ORDER BY id DESC LIMIT 200");
foreach ($rows as $row) {
    echo '<div class="row-line log-row"><div class="grow"><strong>' . eh($row['actor']) . '</strong> · ' . eh($row['action']) . '<small>' . eh(trim(date('d/m g:i a', (int) $row['at']) . ' · ' . $row['target'] . ' · ' . $row['ip'], ' ·')) . '</small></div></div>';
}
echo $rows ? '</div>' : '<p class="hint">Tiada rekod.</p></div>';
rbac_end();
