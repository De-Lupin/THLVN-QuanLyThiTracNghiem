<?php
// Thông báo của sinh viên: danh sách và chi tiết (xem chi tiết = đã đọc).
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
$danh_sach = sv_ds_thong_bao($sv_id);

$chon = null;
$id = (int)($_GET['id'] ?? 0);
foreach ($danh_sach as $tb) {
    if ((int)$tb['id'] === $id) $chon = $tb;
}
if ($chon) {
    q('INSERT IGNORE INTO thong_bao_da_doc (thong_bao_id, sinh_vien_id) VALUES (?,?)', [$id, $sv_id]);
}

$tieu_de_trang = 'Thông báo';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Thông báo</h2>
<?php if ($chon): ?>
<fieldset>
    <legend><?= e($chon['tieu_de']) ?></legend>
    <p class="chu_phu"><?= e($chon['ten_nguoi_gui']) ?> · <?= e(sv_dinh_dang_thoi_gian($chon['created_at'])) ?></p>
    <p style="white-space:pre-line"><?= e($chon['noi_dung']) ?></p>
    <a href="thong_bao.php">‹ Tất cả thông báo</a>
</fieldset>
<?php else: ?>
    <?php if (!$danh_sach): ?><p>Chưa có thông báo.</p><?php endif; ?>
    <?php foreach ($danh_sach as $tb): ?>
        <div class="dong_danh_sach">
            <?php if (!$tb['da_doc'] && !(int)$tb['da_doc']): ?><span class="ben_phai huy_hieu huy_hieu_xanh_duong">Mới</span><?php endif; ?>
            <a href="thong_bao.php?id=<?= (int)$tb['id'] ?>"><b><?= e($tb['tieu_de']) ?></b></a><br>
            <span class="chu_phu"><?= e($tb['ten_nguoi_gui']) ?> · <?= e(sv_dinh_dang_thoi_gian($tb['created_at'])) ?></span>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
