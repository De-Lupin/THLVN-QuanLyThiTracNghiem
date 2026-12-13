<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
if ($bang_thieu = kiem_tra_thieu_csdl()) {
    chuyen_trang_can_bo('bien_ban.php');
}

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu] = chon_ky_thi_va_ca_thi();
if (!$ca_thi_dang_chon || !$ky_thi_dang_chon) {
    chuyen_trang_can_bo('bien_ban.php');
}

$ma_ca_thi = (int)$ca_thi_dang_chon['id'];
$ma_ky_thi = (int)$ky_thi_dang_chon['id'];
$bien_ban = lay_bien_ban_ca_thi($ma_ca_thi);
$da_xac_nhan = $bien_ban && !empty($bien_ban['xac_nhan_luc']);
$tong_ket = $bien_ban['tong_ket'] ?? '';

$danh_sach_phong = lay_danh_sach_phong_thi($ma_ca_thi);
$thong_ke = ['duyet' => count($danh_sach_phong), 'nop' => 0, 'vang' => 0];
foreach ($danh_sach_phong as $dong) {
    if ($dong['trang_thai_thi'] === 'da_nop') {
        $thong_ke['nop']++;
    } elseif ($dong['trang_thai_thi'] === 'chua_vao') {
        $thong_ke['vang']++;
    }
}

$so_su_co = (int)fetch_val('SELECT COUNT(*) FROM su_co WHERE ca_thi_id = ?', [$ma_ca_thi]);
if ($da_xac_nhan) {
    $thong_ke['duyet'] = (int)$bien_ban['so_duoc_duyet'];
    $thong_ke['nop'] = (int)$bien_ban['so_da_nop'];
    $thong_ke['vang'] = (int)$bien_ban['so_vang'];
    $so_su_co = (int)$bien_ban['so_su_co'];
}

$danh_sach_lop_hp = array_column(
    fetch_all('SELECT DISTINCT l.ten FROM du_thi d JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id WHERE d.ca_thi_id = ? ORDER BY l.ten', [$ma_ca_thi]),
    'ten'
);
if (!$danh_sach_lop_hp) {
    $danh_sach_lop_hp = array_column(
        fetch_all('SELECT l.ten FROM ky_thi k JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id WHERE k.id = ?', [$ma_ky_thi]),
        'ten'
    );
}
if (!$danh_sach_lop_hp) {
    $danh_sach_lop_hp = array_column(
        fetch_all('SELECT ten FROM lop_hoc_phan WHERE hoc_phan_id = ? ORDER BY id', [(int)$ky_thi_dang_chon['hoc_phan_id']]),
        'ten'
    );
}
$ten_can_bo_phu_trach = ($da_xac_nhan && !empty($bien_ban['nguoi_xn'])) ? $bien_ban['nguoi_xn'] : $can_bo_hien_tai['ho_ten'];
$ma_can_bo_phu_trach = $can_bo_hien_tai['ma_dinh_danh'];
if ($da_xac_nhan && !empty($bien_ban['nguoi_xac_nhan_id'])) {
    $ma_can_bo_phu_trach = (string)fetch_val('SELECT ma_dinh_danh FROM users WHERE id = ?', [(int)$bien_ban['nguoi_xac_nhan_id']]);
}

$nhat_ky = lay_nhat_ky_su_co($ma_ca_thi, false);
$duong_dan_quay_lai = 'bien_ban.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]);

function lay_nhan_tinh_trang_in(array $dong): string {
    switch ($dong['trang_thai_thi']) {
        case 'da_nop':
            return ($dong['nop_kieu'] ?? '') === 'mat_ket_noi' ? 'Đã nộp (tự động khi mất kết nối)' : 'Đã nộp bài';
        case 'chua_vao':
            return 'Vắng';
        default:
            return 'Chưa nộp bài';
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Biên bản ca thi <?= e($ky_thi_dang_chon['ma']) ?> – Ca <?= (int)$mang_so_thu_tu[$ma_ca_thi] ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/can_bo.css')) ?>">
</head>
<body class="canbo cb-print">
<div class="cb-paper">
  <div class="cb-noprint">
    <button class="btn btn-primary" data-print>In / Lưu thành PDF</button>
    <a class="btn" href="<?= e($duong_dan_quay_lai) ?>">Quay lại</a>
  </div>
  <div class="center"><b>TRƯỜNG ĐẠI HỌC QUY NHƠN</b><br>KHOA CÔNG NGHỆ THÔNG TIN</div>
  <h1 class="center">BIÊN BẢN CA THI</h1>
  <p class="center"><?= $da_xac_nhan ? 'Đã xác nhận bởi ' . e($bien_ban['nguoi_xn'] ?? '') . ' lúc ' . e(date('H:i d/m/Y', strtotime($bien_ban['xac_nhan_luc']))) : '<b>BẢN NHÁP – chưa xác nhận</b>' ?></p>

  <table class="tbl cb-info">
    <tr><th>Kỳ thi</th><td><?= e($ky_thi_dang_chon['ma'] . ' – ' . $ky_thi_dang_chon['ten']) ?></td></tr>
    <tr><th>Lớp học phần</th><td><?= e($danh_sach_lop_hp ? implode(', ', $danh_sach_lop_hp) : '–') ?></td></tr>
    <tr><th>Ca thi</th><td>Ca thi <?= (int)$mang_so_thu_tu[$ma_ca_thi] ?> · Phòng <?= e($ca_thi_dang_chon['phong']) ?></td></tr>
    <tr><th>Ngày thi</th><td><?= e(date('d/m/Y', strtotime($ca_thi_dang_chon['ngay']))) ?>, mở phòng <?= e(substr($ca_thi_dang_chon['gio_mo'], 0, 5)) ?>, đóng phòng <?= e(substr($ca_thi_dang_chon['gio_dong'], 0, 5)) ?></td></tr>
    <tr><th>Quản lý phụ trách ca thi</th><td><?= e($ten_can_bo_phu_trach) ?> (<?= e($ma_can_bo_phu_trach) ?>)</td></tr>
    <tr><th>Số liệu</th><td>Được duyệt dự thi: <b><?= $thong_ke['duyet'] ?></b> · Đã nộp bài: <b><?= $thong_ke['nop'] ?></b> · Vắng: <b><?= $thong_ke['vang'] ?></b> · Sự cố được xử lý: <b><?= $so_su_co ?></b></td></tr>
  </table>

  <h3>Danh sách sinh viên</h3>
  <table class="tbl"><thead><tr><th>STT</th><th>MSSV</th><th>Họ tên</th><th>Tình trạng</th><th>Thời điểm nộp</th></tr></thead><tbody>
  <?php foreach ($danh_sach_phong as $chi_so => $dong): ?>
    <tr>
      <td><?= $chi_so + 1 ?></td>
      <td><?= e($dong['ma_dinh_danh']) ?></td>
      <td><?= e($dong['ho_ten']) ?></td>
      <td><?= e(lay_nhan_tinh_trang_in($dong)) ?></td>
      <td><?= $dong['nop_luc'] ? e(date('H:i', strtotime($dong['nop_luc']))) : '–' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$danh_sach_phong): ?><tr><td colspan="5" class="center muted">Chưa có sinh viên nào được duyệt vào ca này.</td></tr><?php endif; ?>
  </tbody></table>

  <h3>Nhật ký sự cố và can thiệp</h3>
  <table class="tbl wrapall"><thead><tr><th>Thời điểm</th><th>Sinh viên</th><th>Người xử lý</th><th>Sự cố / Can thiệp</th><th>Lý do cụ thể</th><th>Kết quả</th></tr></thead><tbody>
  <?php foreach ($nhat_ky as $su_co): ?>
    <tr>
      <td><?= e(date('H:i d/m/Y', strtotime($su_co['thoi_diem']))) ?></td>
      <td><?= $su_co['sinh_vien_id'] ? e($su_co['sv_ten'] . ' (' . $su_co['sv_ma'] . ')') : 'Cả ca thi' ?></td>
      <td><?= e($su_co['nx_ten'] ?? '–') ?></td>
      <td><?= e($su_co['loai'] . ($su_co['pham_vi'] === 'ca_thi' ? ' (cả ca thi)' : '')) ?></td>
      <td><?= e($su_co['ly_do']) ?></td>
      <td><?= e($su_co['ket_qua'] ?? '–') ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$nhat_ky): ?><tr><td colspan="6" class="center muted">Ca thi không có sự cố nào.</td></tr><?php endif; ?>
  </tbody></table>

  <h3>Tổng kết ca thi</h3>
  <div class="cb-sum"><?= $tong_ket !== '' ? nl2br(e($tong_ket)) : '<span class="muted">(Không có ghi chú thêm.)</span>' ?></div>
  <div class="cb-sign"><b>QUẢN LÝ PHỤ TRÁCH CA THI</b><br><span class="muted small">(Ký và ghi rõ họ tên)</span><div class="cb-sign-space"></div><?= e($ten_can_bo_phu_trach) ?></div>
</div>
<script src="<?= e(url('assets/js/can_bo.js')) ?>"></script>
</body>
</html>
