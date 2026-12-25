<?php
// Paparan yang dikongsi oleh Access Control dan Position
require_once __DIR__ . '/rbac_layout.php';

function all_positions($db)
{
    rbac_setup($db);
    $positions = [];
    foreach (rbac_query($db, 'SELECT * FROM positions ORDER BY id') as $row) {
        $positions[(int) $row['id']] = $row;
    }
    return $positions;
}

// Satu kad bagi setiap modul; semua akaun nampak semua modul
function module_cards($db, $granted, $locked)
{
    $grantable = rbac_grantable($db);
    echo '<div class="modules">';
    foreach (EAES_MODULES as [$title, $icon, $permissions]) {
        echo '<div class="card module"><h2><i class="fa ' . $icon . '"></i> ' . eh($title) . '</h2>';
        foreach ($permissions as $permission) {
            $mine = in_array($permission, $grantable, true);
            echo '<label class="switch"><span>' . eh(EAES_ALL_PERMISSIONS[$permission]) . '</span><input type="checkbox" name="perm[]" value="' . eh($permission) . '"' . ($mine ? ' data-mine="1"' : '') . (in_array($permission, $granted, true) ? ' checked' : '') . ($locked || !$mine ? ' disabled' : '') . '></label>';
        }
        echo '</div>';
    }
    echo '</div>';
}
