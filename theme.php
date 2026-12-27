<?php // Tema EAES: dimuatkan selepas CSS AdminLTE pada setiap page dalaman. ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="css/admin-theme.css?v=<?php echo filemtime(__DIR__ . '/css/admin-theme.css'); ?>">
<link rel="stylesheet" href="css/swal.css?v=<?php echo filemtime(__DIR__ . '/css/swal.css'); ?>">
<script src="js/presence.js" defer></script>
<script src="js/ui.js?v=<?php echo filemtime(__DIR__ . '/js/ui.js'); ?>" defer></script>
<?php
// Sorok menu dan butang tanpa akses (server tetap menyemak)
// Dalam fungsi supaya pemboleh ubah di sini tidak menimpa pemboleh ubah page
(function () {
global $hubung;
if (!empty($_SESSION['role']) && isset($hubung)) {
    $links = [
        'user.view' => ['detailuser.php'], 'user.manage' => ['addPensyarah.php', 'addPelajar.php'],
        'survey.view' => ['total.php'], 'course.view' => ['detailcourse.php'],
        'course.manage' => ['addCourse.php'], 'office.view' => ['overview.php', 'office.php'],
        'form.entrance' => ['borangent.php'], 'form.exit' => ['borangexit.php'], 'record.own' => ['rekodent.php', 'rekodext.php'],
        'lecturer.students' => ['rekodpelajarpensyarah.php'],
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
    // Loceng notifikasi di sebelah kiri gambar profil, dan bilangan permohonan pada menu Access Control
    require_once __DIR__ . '/notif_lib.php';
    $flags = JSON_HEX_TAG | JSON_HEX_AMP;
    $tabs = rbac_tabs();
    echo '<script>document.addEventListener("DOMContentLoaded",function(){'
        . 'var menu=document.querySelector(".main-header .navbar-custom-menu > ul");'
        . 'if(!menu)return;'
        . 'menu.insertAdjacentHTML("afterbegin",' . json_encode(notif_bell($hubung), $flags) . ');'
        . 'var waiting=' . (int) notif_waiting($hubung) . ',link=document.querySelector(' . json_encode('.sidebar-menu a[href="' . ($tabs[0][0] ?? '') . '"]', $flags) . ');'
        . 'if(waiting&&link)link.insertAdjacentHTML("beforeend",\'<small class="menu-count">\'+waiting+"</small>");'
        . 'var csrf=' . json_encode(csrf_token()) . ',bell=menu.querySelector(".notif");'
        . 'function send(data){fetch("notif_read.php",{method:"POST",credentials:"same-origin",keepalive:true,headers:{"X-CSRF-Token":csrf},body:new URLSearchParams(data)});}'
        . 'function read(item){if(!item.classList.contains("notif-new"))return 0;item.classList.remove("notif-new");return +item.dataset.number;}'
        . 'function lower(by){var badge=bell.querySelector(".notif-count");if(!badge||!by)return;var left=badge.dataset.count-by;badge.dataset.count=left;'
        . 'if(left>0)badge.textContent=left>99?"99+":left;else{badge.remove();var all=bell.querySelector(".notif-all");if(all)all.remove();}}'
        . 'bell.querySelector(".dropdown-menu").addEventListener("click",function(event){'
        . 'if(event.target.closest(".notif-all")){event.preventDefault();event.stopPropagation();send({all:1});var total=0;'
        . 'bell.querySelectorAll(".notif-item").forEach(function(item){total+=read(item);});lower(total);return;}'
        . 'var item=event.target.closest(".notif-item");if(!item)return;var number=read(item);if(number){send({key:item.dataset.key});lower(number);}'
        . '});});</script>';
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
}
})();
