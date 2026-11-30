<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }

if (empty($_SESSION['da_xac_nhan_vao_thi'][$ma_ky_thi])) { chuyen_trang('luu_y_quan_trong.php?ma_ky_thi=' . $ma_ky_thi); }
if (duoc_phep_vao_thi($ky_thi)) { chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi); }
if ($ky_thi['trang_thai'] === 'da_dong') { chuyen_trang('trang_chu.php'); }

$tieu_de_trang = 'Phòng chờ';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Phòng chờ - <?= lam_sach($ky_thi['ten_ky_thi']) ?></h2>
<p>Lớp học phần: <?= lam_sach($ky_thi['ten_lop_hoc_phan']) ?><br>
Giờ bắt đầu: <b><?= dinh_dang_thoi_gian($ky_thi['gio_bat_dau']) ?></b> | Thời gian làm bài: <?= $ky_thi['thoi_gian_phut'] ?> phút</p>

<fieldset>
    <legend>Đếm ngược đến giờ thi</legend>
    <div class="dong_ho" id="dong_ho">--:--:--</div>
    <p id="thong_bao_cho" style="text-align:center"></p>
    <p style="text-align:center">Trang sẽ tự động chuyển vào phòng thi khi giáo viên cho phép. Vui lòng không đóng trang này.</p>
</fieldset>
<a href="trang_chu.php">Quay lại trang chủ</a>

<script>
var cauHinhPhongCho = {
    soGiayConLai: <?= so_giay_con_lai_den_gio_thi($ky_thi) ?>,
    duongDanKiemTra: '<?= DUONG_DAN_GOC ?>kiem_tra_trang_thai.php?ma_ky_thi=<?= $ma_ky_thi ?>',
    duongDanLamBai: '<?= DUONG_DAN_GOC ?>lam_bai.php?ma_ky_thi=<?= $ma_ky_thi ?>'
};
</script>
<script src="<?= DUONG_DAN_GOC ?>tai_nguyen/dem_nguoc.js"></script>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
