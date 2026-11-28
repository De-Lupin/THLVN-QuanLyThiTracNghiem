<?php /* Khung trang Admin. Cần đặt $apage (khóa menu), $atitle, $asub trước khi include. */
require_once dirname(__DIR__, 2) . '/bootstrap.php';
$me = require_role('admin');
function admin_alerts(): array {
    static $a = null; if ($a !== null) return $a; $a = [];
    $n = (int)fetch_val("SELECT COUNT(*) FROM su_co WHERE thoi_diem > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    if ($n > 0) $a[] = ['red', "$n sự cố thi được xử lý trong 24 giờ qua", 'nhat-ky.php'];
    $n = (int)fetch_val("SELECT COUNT(*) FROM users WHERE trang_thai='cho_xac_minh'");
    if ($n > 0) $a[] = ['orange', "$n tài khoản chờ kích hoạt (chưa xác minh email)", 'nguoi-dung.php?trang_thai=cho_xac_minh'];
    $d = fetch_one("SELECT ket_qua, created_at FROM dong_bo_lich_su ORDER BY id DESC LIMIT 1");
    if ($d && $d['ket_qua'] === 'that_bai') $a[] = ['red', 'Lần đồng bộ gần nhất thất bại (' . fmt_dt($d['created_at']) . ')', 'dong-bo.php'];
    $rows = fetch_all("SELECT hp.ten, 
        SUM(c.muc_do='nhan_biet' AND c.trang_thai='dang_dung') nb, SUM(c.muc_do='thong_hieu' AND c.trang_thai='dang_dung') th, SUM(c.muc_do='van_dung' AND c.trang_thai='dang_dung') vd
        FROM hoc_phan hp LEFT JOIN cau_hoi c ON c.hoc_phan_id = hp.id GROUP BY hp.id");
    foreach ($rows as $r) foreach (['nb' => 'Nhận biết', 'th' => 'Thông hiểu', 'vd' => 'Vận dụng'] as $k => $t)
        if ((int)$r[$k] < MIN_CAU_MUC_DO) $a[] = ['orange', 'Học phần ' . $r['ten'] . ' thiếu câu ' . $t . ' (' . (int)$r[$k] . '/' . MIN_CAU_MUC_DO . ')', 'ngan-hang.php'];
    return $a;
}
$_menu = ['TỔNG QUAN' => [['dash', 'Dashboard', 'index.php']],
  'NGƯỜI DÙNG' => [['users', 'Người dùng & phân quyền', 'nguoi-dung.php']],
  'KỲ THI & CÂU HỎI' => [['exams', 'Quản lý kỳ thi', 'ky-thi.php'], ['bank', 'Ngân hàng câu hỏi', 'ngan-hang.php']],
  'HỆ THỐNG & BÁO CÁO' => [['report', 'Thống kê & báo cáo', 'thong-ke.php'], ['sync', 'Đồng bộ dữ liệu', 'dong-bo.php'], ['logs', 'Nhật ký hoạt động', 'nhat-ky.php']]];
$_initials = mb_strtoupper(mb_substr($me['ho_ten'] ?: $me['ma_dinh_danh'], 0, 2));
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($atitle) ?> – Admin</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head><body<?= !empty($printMode) ? ' data-print="1"' : '' ?>>
<div class="admin">
<aside class="sidebar">
  <div class="logo"><i>T</i><div><b>THI TRẮC NGHIỆM</b><span>ADMIN PANEL</span></div></div>
  <?php foreach ($_menu as $_g => $_items): ?>
    <div class="grp"><?= e($_g) ?></div>
    <?php foreach ($_items as [$_k, $_t, $_l]): ?><a class="it <?= $apage === $_k ? 'on' : '' ?>" href="<?= e(url('admin/' . $_l)) ?>"><?= e($_t) ?></a><?php endforeach; ?>
  <?php endforeach; ?>
  <div class="bot"><span><?= e($me['ho_ten'] ?: 'Admin hệ thống') ?></span>
    <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="link-btn">Đăng xuất</button></form></div>
</aside>
<div class="main-col">
  <div class="atop no-print">
    <form class="search" method="get" action="<?= e(url('admin/tim-kiem.php')) ?>"><input type="text" name="q" placeholder="Tìm kiếm người dùng, kỳ thi, câu hỏi..." value="<?= e(get('q')) ?>"></form>
    <div class="me"><?php $_na = count(admin_alerts()); ?><a class="bell" href="<?= e(url('admin/index.php')) ?>" title="Cảnh báo hệ thống">🔔<?php if ($_na): ?><em><?= $_na ?></em><?php endif; ?></a>
      <div class="avatar"><?= e($_initials) ?></div><div><b>Super Admin</b><br><span class="muted"><?= e($me['email'] ?: $me['ma_dinh_danh']) ?></span></div></div>
  </div>
  <div class="acontent">
    <div class="ahead"><div><h1><?= e($atitle) ?></h1><div class="muted small"><?= e($asub ?? '') ?></div></div><div class="no-print"><?= $atools ?? '' ?></div></div>
    <?= render_flash() ?>
