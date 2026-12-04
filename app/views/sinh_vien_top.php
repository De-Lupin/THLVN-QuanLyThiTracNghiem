<?php
require_once __DIR__ . '/../sinh_vien.php';
$sv_user = current_user();
bat_buoc_doi_mat_khau($sv_user);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($tieu_de_trang ?? 'Hệ thống thi trắc nghiệm') ?> – ĐH Quy Nhơn</title>
<link rel="stylesheet" href="<?= e(url('assets/css/sinh_vien.css')) ?>">
</head>
<body>
<div class="khung_trang">
<div class="dau_trang">
    <b>Đại học Quy Nhơn</b> - Hệ thống thi trắc nghiệm
    <?php if ($sv_user): ?>
        <span class="ben_phai">
            <b><?= e($sv_user['ho_ten'] ?: $sv_user['ma_dinh_danh']) ?></b> (Sinh viên) |
            <a href="<?= e(url('doi-mat-khau.php')) ?>">Đổi mật khẩu</a> |
            <form method="post" action="<?= e(url('dang-xuat.php')) ?>" class="sv-form-inline"><?= csrf_field() ?><button type="submit" class="sv-link-btn">Đăng xuất</button></form>
        </span>
    <?php endif; ?>
</div>
<div class="thanh_dieu_huong">
    <a href="<?= e(url('sinh-vien/trang_chu.php')) ?>">Trang chủ sinh viên</a> |
    <a href="<?= e(url('sinh-vien/lich_thi.php')) ?>">Lịch thi</a> |
    <a href="<?= e(url('sinh-vien/thong_bao.php')) ?>">Thông báo</a> |
    <a href="<?= e(url('sinh-vien/huong_dan.php')) ?>">Hướng dẫn</a> |
    <a href="<?= e(url('index.php')) ?>">Cổng chung</a>
</div>
<div class="noi_dung">
<?= render_flash() ?>
