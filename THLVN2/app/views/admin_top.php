<?php
// Phần ĐẦU của mọi trang Admin (menu bên trái + thanh trên).
// Trang gọi file này cần đặt trước: $apage (mục menu đang chọn), $atitle (tiêu đề), $asub (mô tả),
// và có thể có $atools (nút bên phải tiêu đề).
// Khu quản trị dùng chung cho Admin và Trưởng khoa: Trưởng khoa bị ẩn bớt chức năng và chỉ thấy dữ liệu của khoa mình.
require_once __DIR__ . '/../bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();     // $khoaTK = null (Admin: tất cả khoa) hoặc id khoa của Trưởng khoa

/** Các cảnh báo: mỗi cảnh báo là [màu, nội dung, trang liên quan]. $khoa = null: toàn trường; có giá trị: chỉ trong khoa đó. */
function admin_alerts(?int $khoa = null): array
{
    $ds = [];
    $loc = $khoa !== null ? ' AND khoa_id = ' . (int)$khoa : '';        // $khoa luôn là số nguyên nên ghép trực tiếp là an toàn

    // Sự cố thi và đồng bộ: chỉ Admin (toàn trường) cần xem
    if ($khoa === null) {
        $n = (int)fetch_val("SELECT COUNT(*) FROM su_co WHERE thoi_diem > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        if ($n > 0) $ds[] = ['red', "$n sự cố thi được xử lý trong 24 giờ qua", 'nhat-ky.php'];
        $dongBo = fetch_one('SELECT ket_qua, created_at FROM dong_bo_lich_su ORDER BY id DESC LIMIT 1');
        if ($dongBo && $dongBo['ket_qua'] === 'that_bai') $ds[] = ['red', 'Lần đồng bộ gần nhất thất bại (' . fmt_dt($dongBo['created_at']) . ')', 'dong-bo.php'];
    }

    // Tài khoản chưa đổi mật khẩu mặc định
    $n = (int)fetch_val("SELECT COUNT(*) FROM users WHERE phai_doi_mat_khau = 1 AND trang_thai = 'hoat_dong'$loc");
    if ($n > 0) $ds[] = ['orange', "$n tài khoản chưa đổi mật khẩu mặc định", 'nguoi-dung.php?doi_mk=1'];

    // Kỳ thi quan trọng đang chờ Trưởng khoa duyệt
    $n = (int)fetch_val("SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id WHERE k.trang_thai = 'cho_duyet'" . str_replace('khoa_id', 'hp.khoa_id', $loc));
    if ($n > 0) $ds[] = ['orange', "$n kỳ thi đang chờ duyệt", 'ky-thi.php?trang_thai=cho_duyet'];

    // Học phần thiếu câu hỏi ở một mức độ (ít hơn MIN_CAU_MUC_DO câu đang dùng)
    $hocPhan = fetch_all("SELECT hp.ten,
            SUM(c.muc_do = 'nhan_biet'  AND c.trang_thai = 'dang_dung') AS nhan_biet,
            SUM(c.muc_do = 'thong_hieu' AND c.trang_thai = 'dang_dung') AS thong_hieu,
            SUM(c.muc_do = 'van_dung'   AND c.trang_thai = 'dang_dung') AS van_dung
        FROM hoc_phan hp LEFT JOIN cau_hoi c ON c.hoc_phan_id = hp.id WHERE 1 = 1" . str_replace('khoa_id', 'hp.khoa_id', $loc) . ' GROUP BY hp.id');
    foreach ($hocPhan as $hp) {
        foreach (['nhan_biet' => 'Nhận biết', 'thong_hieu' => 'Thông hiểu', 'van_dung' => 'Vận dụng'] as $cot => $ten) {
            if ((int)$hp[$cot] < MIN_CAU_MUC_DO) {
                $ds[] = ['orange', 'Học phần ' . $hp['ten'] . ' thiếu câu ' . $ten . ' (' . (int)$hp[$cot] . '/' . MIN_CAU_MUC_DO . ')', 'ngan-hang.php'];
            }
        }
    }
    return $ds;
}

// Các mục menu: nhóm => [[khóa, tên hiển thị, tệp], ...]
// Mục thứ 4 = true nghĩa là CHỈ Admin thấy (Trưởng khoa bị ẩn).
$menuAdmin = [
    'TỔNG QUAN'           => [['dash', 'Dashboard', 'index.php']],
    'NGƯỜI DÙNG'          => [['users', 'Người dùng & phân quyền', 'nguoi-dung.php']],
    'KỲ THI & CÂU HỎI'    => [['exams', 'Quản lý kỳ thi', 'ky-thi.php'], ['bank', 'Ngân hàng câu hỏi', 'ngan-hang.php']],
    'HỆ THỐNG & BÁO CÁO'  => [['report', 'Thống kê & báo cáo', 'thong-ke.php'], ['sync', 'Đồng bộ dữ liệu', 'dong-bo.php', true], ['logs', 'Nhật ký hoạt động', 'nhat-ky.php', true]],
];
$chuCaiAvatar = mb_strtoupper(mb_substr($me['ho_ten'] ?: $me['ma_dinh_danh'], 0, 2));
$soCanhBao = count(admin_alerts($khoaTK));
?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($atitle) ?> – Admin</title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<?php if ($laAdmin): /* giao diện xanh dương chỉ dành cho Admin */ ?><link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>"><?php endif; ?>
</head><body<?= !empty($printMode) ? ' data-print="1"' : '' /* chế độ in báo cáo */ ?>>
<div class="admin">

  <!-- Menu bên trái -->
  <aside class="sidebar">
    <div class="logo"><i>T</i><div><b>THI TRẮC NGHIỆM</b><span><?= $laAdmin ? 'ADMIN PANEL' : 'TRƯỞNG KHOA' ?></span></div></div>
    <?php foreach ($menuAdmin as $nhom => $cacMuc): ?>
      <div class="grp"><?= e($nhom) ?></div>
      <?php foreach ($cacMuc as $muc):
          [$khoaMuc, $tenMuc, $tepMuc] = $muc;
          if (!empty($muc[3]) && !$laAdmin) continue;   // mục chỉ dành cho Admin: Trưởng khoa không thấy ?>
        <a class="it <?= $apage === $khoaMuc ? 'on' : '' ?>" href="<?= e(url('admin/' . $tepMuc)) ?>"><?= e($tenMuc) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="bot">
      <span><?= e($me['ho_ten'] ?: 'Quản trị') ?></span>
      <form method="post" action="<?= e(url('dang-xuat.php')) ?>"><?= csrf_field() ?><button class="link-btn">Đăng xuất</button></form>
    </div>
  </aside>

  <div class="main-col">
    <!-- Thanh trên: tìm kiếm, chuông cảnh báo, tài khoản -->
    <div class="atop no-print">
      <form class="search" method="get" action="<?= e(url('admin/tim-kiem.php')) ?>">
        <input type="text" name="q" placeholder="Tìm kiếm người dùng, kỳ thi, câu hỏi..." value="<?= e(get('q')) ?>">
      </form>
      <div class="me">
        <a class="bell" href="<?= e(url('admin/index.php')) ?>" title="Cảnh báo hệ thống">🔔<?php if ($soCanhBao): ?><em><?= $soCanhBao ?></em><?php endif; ?></a>
        <div class="avatar"><?= e($chuCaiAvatar) ?></div>
        <div><b><?= $laAdmin ? 'Super Admin' : e(VAI_TRO[$me['vai_tro']]) ?></b><br><span class="muted"><?= e($me['email'] ?: $me['ma_dinh_danh']) ?></span></div>
      </div>
    </div>

    <div class="acontent">
      <!-- Tiêu đề trang -->
      <div class="ahead">
        <div><h1><?= e($atitle) ?></h1><div class="muted small"><?= e($asub ?? '') ?></div></div>
        <div class="no-print"><?= $atools ?? '' ?></div>
      </div>
      <?= render_flash() ?>
