<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }
$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$bai_lam || !$bai_lam['gio_nop_bai']) { chuyen_trang('trang_chu.php'); }

$cau_lenh = $ket_noi->prepare("SELECT COUNT(*) FROM cau_hoi WHERE ma_ky_thi = ?");
$cau_lenh->execute([$ma_ky_thi]);
$tong_so_cau = $cau_lenh->fetchColumn();

$tieu_de_trang = 'Kết quả bài thi';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Kết quả: <?= lam_sach($ky_thi['ten_ky_thi']) ?></h2>
<p>Đã nộp bài lúc: <b><?= dinh_dang_thoi_gian($bai_lam['gio_nop_bai']) ?></b></p>
<?php if ($ky_thi['cong_bo_diem']): ?>
    <table class="bang">
    <tr><th>Số câu đúng</th><th>Tổng số câu</th><th>Điểm (thang 10)</th></tr>
    <tr><td><?= $bai_lam['so_cau_dung'] ?></td><td><?= $tong_so_cau ?></td><td><b><?= number_format($bai_lam['diem'], 2) ?></b></td></tr>
    </table>
<?php else: ?>
    <div class="thong_bao_tot">Bài thi đã được nộp. Điểm sẽ hiển thị sau khi giáo viên công bố.</div>
<?php endif; ?>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
