<?php
// Cost & Budget: ringkasan bulan, tunggakan, bajet dan share WhatsApp
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
$owner = cost_begin($hubung);

$months = array_column(rbac_query($hubung, 'SELECT DISTINCT month FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND id > ? ORDER BY month DESC', 'i', 0), 'month');
$months = $months ?: [date('Y-m')];
$month = in_array($_GET['month'] ?? '', $months, true) ? $_GET['month'] : (in_array(date('Y-m'), $months, true) ? date('Y-m') : $months[0]);
$categories = cost_categories($hubung, $owner);
$category = in_array($_GET['category'] ?? '', $categories, true) ? $_GET['category'] : '';
$split = min(50, max(1, (int) ($_GET['split'] ?? 2)));
$show = ($_GET['account'] ?? '') === 'show';

$pick = function ($rows) use ($category) {
    return $category === '' ? $rows : array_values(array_filter($rows, function ($row) use ($category) {
        return $row['category'] === $category;
    }));
};
$all = rbac_query($hubung, 'SELECT * FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND month = ? ORDER BY category, id', 's', $month);
$rows = $pick($all);
// Tunggakan: bil bulan-bulan sebelumnya yang belum dibayar (tidak termasuk bulan dipilih, jadi tidak dikira dua kali)
$arrears = $pick(rbac_query($hubung, 'SELECT * FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND month < ? AND paid = 0 AND amount IS NOT NULL ORDER BY month, id', 's', $month));
$sum = function ($list) {
    return array_sum(array_column($list, 'amount'));
};
$paid = array_values(array_filter($rows, function ($row) {
    return (int) $row['paid'] === 1;
}));
$unpaid = array_values(array_filter($rows, function ($row) {
    return (int) $row['paid'] === 0;
}));
$outstanding = $sum($unpaid) + $sum($arrears);

// Nama site disertakan supaya bil senama di site berlainan tidak mengelirukan
$siteNames = site_names($hubung);
$named = function ($list) use ($siteNames) {
    return array_map(function ($row) use ($siteNames) {
        $site = $siteNames[(int) $row['site_id']] ?? '';
        $row['name'] .= $site === '' ? '' : " [$site]";
        return $row;
    }, $list);
};
[$rows, $arrears, $paid, $unpaid] = [$named($rows), $named($arrears), $named($paid), $named($unpaid)];

// Mesej WhatsApp: format sama dengan sheet lama
$line = function ($row, $prefix = '') use ($show) {
    return '• ' . $prefix . $row['name'] . ($show && $row['account'] !== '' ? ' (' . $row['account'] . ')' : '') . ': ' . cost_money($row['amount']);
};
$text = '*Bil ' . ($category === '' ? '' : "$category ") . cost_month_name($month) . "*\n\n❌ *Belum Bayar*\n";
$text .= $unpaid ? implode("\n", array_map($line, $unpaid)) : 'Tiada';
$text .= "\n\n✅ *Dah Bayar*\n" . ($paid ? implode("\n", array_map($line, $paid)) : 'Tiada');
if ($arrears) {
    $text .= "\n\n⚠️ *Tunggakan*\n" . implode("\n", array_map(function ($row) use ($line) {
        return $line($row, cost_month_name($row['month']) . ' - ');
    }, $arrears));
}
$text .= "\n\n*Total Outstanding: " . cost_money($outstanding) . '*';
if ($split > 1) {
    $text .= "\n\n👥 *Bahagi $split orang: " . cost_money($outstanding / $split) . ' seorang*';
}

// Bil belum bayar yang lewat atau due dalam 7 hari
$soon = rbac_query($hubung, 'SELECT * FROM cost_items WHERE ' . cost_scope($hubung, $owner) . ' AND paid = 0 AND due IS NOT NULL AND due <= ? ORDER BY due LIMIT 20', 's', date('Y-m-d', strtotime('+7 days')));
$budgets = [];
foreach (rbac_query($hubung, 'SELECT category, amount FROM cost_budget WHERE owner_id = ?', 'i', $owner) as $row) {
    $budgets[$row['category']] = (float) $row['amount'];
}

cost_start('Overview', 'Bil bulan ini, tunggakan dan bajet. Rekod anda dan rekod system site yang anda ada akses.');
echo '<form class="card filters" method="get">';
echo cost_select('month', array_combine($months, array_map('cost_month_name', $months)), $month, 'aria-label="Bulan" style="flex:1 1 130px;width:auto" onchange="this.form.submit()"');
echo cost_select('category', ['' => 'Semua kategori'] + array_combine($categories, $categories), $category, 'aria-label="Kategori" style="flex:1 1 130px;width:auto" onchange="this.form.submit()"');
echo '<label style="flex:1 1 100%;display:flex;gap:8px;align-items:center;margin:0">👥 Bahagi <input class="form-control" type="number" name="split" min="1" max="50" value="' . $split . '" style="width:80px" onchange="this.form.submit()"> orang</label>';
echo '<label style="flex:1 1 100%;margin:0;font-weight:500"><input type="checkbox" name="account" value="show"' . ($show ? ' checked' : '') . ' onchange="this.form.submit()"> Tunjuk no akaun dalam mesej</label></form>';

echo '<div class="tiles">';
foreach (['✅ Dah Bayar' => $sum($paid), '❌ Belum' => $sum($unpaid), '⚠️ Tunggakan' => $sum($arrears), '💰 Outstanding' => $outstanding] as $label => $value) {
    echo '<div class="card"><span>' . $label . '</span><br><b style="font-size:20px">' . cost_money($value) . '</b></div>';
}
echo '</div>';
if ($split > 1) {
    echo '<p class="hint">Seorang: <b>' . cost_money($outstanding / $split) . '</b></p>';
}
echo '<a class="btn btn-success btn-block" style="margin-bottom:16px;min-height:44px;line-height:30px" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text=' . eh(rawurlencode($text)) . '"><i class="fa fa-whatsapp"></i> Share ke WhatsApp</a>';

if ($soon) {
    echo '<div class="card"><h2>Due &amp; lewat</h2>';
    foreach ($named($soon) as $row) {
        $late = $row['due'] < date('Y-m-d');
        echo '<div class="row-line"><div class="grow">' . eh($row['name']) . '<small>' . eh(cost_month_name($row['month']) . ' · due ' . cost_date($row['due'])) . '</small></div><span class="label label-' . ($late ? 'danger' : 'warning') . '">' . ($late ? 'Lewat' : 'Hampir due') . '</span><b>' . cost_money($row['amount']) . '</b></div>';
    }
    echo '</div>';
}

echo '<div class="card"><h2>Bil ' . eh(cost_month_name($month)) . '</h2>';
foreach ($rows as $row) {
    echo '<div class="row-line"><div class="grow">' . eh($row['name']) . '<small>' . eh($row['category']) . ($row['due'] ? ' · due ' . eh(cost_date($row['due'])) : '') . '</small></div><b>' . cost_money($row['amount']) . '</b><span>' . ($row['paid'] ? '✅' : '❌') . '</span></div>';
}
echo $rows ? '' : '<p class="hint">Belum ada bil. Tambah di menu List.</p>';
echo '</div>';

echo '<div class="card"><h2>Bajet ' . eh(cost_month_name($month)) . '</h2>';
$shown = 0;
foreach ($budgets as $name => $budget) {
    if ($category !== '' && $category !== $name) {
        continue;
    }
    $used = $sum(array_filter($all, function ($row) use ($name) {
        return $row['category'] === $name;
    }));
    $percent = $budget > 0 ? min(100, round($used / $budget * 100)) : 100;
    $over = $used > $budget;
    echo '<div style="margin-top:10px"><div class="row-line" style="border:0;padding:0"><div class="grow">' . eh($name) . '</div><small>' . cost_money($used) . ' / ' . cost_money($budget) . '</small></div>';
    echo '<span class="bar" style="width:' . $percent . '%;' . ($over ? 'background:#dc3545' : '') . '"></span>' . ($over ? '<small class="text-danger">Terlebih ' . cost_money($used - $budget) . '</small>' : '') . '</div>';
    $shown++;
}
echo $shown ? '' : '<p class="hint">Belum ada bajet. Tetapkan di menu List.</p>';
echo '</div>';
shell_end();
