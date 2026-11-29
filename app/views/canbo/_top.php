<?php /* Khung trang Cán bộ coi thi. Đặt $cbpage (ca | gs | sc | bb) và $page_title trước khi include. */
require_once dirname(__DIR__, 2) . '/bootstrap.php';
$me = require_role('can_bo');
$cbpage = $cbpage ?? 'ca';
$_tabs = [
    'ca' => ['Ca thi và danh sách dự thi', 'ca-thi.php'],
    'gs' => ['Giám sát thi', 'giam-sat.php'],
    'sc' => ['Xử lý sự cố khi thi', 'su-co.php'],
    'bb' => ['Biên bản ca thi', 'bien-ban.php'],
];
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Cán bộ coi thi') ?> – Cán bộ coi thi</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/can-bo.css')) ?>">
</head><body class="canbo">
<header class="topbar"><div class="in">
  <div class="brand"><b>ĐẠI HỌC QUY NHƠN</b><span>Hệ thống thi trắc nghiệm</span></div>
  <nav class="nav">
    <a href="<?= e(url('index.php')) ?>">Trang chủ</a>
    <a href="<?= e(url('lich-thi.php')) ?>">Lịch thi</a>
    <a href="<?= e(url('thong-bao.php')) ?>">Thông báo</a>
  </nav>
  <div class="userbox">
    <span><b><?= e($me['ho_ten'] ?: $me['ma_dinh_danh']) ?></b> · <?= e(VAI_TRO[$me['vai_tro']]) ?></span>
    <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Đăng xuất</button></form>
  </div>
</div></header>
<main class="wrap">
<nav class="cb-tabs">
  <?php foreach ($_tabs as $_k => [$_t, $_l]): ?>
    <a class="cb-tab <?= $cbpage === $_k ? 'on' : '' ?>" href="<?= e(url('can-bo/' . $_l)) ?>"><?= e($_t) ?></a>
  <?php endforeach; ?>
</nav>
<?= render_flash() ?>
