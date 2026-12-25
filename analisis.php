<?php
// Satu page analisis survey untuk admin dan pensyarah; data ditapis ikut akses site
require_once __DIR__ . '/auth.php';
eaes_require('admin', 'pensyarah');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/shell.php';
site_setup($hubung);

$allowed = $_SESSION['role'] === 'admin'
    ? eaes_can('survey.view')
    : in_array('lecturer.analysis', rbac_user_permissions($hubung, $_SESSION['id'], 'pensyarah'), true);
if (!$allowed) {
    http_response_code(403);
    exit('<meta name="viewport" content="width=device-width,initial-scale=1"><p style="font:16px sans-serif;padding:24px">Akaun anda tidak diberi akses ke analisis survey. <a href="dashboard.php">Kembali ke Dashboard</a></p>');
}

$types = ['entrance' => 'Entrance', 'exit' => 'Exit', 'banding' => 'Banding'];
$type = isset($types[$_GET['jenis'] ?? '']) ? $_GET['jenis'] : 'entrance';
$courses = rbac_query($hubung, 'SELECT * FROM kursus WHERE ' . course_where() . ' ORDER BY kodkursus');
$course = $courses[0] ?? null;
foreach ($courses as $row) {
    if ((int) $row['idkursus'] === (int) ($_GET['kursus'] ?? 0)) {
        $course = $row;
    }
}

// Purata setiap item (2 titik perpuluhan) dan bilangan responden
$score = function ($table, $prefix) use ($hubung, $course) {
    $columns = [];
    foreach ([1, 2, 3] as $c) {
        foreach ([1, 2, 3] as $s) {
            $columns[] = "AVG({$prefix}_C{$c}S{$s}) AS C{$c}S{$s}";
        }
    }
    $row = rbac_query($hubung, 'SELECT COUNT(*) AS n, ' . implode(', ', $columns) . " FROM $table WHERE kodkursus = ? AND " . site_where('site_id'), 's', $course['kodkursus'])[0];
    foreach ($row as $key => $value) {
        $row[$key] = $key === 'n' ? (int) $value : round((float) $value, 2);
    }
    // Purata CLO = purata tiga item yang telah dibundarkan
    foreach ([1, 2, 3] as $c) {
        $row["CLO$c"] = round(($row["C{$c}S1"] + $row["C{$c}S2"] + $row["C{$c}S3"]) / 3, 2);
    }
    return $row;
};

$sets = [];
if ($course) {
    if ($type !== 'exit') {
        $sets['Entrance'] = $score('entrance', 'ent');
    }
    if ($type !== 'entrance') {
        $sets['Exit'] = $score('ext', 'ext');
    }
}

shell_start('Analisis', 'analisis.php?jenis=' . $type);
echo '<div class="page-head"><h1>Analisis Survey</h1><p>Purata maklum balas mengikut Course Learning Outcome (CLO).</p></div>';
echo '<nav class="tabs no-print">';
foreach ($types as $key => $label) {
    echo '<a class="' . ($key === $type ? 'active' : '') . '" href="analisis.php?jenis=' . $key . '&amp;kursus=' . (int) ($course['idkursus'] ?? 0) . '">' . eh($label) . '</a>';
}
echo '</nav>';
if (!$course) {
    echo '<div class="card">Belum ada kursus.</div>';
    shell_end();
    exit;
}
echo '<div class="filters no-print">';
foreach ($courses as $row) {
    echo '<a class="chip' . ($row['idkursus'] == $course['idkursus'] ? ' active' : '') . '" href="analisis.php?jenis=' . $type . '&amp;kursus=' . (int) $row['idkursus'] . '">' . eh($row['kodkursus']) . '</a>';
}
echo '</div>';

echo '<div class="card"><h2>' . eh($course['kodkursus'] . ' ' . $course['namakursus']) . '</h2><p class="hint">' . eh($types[$type]) . ' · ';
$counts = [];
foreach ($sets as $label => $set) {
    $counts[] = $label . ': ' . $set['n'] . ' responden';
}
echo eh(implode(' · ', $counts)) . '</p>';
$max = 5;
foreach ($sets as $set) {
    $max = max($max, $set['CLO1'], $set['CLO2'], $set['CLO3']);
}
foreach ([1, 2, 3] as $c) {
    echo '<div class="clo"><strong>CLO ' . $c . '</strong><small>' . eh($course["CLO$c"]) . '</small>';
    foreach ($sets as $label => $set) {
        echo '<div class="meter ' . strtolower($label) . '"><span>' . $label . '</span><div><i style="width:' . round($set["CLO$c"] / $max * 100) . '%"></i></div><b>' . number_format($set["CLO$c"], 2) . '</b></div>';
    }
    echo '</div>';
}
echo '</div>';

echo '<div class="card"><h2>Purata setiap item</h2><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>CLO</th><th>Item</th>';
foreach (array_keys($sets) as $label) {
    echo '<th>' . $label . '</th>';
}
echo '</tr></thead><tbody>';
foreach ([1, 2, 3] as $c) {
    foreach ([1, 2, 3] as $s) {
        echo '<tr><td>' . ($s === 1 ? 'CLO' . $c : '') . '</td><td>' . eh($course["C{$c}S{$s}"]) . '</td>';
        foreach ($sets as $set) {
            echo '<td>' . number_format($set["C{$c}S{$s}"], 2) . '</td>';
        }
        echo '</tr>';
    }
}
echo '</tbody></table></div></div>';
echo '<button type="button" class="btn btn-primary btn-block-xs no-print" onclick="window.print()"><i class="fa fa-print"></i> Cetak</button>';
shell_end();
