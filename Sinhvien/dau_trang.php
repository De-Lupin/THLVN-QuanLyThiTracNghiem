<?php
$nguoi_dung_hien_tai = $_SESSION['nguoi_dung'] ?? null;
$vai_tro_hien_tai = $nguoi_dung_hien_tai['vai_tro'] ?? '';
$thu_muc_hien_tai = DUONG_DAN_GOC . ($vai_tro_hien_tai === 'nha_truong' ? 'nha_truong/' : 'giao_vien/');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title><?= lam_sach($tieu_de_trang ?? 'Hệ thống thi trắc nghiệm') ?></title>
<link rel="stylesheet" href="<?= DUONG_DAN_GOC ?>tai_nguyen/giao_dien.css">
</head>
<body>
<div class="khung_trang">
<div class="dau_trang">
    <b>Đại học Quy Nhơn</b> - Hệ thống thi trắc nghiệm
    <?php if ($nguoi_dung_hien_tai): ?>
        <span class="ben_phai"><b><?= lam_sach($nguoi_dung_hien_tai['ho_ten']) ?></b> (<?= ten_vai_tro($vai_tro_hien_tai) ?>) | <a href="<?= DUONG_DAN_GOC ?>dang_xuat.php">Đăng xuất</a></span>
    <?php endif; ?>
</div>
<?php if ($vai_tro_hien_tai === 'sinh_vien'): ?>
<div class="thanh_dieu_huong">
    <a href="<?= DUONG_DAN_GOC ?>trang_chu.php">Trang chủ</a> |
    <a href="<?= DUONG_DAN_GOC ?>lich_thi.php">Lịch thi</a> |
    <a href="<?= DUONG_DAN_GOC ?>thong_bao.php">Thông báo</a> |
    <a href="<?= DUONG_DAN_GOC ?>huong_dan.php">Hướng dẫn</a>
</div>
<?php elseif ($vai_tro_hien_tai === 'giao_vien' || $vai_tro_hien_tai === 'nha_truong'): ?>
<div class="thanh_dieu_huong">
    <a href="<?= $thu_muc_hien_tai ?>trang_chu.php">Danh sách kỳ thi</a> |
    <a href="<?= $thu_muc_hien_tai ?>them_ky_thi.php">Thêm kỳ thi</a> |
    <a href="<?= $thu_muc_hien_tai ?>gui_thong_bao.php">Gửi thông báo</a> |
    <a href="<?= $thu_muc_hien_tai ?>xem_phan_hoi.php">Phản hồi về đề thi</a>
</div>
<?php endif; ?>
<div class="noi_dung">
