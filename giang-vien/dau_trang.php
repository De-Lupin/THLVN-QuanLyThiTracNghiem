<?php
/**
 * Khung giao diện giảng viên – phần đầu.
 * Cần khai báo trước khi gọi: $gv_active, $gv_tieu_de, $gv_mo_ta
 */
$gv_menu = [
    'ngan-hang' => ['Ngân hàng câu hỏi', 'giang-vien.php?p=ngan-hang'],
    'thong-ke'  => ['Thống kê câu hỏi', 'giang-vien.php?p=thong-ke'],
    'phong-thi' => ['Phòng thi', 'giang-vien.php?p=phong-thi'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= gv_e($gv_tieu_de) ?> – Thi trực tuyến</title>
    <link rel="stylesheet" href="giao_dien.css">
</head>
<body class="gv">
<header class="gv-dau">
    <a class="gv-logo" href="giang-vien.php?p=ngan-hang">THI TRỰC TUYẾN</a>
    <nav class="gv-menu" aria-label="Menu giảng viên">
        <?php foreach ($gv_menu as $khoa => [$ten, $url]): ?>
            <a href="<?= gv_e($url) ?>" class="<?= $gv_active === $khoa ? 'gv-menu-chon' : '' ?>"><?= gv_e($ten) ?></a>
        <?php endforeach; ?>
    </nav>
    <span class="gv-nguoi-dung">Giảng viên</span>
</header>

<div class="gv-banner">
    <div class="gv-khung-noi-dung">
        <small>KHÔNG GIAN GIẢNG VIÊN</small>
        <h1><?= gv_e($gv_tieu_de) ?></h1>
        <p><?= gv_e($gv_mo_ta) ?></p>
    </div>
</div>

<main class="gv-khung-noi-dung">
<?php foreach (gv_flash_lay() as $tb): ?>
    <div class="gv-thong-bao gv-thong-bao-<?= gv_e($tb['loai']) ?>" role="status"><?= gv_e($tb['nd']) ?></div>
<?php endforeach; ?>
