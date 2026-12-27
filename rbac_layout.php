<?php
// Page Akses Admin: menu navigasi yang sama, dengan tab Akaun Admin, Position, Site dan Log
require_once __DIR__ . '/shell.php';

function rbac_start($title, $message = '', $type = 'success')
{
    $tabs = rbac_tabs();
    shell_start($title, $tabs[0][0] ?? '');
    echo '<div class="page-head"><h1>Access Control</h1><p>Urus siapa boleh buat apa, dan pada site mana.</p></div><nav class="tabs">';
    foreach ($tabs as [$href, $label]) {
        $badge = '';
        if ($href === 'approvals.php') {
            global $hubung;
            require_once __DIR__ . '/register_lib.php';
            register_setup($hubung);
            $waiting = (int) rbac_query($hubung, 'SELECT COUNT(*) AS n FROM akaun_mohon WHERE ' . site_where('site_id'))[0]['n'];
            $badge = $waiting ? ' <span class="tab-count">' . $waiting . '</span>' : '';
        }
        echo '<a href="' . eh($href) . '"' . (str_replace('user_add', 'admins', rbac_script()) . '.php' === $href ? ' class="active"' : '') . '>' . eh($label) . $badge . '</a>';
    }
    echo '</nav>';
    if ($message !== '') {
        echo '<div class="alert alert-' . eh($type) . ' secret">' . eh($message);
        if (preg_match('/sementara[^:]*: (\S+)/', $message, $found)) {
            echo ' <button type="button" class="btn btn-default btn-sm" data-copy="' . eh($found[1]) . '">Salin kata laluan</button>';
        }
        echo '</div>';
    }
}

function rbac_end()
{
    shell_end();
}
