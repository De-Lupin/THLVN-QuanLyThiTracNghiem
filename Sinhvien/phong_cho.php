<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }

$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if ($bai_lam && $bai_lam['gio_nop_bai']) { chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi); }
if ($bai_lam) { chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi); }   // đang làm dở thì vào thẳng

// Phải nhập đúng mã vào phòng thi mới được vào phòng chờ
if (empty($_SESSION['gio_xac_nhan_vao_thi'][$ma_ky_thi])) { chuyen_trang('luu_y_quan_trong.php?ma_ky_thi=' . $ma_ky_thi); }
if (!duoc_phep_vao_thi($ky_thi)) { chuyen_trang('trang_chu.php'); }

$tieu_de_trang = 'Phòng chờ';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Phòng chờ - <?= lam_sach($ky_thi['ten_ky_thi']) ?></h2>
<p>Lớp học phần: <?= lam_sach($ky_thi['ten_lop_hoc_phan']) ?><br>
Thời gian làm bài: <b><?= $ky_thi['thoi_gian_phut'] ?> phút</b> - <?= lam_sach($ky_thi['ten_phong_thi']) ?></p>

<fieldset>
    <legend>Đếm ngược trước khi làm bài</legend>
    <div class="dong_ho" id="dong_ho">--</div>
    <p id="thong_bao_cho" style="text-align:center"></p>
    <p style="text-align:center">Bài thi sẽ tự động bắt đầu khi đồng hồ về 0. Vui lòng không đóng trang này.</p>
</fieldset>
<a href="trang_chu.php">Quay lại trang chủ</a>

<script>
var cauHinhPhongCho = {
    soGiayConLai: <?= so_giay_con_lai_truoc_khi_lam_bai($ma_ky_thi) ?>,
    duongDanLamBai: '<?= DUONG_DAN_GOC ?>lam_bai.php?ma_ky_thi=<?= $ma_ky_thi ?>'
};
</script>
<script src="<?= DUONG_DAN_GOC ?>tai_nguyen/dem_nguoc.js"></script>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
