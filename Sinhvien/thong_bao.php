<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$danh_sach_thong_bao = lay_thong_bao_cua_sinh_vien($ket_noi, $sinh_vien['ma']);

// Đánh dấu đã đọc sau khi đã lấy danh sách (để vẫn hiển thị nhãn Mới ở lần xem này)
$cau_lenh = $ket_noi->prepare("INSERT IGNORE INTO thong_bao_da_doc (ma_thong_bao, ma_sinh_vien) VALUES (?, ?)");
foreach ($danh_sach_thong_bao as $thong_bao) {
    if (!$thong_bao['da_doc']) { $cau_lenh->execute([$thong_bao['ma'], $sinh_vien['ma']]); }
}

$tieu_de_trang = 'Thông báo';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Thông báo từ giáo viên và nhà trường</h2>
<?php foreach ($danh_sach_thong_bao as $thong_bao): ?>
<fieldset>
    <legend><?= lam_sach($thong_bao['tieu_de']) ?></legend>
    <?php if (!$thong_bao['da_doc']): ?><span class="huy_hieu huy_hieu_xanh_duong">Mới</span><?php endif; ?>
    <span class="chu_phu"><?= lam_sach($thong_bao['ten_nguoi_gui']) ?> - <?= dinh_dang_thoi_gian($thong_bao['ngay_gui']) ?></span>
    <p><?= nl2br(lam_sach($thong_bao['noi_dung'])) ?></p>
</fieldset>
<?php endforeach; ?>
<?php if (!$danh_sach_thong_bao): ?><p>Chưa có thông báo.</p><?php endif; ?>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
