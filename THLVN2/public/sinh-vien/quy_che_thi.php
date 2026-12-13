<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
require_role('sinh_vien');
$tieu_de_trang = 'Quy chế thi';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Quy chế thi</h2>
<?php require ROOT . '/app/views/sinh_vien_quy_che.php'; ?>
<p><a href="trang_chu.php">‹ Quay lại trang chủ</a></p>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
