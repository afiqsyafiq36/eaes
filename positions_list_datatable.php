<?php
// Data jadual position (DataTables server-side)
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/rbac.php';
rbac_setup($hubung);

// Setiap akaun mesti ada position supaya kiraan tepat
foreach (rbac_query($hubung, 'SELECT id FROM akaun WHERE level IN (1,2,3)') as $account) {
    rbac_position($hubung, $account['id']);
}

$search = trim((string) ($_GET['search']['value'] ?? ''));
$start = max(0, (int) ($_GET['start'] ?? 0));
$length = min(100, max(15, (int) ($_GET['length'] ?? 15)));
$columns = [0 => 'p.id', 1 => 'p.name', 2 => 'perms', 3 => 'users', 4 => 'custom'];
$order = $columns[(int) ($_GET['order'][0]['column'] ?? 0)] ?? 'p.id';
$direction = ($_GET['order'][0]['dir'] ?? '') === 'desc' ? 'DESC' : 'ASC';
$like = '%' . addcslashes($search, '%_\\') . '%';

$total = (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM positions WHERE code <> 'engineer'")[0]['n'];
$filtered = (int) rbac_query($hubung, "SELECT COUNT(*) AS n FROM positions WHERE code <> 'engineer' AND name LIKE ?", 's', $like)[0]['n'];
$rows = rbac_query($hubung, "SELECT p.id, p.code, p.name,
        (SELECT COUNT(*) FROM position_permissions x WHERE x.position_id = p.id) AS perms,
        (SELECT COUNT(*) FROM admin_positions u JOIN akaun a ON a.id = u.admin_id WHERE u.position_id = p.id) AS users,
        (SELECT COUNT(*) FROM admin_positions u JOIN akaun a ON a.id = u.admin_id JOIN admin_access c ON c.admin_id = u.admin_id WHERE u.position_id = p.id) AS custom
    FROM positions p WHERE p.code <> 'engineer' AND p.name LIKE ? ORDER BY $order $direction, p.id LIMIT $start, $length", 's', $like);

$data = [];
foreach ($rows as $i => $row) {
    $link = '<a href="#" class="open-position" data-id="' . (int) $row['id'] . '" data-name="' . eh($row['name'])
        . '" data-perms="' . eh(implode(',', rbac_position_permissions($hubung, $row)))
        . '" data-users="' . (int) $row['users'] . '" data-custom="' . (int) $row['custom']
        . '" data-custom_position="' . (strpos($row['code'], 'custom_') === 0 ? 1 : 0) . '">' . eh($row['name']) . '</a>';
    $data[] = [$start + $i + 1, $link, (int) $row['perms'] . '/' . count(EAES_ALL_PERMISSIONS), (int) $row['users'], (int) $row['custom']];
}

header('Content-Type: application/json');
echo json_encode(['draw' => (int) ($_GET['draw'] ?? 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data]);
