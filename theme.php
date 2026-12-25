<?php // Tema EAES: dimuatkan selepas CSS AdminLTE pada setiap page dalaman. ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="css/admin-theme.css?v=<?php echo filemtime(__DIR__ . '/css/admin-theme.css'); ?>">
<script src="js/presence.js" defer></script>
<?php
// Admin: sorok menu dan butang tanpa akses (server tetap menyemak), tambah menu RBAC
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
    $menu = [];
    foreach (['admin.manage' => ['admins.php', 'Akaun Admin', 'fa-users'], 'role.manage' => ['positions.php', 'Position & Akses', 'fa-key'], 'log.view' => ['auditlog.php', 'Log', 'fa-list-alt']] as $permission => $item) {
        if (eaes_can($permission)) {
            $menu[] = $item;
        }
    }
    echo '<script>document.addEventListener("DOMContentLoaded",function(){var list=document.querySelector(".sidebar-menu");if(!list)return;' . json_encode($menu, JSON_HEX_TAG | JSON_HEX_AMP) . '.forEach(function(m){var li=document.createElement("li"),a=document.createElement("a"),i=document.createElement("i"),s=document.createElement("span");a.href=m[0];i.className="fa "+m[2];s.textContent=m[1];a.append(i," ",s);li.append(a);list.append(li)})})</script>';
}
