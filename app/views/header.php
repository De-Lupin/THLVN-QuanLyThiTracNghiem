<?php
// Phần ĐẦU của mọi trang công khai (logo, menu, nút đăng nhập).
// Trước khi include file này, trang cần đặt: $page_title (tiêu đề) và $nav (mục menu đang chọn).
$cu = current_user();          // người đang đăng nhập (hoặc null)
bat_buoc_doi_mat_khau($cu);    // chưa đổi mật khẩu mặc định thì chuyển sang trang đổi mật khẩu
$nav = $nav ?? '';
$menuChinh = ['home' => ['Trang chủ', 'index.php'], 'lich' => ['Lịch thi', 'lich-thi.php'],
              'tb' => ['Thông báo', 'thong-bao.php'], 'hd' => ['Hướng dẫn', 'huong-dan.php']];
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Hệ thống thi trắc nghiệm') ?> – ĐH Quy Nhơn</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/public.css')) ?>">
</head><body>

<header class="topbar"><div class="in">
  <div class="brand"><b>ĐẠI HỌC QUY NHƠN</b><span>Hệ thống thi trắc nghiệm</span></div>

  <nav class="nav">
    <?php foreach ($menuChinh as $khoaMenu => [$nhanMenu, $linkMenu]): ?>
      <a href="<?= e(url($linkMenu)) ?>" class="<?= $nav === $khoaMenu ? 'on' : '' ?>"><?= e($nhanMenu) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="userbox">
    <?php if ($cu): ?>
      <span><b><?= e($cu['ho_ten'] ?: $cu['ma_dinh_danh']) ?></b> · <?= e(VAI_TRO[$cu['vai_tro']]) ?></span>
      <?php if (in_array($cu['vai_tro'], ['admin', 'truong_khoa'], true)): ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('admin/index.php')) ?>">Trang quản trị</a>
      <?php elseif ($cu['vai_tro'] === 'can_bo'): ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('can-bo/ca_thi.php')) ?>">Khu vực coi thi</a>
      <?php elseif ($cu['vai_tro'] === 'giang_vien'): ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('giang-vien/giang-vien.php')) ?>">Khu vực giảng viên</a>
      <?php elseif ($cu['vai_tro'] === 'sinh_vien'): ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('sinh-vien/index.php')) ?>">Khu vực sinh viên</a>
      <?php endif; ?>
      <a href="<?= e(url('doi-mat-khau.php')) ?>" class="small">Đổi mật khẩu</a>
      <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Đăng xuất</button></form>
    <?php else: ?>
      <a class="btn btn-sm btn-primary" href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a>
    <?php endif; ?>
  </div>
</div></header>

<main class="wrap">
<?= render_flash() /* thông báo "Đã lưu...", "Có lỗi..." */ ?>
