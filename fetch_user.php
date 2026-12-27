<?php
require_once __DIR__ . '/auth.php';
eaes_require('admin');

include "sambung.php";
// include "importfungsi.php";
if (session_status() === PHP_SESSION_NONE) session_start();

   $no = 1; //untuk bilangan data dalam DB
   $kpd = mysqli_query($hubung,"SELECT * FROM (SELECT * FROM akaun WHERE level IN (1,2)) user WHERE " . site_where('site_id') . "");
   
   // time comparison
   $current_timestamp = strtotime(date("Y-m-d H:i:s") . '- 90 second');
   $curr_time = date('Y-m-d H:i:s', $current_timestamp);

while($dataUser = mysqli_fetch_array($kpd)) {
    // Why ?? '': local DB may not have last_activity column yet (PHP 8+ warning)
    $user_last_activity = $dataUser['last_activity'] ?? '';

?>                  
                      <tr>
                        <th><center><?php echo eh($no); ?></center></th>
                        <td><?php echo htmlspecialchars($dataUser['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($dataUser['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($dataUser['nomatrik'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($dataUser['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($dataUser['sesi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                          <?php
                             if (($dataUser['level'] ?? '') == '1') {
                               echo eh($kategori="Pelajar");
                             }
                             else {
                               echo eh($kategori="Pensyarah");
                             }
                          ?>
                        </td>
                        <td>
                          <?php 
                            // Offline when no activity timestamp, or older than threshold
                            if ($user_last_activity !== '' && $user_last_activity > $curr_time) 
                            {
                                echo "<i class=\"fa fa-circle text-success\"></i> Online";
                            }
                            else 
                            {
                                echo "<i class=\"fa fa-circle text-red\"></i> Offline";
                            } 
                          ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-info" title="Edit" data-toggle="modal" id="btnEdit" href="edituser.php?id_edit=<?php echo eh($dataUser['id']); ?>"><i class="fa fa-pencil"></i></a>
                            &nbsp|&nbsp
                            <button type="submit" id="resetBtn" title="Reset" class="btn btn-sm btn-warning" value="<?php echo eh($dataUser['id']); ?>"><i class="fa fa-undo"></i></button>
                            &nbsp|&nbsp
                            <button type="submit" id="deleteBtn" title="Delete" class="btn btn-sm btn-danger" value="<?php echo eh($dataUser['id']); ?>"><i class="fa fa-trash-o"></i></button>
                        </td>
                      </tr>
<?php
$no++;
}
if ($no === 1) {
    echo '<tr><td colspan="9" class="text-center text-muted">Tiada pengguna untuk dipaparkan.</td></tr>';
}
