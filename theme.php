<?php // Tema EAES: dimuatkan selepas CSS AdminLTE pada setiap page dalaman. ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="css/admin-theme.css?v=<?php echo filemtime(__DIR__ . '/css/admin-theme.css'); ?>">
<script src="js/presence.js" defer></script>
<script src="js/ui.js?v=<?php echo filemtime(__DIR__ . '/js/ui.js'); ?>" defer></script>
<?php
// Admin: sorok menu dan butang tanpa akses (server tetap menyemak), tambah menu RBAC
// Dalam fungsi supaya pemboleh ubah di sini tidak menimpa pemboleh ubah page
(function () {
global $hubung;
$role = $_SESSION['role'] ?? '';
if (isset(EAES_USER_MODULES[$role]) && isset($hubung)) {
    $mine = rbac_user_permissions($hubung, $_SESSION['id'], $role);
    $hide = [];
    foreach (EAES_USER_PAGES as $page => $permission) {
        if (!in_array($permission, $mine, true)) {
            $hide[] = '.sidebar-menu a[href="' . $page . '.php"],.small-box a[href="' . $page . '.php"]';
        }
    }
    if ($hide) {
        echo '<style>' . implode(',', $hide) . '{display:none!important}</style>';
    }
}
if (($_SESSION['role'] ?? '') === 'admin' && isset($hubung)) {
    $links = [
        'user.view' => ['detailuser.php'], 'user.manage' => ['addPensyarah.php', 'addPelajar.php'],
        'survey.view' => ['ent.php', 'ext.php', 'entext.php', 'total.php'], 'course.view' => ['detailcourse.php'],
        'course.manage' => ['addCourse.php'], 'office.view' => ['overview.php', 'office.php'],
    ];
    $hide = [];
    foreach ($links as $permission => $pages) {
        if (!eaes_can($permission)) {
            foreach ($pages as $page) {
                $hide[] = '.sidebar-menu a[href="' . $page . '"]';
            }
        }
    }
    $page = rbac_script();
    $delete = ['detailuser' => 'user.delete', 'detailcourse' => 'course.manage', 'total' => 'survey.delete', 'total2' => 'survey.delete'];
    if (isset($delete[$page]) && !eaes_can($delete[$page])) {
        $hide[] = '#deleteBtn';
    }
    if ($page === 'detailuser' && !eaes_can('user.reset')) {
        $hide[] = '#resetBtn';
    }
    if ($hide) {
        echo '<style>' . implode(',', $hide) . '{display:none!important}</style>';
    }
    // Satu menu sahaja; page lain dicapai melalui tab di dalamnya
    $tabs = rbac_tabs();
    $menu = $tabs ? [[$tabs[0][0], 'Access Control', 'fa-key']] : [];
    // Dropdown tukar site jika ada lebih daripada satu
    $sites = site_names($hubung);
    $mine = site_allowed($hubung);
    $sites = $mine === null ? $sites : array_intersect_key($sites, array_flip($mine));
    if (count($sites) > 1) {
        $options = '<option value="0">Semua site saya</option>';
        foreach ($sites as $id => $name) {
            $options .= '<option value="' . $id . '"' . ($id === (int) ($_SESSION['site_filter'] ?? 0) ? ' selected' : '') . '>' . eh($name) . '</option>';
        }
        $form = '<form method="post" action="site_switch.php" class="site-switch">' . csrf_field() . '<select name="site" class="form-control input-sm" aria-label="Pilih site" onchange="this.form.submit()">' . $options . '</select></form>';
        echo '<script>document.addEventListener("DOMContentLoaded",function(){(document.querySelector(".main-sidebar .sidebar")||document.body).insertAdjacentHTML("beforeend",' . json_encode($form, JSON_HEX_TAG | JSON_HEX_AMP) . ')})</script>';
    }
    echo '<script>document.addEventListener("DOMContentLoaded",function(){var list=document.querySelector(".sidebar-menu");if(!list)return;' . json_encode($menu, JSON_HEX_TAG | JSON_HEX_AMP) . '.forEach(function(m){var li=document.createElement("li"),a=document.createElement("a"),i=document.createElement("i"),s=document.createElement("span");a.href=m[0];i.className="fa "+m[2];s.textContent=m[1];a.append(i," ",s);li.append(a);list.append(li)})})</script>';
}
})();
