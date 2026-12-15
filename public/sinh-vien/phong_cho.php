<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];

$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = sv_lay_ky_thi($ma_ky_thi, $sv_id);
if (!$ky_thi) { sv_chuyen_trang('trang_chu.php'); }

if (!sv_da_xac_nhan_vao_thi($ma_ky_thi, $sv_id)) {
    sv_chuyen_trang('luu_y_quan_trong.php?ma_ky_thi=' . $ma_ky_thi);
}
if (sv_duoc_phep_vao_thi($ky_thi)) {
    sv_chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi);
}
if ($ky_thi['trang_thai'] === 'da_khoa') {
    sv_chuyen_trang('trang_chu.php');
}

$tieu_de_trang = 'Phòng chờ';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<div id="waiting-app"
     data-remaining="<?= sv_so_giay_con_lai_den_gio_thi($ky_thi) ?>"
     data-check-url="<?= e(url('sinh-vien/kiem_tra_trang_thai.php?ma_ky_thi=' . $ma_ky_thi)) ?>"
     data-exam-url="<?= e(url('sinh-vien/lam_bai.php?ma_ky_thi=' . $ma_ky_thi)) ?>">
    <h2>Phòng chờ - <?= e($ky_thi['ten']) ?></h2>
    <p>Môn: <?= e($ky_thi['ten_mon'] ?? '—') ?> · Phòng: <?= e($ky_thi['ten_phong_thi'] ?? 'Chưa xếp ca') ?><br>
    Giờ bắt đầu: <b><?= e(sv_dinh_dang_thoi_gian($ky_thi['gio_bat_dau'])) ?></b> | Thời gian làm bài: <?= (int)$ky_thi['thoi_luong'] ?> phút</p>

    <fieldset>
        <legend>Đếm ngược đến giờ thi</legend>
        <div class="dong_ho" id="dong_ho">--:--:--</div>
        <p id="thong_bao_cho" style="text-align:center"></p>
        <p id="ly_do_cho" style="text-align:center;color:#b00000;font-weight:bold"><?= e(sv_ly_do_chua_vao_thi($ky_thi)) ?></p>
        <p style="text-align:center">Trang sẽ tự động chuyển vào phòng thi khi đến giờ và bạn đã được duyệt vào ca. Vui lòng không đóng trang này.</p>
    </fieldset>
    <a href="trang_chu.php">Quay lại trang chủ</a>
</div>
<script src="<?= e(url('assets/js/sinh_vien_dem_nguoc.js')) ?>"></script>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
