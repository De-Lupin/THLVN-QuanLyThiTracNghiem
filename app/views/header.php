<?php /* Khung trang công khai. Biến: $page_title, $nav */
$cu = current_user(); $nav = $nav ?? ''; ?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Hệ thống thi trắc nghiệm') ?> – ĐH Quy Nhơn</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head><body>
<header class="topbar"><div class="in">
  <div class="brand"><b>ĐẠI HỌC QUY NHƠN</b><span>Hệ thống thi trắc nghiệm</span></div>
  <nav class="nav">
    <?php foreach (['home' => ['Trang chủ', 'index.php'], 'lich' => ['Lịch thi', 'lich-thi.php'], 'tb' => ['Thông báo', 'thong-bao.php'], 'hd' => ['Hướng dẫn', 'huong-dan.php']] as $_nk => [$_nt, $_nl]): ?>
      <a href="<?= e(url($_nl)) ?>" class="<?= $nav === $_nk ? 'on' : '' ?>"><?= e($_nt) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="userbox">
  <?php if ($cu): ?>
    <span><b><?= e($cu['ho_ten'] ?: $cu['ma_dinh_danh']) ?></b> · <?= e(VAI_TRO[$cu['vai_tro']]) ?></span>
    <?php if ($cu['vai_tro'] === 'admin'): ?><a class="btn btn-sm btn-primary" href="<?= e(url('admin/index.php')) ?>">Trang quản trị</a><?php endif; ?>
    <?php if ($cu['vai_tro'] === 'can_bo'): ?><a class="btn btn-sm btn-primary" href="<?= e(url('can-bo/ca-thi.php')) ?>">Trang cán bộ</a><?php endif; ?>
    <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Đăng xuất</button></form>
  <?php else: ?>
    <a class="btn btn-sm" href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a>
    <a class="btn btn-sm btn-primary" href="<?= e(url('dang-ky.php')) ?>">Đăng ký</a>
  <?php endif; ?>
  </div>
</div></header>
<main class="wrap">
<?= render_flash() ?>
