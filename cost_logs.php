<?php
// Cost & Budget: sejarah perubahan rekod sendiri
require_once __DIR__ . '/auth.php';
eaes_require('admin');
require_once __DIR__ . '/sambung.php';
require_once __DIR__ . '/cost_lib.php';
cost_begin($hubung);
cost_start('Logs', 'Sejarah tindakan pada rekod Cost & Budget anda.');
echo '<div class="card"><div class="table-responsive"><table class="table table-bordered table-striped table-condensed cost-table" id="logTable" width="100%">'
    . '<thead><tr><th>Masa</th><th>Tindakan</th><th>Butiran</th></tr></thead><tbody></tbody></table></div></div>';
shell_end(cost_table_script('#logTable', 'cost_logs_datatable.php', [[0, 'desc']]));
