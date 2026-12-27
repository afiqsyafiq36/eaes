<?php
// Cost & Budget: laporan tahunan ikut kategori
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
$owner = cost_begin($hubung);

$years = array_column(rbac_query($hubung, 'SELECT DISTINCT LEFT(month, 4) AS y FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND id > ? ORDER BY y DESC', 'i', 0), 'y');
$years = $years ?: [date('Y')];
$year = in_array($_GET['year'] ?? '', $years, true) ? $_GET['year'] : $years[0];
$rows = rbac_query($hubung, 'SELECT * FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND LEFT(month, 4) = ? ORDER BY month, category, id', 's', $year);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cost-' . $year . '.csv"');
    $out = fopen('php://output', 'w');
    // Elak teks dibaca sebagai formula oleh Excel/Sheets
    $safe = function ($value) {
        return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" . $value : (string) $value;
    };
    fputcsv($out, ['Bulan', 'Kategori', 'Bil', 'No Akaun', 'Jumlah', 'Due Date', 'Status', 'System Site'], ',', '"', '');
    $siteNames = site_names($hubung);
    foreach ($rows as $row) {
        fputcsv($out, array_map($safe, [$row['month'], $row['category'], $row['name'], $row['account'], $row['amount'], $row['due'], $row['paid'] ? 'Dah Bayar' : 'Belum', $siteNames[(int) $row['site_id']] ?? '']), ',', '"', '');
    }
    exit;
}

$table = [];
$paid = 0;
foreach ($rows as $row) {
    $m = (int) substr($row['month'], 5);
    $table[$row['category']][$m] = ($table[$row['category']][$m] ?? 0) + (float) $row['amount'];
    $paid += $row['paid'] ? (float) $row['amount'] : 0;
}
ksort($table);
$total = array_sum(array_map('array_sum', $table));
$active = count(array_unique(array_column(array_filter($rows, function ($row) {
    return $row['amount'] !== null;
}), 'month')));

cost_start('Report', 'Jumlah bil ikut bulan dan kategori.');
echo '<form class="filters no-print" method="get">' . cost_select('year', array_combine($years, $years), $year, 'aria-label="Tahun" style="width:auto" onchange="this.form.submit()"');
echo '<a class="btn btn-default" href="cost_report.php?year=' . eh($year) . '&amp;export=csv"><i class="fa fa-download"></i> CSV</a><button type="button" class="btn btn-default" onclick="window.print()"><i class="fa fa-print"></i> Cetak</button></form>';
echo '<div class="tiles">';
foreach (['Jumlah ' . $year => $total, 'Dah dibayar' => $paid, 'Belum dibayar' => $total - $paid, 'Purata sebulan' => $active ? $total / $active : 0] as $label => $value) {
    echo '<div class="card"><span>' . eh($label) . '</span><br><b style="font-size:20px">' . cost_money($value) . '</b></div>';
}
echo '</div>';
// Graf berasingan setiap kategori supaya jumlah besar tidak menenggelamkan yang kecil
foreach ($table as $category => $values) {
    $top = max($values) ?: 1;
    echo '<div class="card"><h2>' . eh($category) . ' · ' . cost_money(array_sum($values)) . '</h2>';
    foreach (COST_MONTHS as $m => $name) {
        if (!isset($values[$m])) {
            continue;
        }
        echo '<div class="meter"><span>' . $name . '</span><div><i style="width:' . round($values[$m] / $top * 100) . '%;background:#2446c7"></i></div><b style="min-width:96px;text-align:right;font-size:12px">' . cost_money($values[$m]) . '</b></div>';
    }
    echo '</div>';
}
echo $table ? '' : '<div class="card"><p class="hint">Tiada data.</p></div>';
shell_end();
