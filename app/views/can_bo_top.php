<?php
/* Khung đầu trang Cán bộ coi thi. Đặt $trang_hien_tai (ca | gs | sc | bb) và $tieu_de_trang trước khi nạp. */
require_once __DIR__ . '/../can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$trang_hien_tai = $trang_hien_tai ?? 'ca';

$danh_sach_tab = [
    'ca' => ['Ca thi và danh sách dự thi', 'ca_thi.php'],
    'gs' => ['Giám sát thi', 'giam_sat.php'],
    'sc' => ['Xử lý sự cố khi thi', 'su_co.php'],
    'bb' => ['Biên bản ca thi', 'bien_ban.php'],
];
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($tieu_de_trang ?? 'Cán bộ coi thi') ?> – Cán bộ coi thi</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/can_bo.css')) ?>">
</head>
<body class="canbo">
<header class="topbar"><div class="in">
  <div class="brand"><b>ĐẠI HỌC QUY NHƠN</b><span>Hệ thống thi trắc nghiệm</span></div>
  <nav class="nav">
    <a href="<?= e(url('index.php')) ?>">Trang chủ</a>
    <a href="<?= e(url('lich-thi.php')) ?>">Lịch thi</a>
    <a href="<?= e(url('thong-bao.php')) ?>">Thông báo</a>
  </nav>
  <div class="userbox">
    <span><b><?= e($can_bo_hien_tai['ho_ten'] ?: $can_bo_hien_tai['ma_dinh_danh']) ?></b> · <?= e(VAI_TRO[$can_bo_hien_tai['vai_tro']]) ?></span>
    <a href="<?= e(url('doi-mat-khau.php')) ?>" class="small">Đổi mật khẩu</a>
    <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Đăng xuất</button></form>
  </div>
</div></header>
<main class="wrap">
<nav class="cb-tabs">
  <?php foreach ($danh_sach_tab as $ma_tab => [$ten_tab, $duong_dan_tab]): ?>
    <a class="cb-tab <?= $trang_hien_tai === $ma_tab ? 'on' : '' ?>" href="<?= e($duong_dan_tab) ?>"><?= e($ten_tab) ?></a>
  <?php endforeach; ?>
</nav>
<?= render_flash() ?>
