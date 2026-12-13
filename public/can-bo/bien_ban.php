<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$trang_hien_tai = 'bb';
$tieu_de_trang = 'Biên bản ca thi';
if ($bang_thieu = kiem_tra_thieu_csdl()) {
    hien_thi_bao_thieu_csdl($bang_thieu);
}

/** Nhãn tình trạng sinh viên hiển thị trong bảng biên bản. */
function lay_tinh_trang_bien_ban(array $dong): string {
    switch ($dong['trang_thai_thi']) {
        case 'da_nop':
            return ($dong['nop_kieu'] ?? '') === 'mat_ket_noi'
                ? 'Đã nộp (tự động khi mất kết nối)'
                : 'Đã nộp bài';
        case 'chua_vao':
            return 'Vắng';
        default:
            return 'Chưa nộp bài';
    }
}

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu] = chon_ky_thi_va_ca_thi();
$ma_ca_thi = $ca_thi_dang_chon ? (int)$ca_thi_dang_chon['id'] : 0;
$ma_ky_thi = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['id'] : 0;
$trang_thai_ca = $ca_thi_dang_chon ? lay_trang_thai_ca_thi($ca_thi_dang_chon) : null;
$bien_ban = $ca_thi_dang_chon ? lay_bien_ban_ca_thi($ma_ca_thi) : null;
$da_xac_nhan = $bien_ban && !empty($bien_ban['xac_nhan_luc']);

$tong_ket = lay_du_lieu_cu('tong_ket', $bien_ban['tong_ket'] ?? '', 'du_lieu_cu_bien_ban');
xoa_du_lieu_cu('du_lieu_cu_bien_ban');

/* ---------- Dữ liệu thống kê ---------- */
$danh_sach_phong = $ca_thi_dang_chon ? lay_danh_sach_phong_thi($ma_ca_thi) : [];
$thong_ke = ['duyet' => count($danh_sach_phong), 'nop' => 0, 'vang' => 0, 'dang' => 0];
foreach ($danh_sach_phong as $dong) {
    if ($dong['trang_thai_thi'] === 'da_nop') {
        $thong_ke['nop']++;
    } elseif ($dong['trang_thai_thi'] === 'chua_vao') {
        $thong_ke['vang']++;
    } else {
        $thong_ke['dang']++;
    }
}

$so_su_co = $ca_thi_dang_chon ? (int)fetch_val('SELECT COUNT(*) FROM su_co WHERE ca_thi_id = ?', [$ma_ca_thi]) : 0;
if ($da_xac_nhan) {
    $thong_ke['duyet'] = (int)$bien_ban['so_duoc_duyet'];
    $thong_ke['nop'] = (int)$bien_ban['so_da_nop'];
    $thong_ke['vang'] = (int)$bien_ban['so_vang'];
    $so_su_co = (int)$bien_ban['so_su_co'];
}

$danh_sach_lop_hp = $ca_thi_dang_chon
    ? array_column(fetch_all('SELECT DISTINCT l.ten FROM du_thi d JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id WHERE d.ca_thi_id = ? ORDER BY l.ten', [$ma_ca_thi]), 'ten')
    : [];
if (!$danh_sach_lop_hp && $ky_thi_dang_chon) {
    $danh_sach_lop_hp = array_column(fetch_all('SELECT l.ten FROM ky_thi k JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id WHERE k.id = ?', [$ma_ky_thi]), 'ten');
}
if (!$danh_sach_lop_hp && $ky_thi_dang_chon) {
    $danh_sach_lop_hp = array_column(fetch_all('SELECT ten FROM lop_hoc_phan WHERE hoc_phan_id = ? ORDER BY id', [(int)$ky_thi_dang_chon['hoc_phan_id']]), 'ten');
}

$ten_can_bo_phu_trach = ($da_xac_nhan && !empty($bien_ban['nguoi_xn'])) ? $bien_ban['nguoi_xn'] : $can_bo_hien_tai['ho_ten'];
$ma_can_bo_phu_trach = $can_bo_hien_tai['ma_dinh_danh'];
if ($da_xac_nhan && !empty($bien_ban['nguoi_xac_nhan_id'])) {
    $ma_can_bo_phu_trach = (string)fetch_val('SELECT ma_dinh_danh FROM users WHERE id = ?', [(int)$bien_ban['nguoi_xac_nhan_id']]);
}

$nhat_ky = $ca_thi_dang_chon ? lay_nhat_ky_su_co($ma_ca_thi, true) : [];
$loc_loai_can_thiep = get('lc');
if (!isset(DANH_SACH_LOAI_XU_LY[$loc_loai_can_thiep])) {
    $loc_loai_can_thiep = '';
}

$nut_xuat_html = $ca_thi_dang_chon
    ? ' <a class="btn btn-primary" target="_blank" href="' . e('in_bien_ban.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi])) . '">Xuất biên bản</a>'
    : '';

require ROOT . '/app/views/can_bo_top.php';
?>
<h1>Biên bản ca thi</h1>
<?= tao_thanh_chon_ca_html($danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu, $nut_xuat_html) ?>

<?php if (!$ca_thi_dang_chon): ?>
  <div class="panel"><div class="empty">Chưa có ca thi nào để lập biên bản.</div></div>
<?php else: ?>
  <?php if ($da_xac_nhan): ?>
    <div class="alert alert-ok">Biên bản đã được xác nhận bởi <b><?= e($bien_ban['nguoi_xn'] ?? '') ?></b> lúc <?= e(date('H:i d/m/Y', strtotime($bien_ban['xac_nhan_luc']))) ?>. Biên bản không sửa được nữa.</div>
  <?php elseif ($trang_thai_ca[0] !== 'da_dong'): ?>
    <div class="alert alert-info">Ca thi này <?= $trang_thai_ca[0] === 'dang_mo' ? 'đang diễn ra' : 'chưa mở' ?>, số liệu dưới đây chưa phải số liệu cuối. Biên bản chỉ xác nhận được sau khi ca kết thúc và mọi sinh viên đã nộp bài.</div>
  <?php endif; ?>

  <div class="cb-info3">
    <div class="panel"><h3>Kỳ thi / Lớp học phần</h3><div class="cb-box">Tên kỳ thi: <?= e($ky_thi_dang_chon['ma'] . ' – ' . $ky_thi_dang_chon['ten']) ?><br>Lớp học phần: <?= e($danh_sach_lop_hp ? implode(', ', $danh_sach_lop_hp) : '–') ?></div></div>
    <div class="panel"><h3>Ngày thi / Giờ mở – đóng phòng</h3><div class="cb-box">Ngày thi: <?= e(date('d/m/Y', strtotime($ca_thi_dang_chon['ngay']))) ?><br>Giờ mở: <?= e(substr($ca_thi_dang_chon['gio_mo'], 0, 5)) ?> · Giờ đóng: <?= e(substr($ca_thi_dang_chon['gio_dong'], 0, 5)) ?> · Phòng <?= e($ca_thi_dang_chon['phong']) ?></div></div>
    <div class="panel"><h3>Quản lý phụ trách ca thi</h3><div class="cb-box">Họ và tên cán bộ: <?= e($ten_can_bo_phu_trach) ?><br>Mã cán bộ: <?= e($ma_can_bo_phu_trach) ?></div></div>
  </div>

  <div class="cb-cards c4">
    <div class="cb-card cb-c-navy"><span>Được duyệt dự thi</span><b><?= $thong_ke['duyet'] ?></b></div>
    <div class="cb-card cb-c-green"><span>Đã nộp bài</span><b><?= $thong_ke['nop'] ?></b></div>
    <div class="cb-card cb-c-gray"><span>Vắng (chưa vào thi)</span><b><?= $thong_ke['vang'] ?></b></div>
    <div class="cb-card cb-c-orange"><span>Sự cố được xử lý</span><b><?= $so_su_co ?></b></div>
  </div>

  <div class="panel">
    <details>
      <summary><b>Danh sách sinh viên (<?= count($danh_sach_phong) ?>)</b></summary>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>MSSV</th><th>Họ tên</th><th>Tình trạng</th><th>Thời điểm nộp</th></tr></thead><tbody>
      <?php foreach ($danh_sach_phong as $dong): ?>
        <tr>
          <td><?= e($dong['ma_dinh_danh']) ?></td>
          <td><?= e($dong['ho_ten']) ?></td>
          <td><?= e(lay_tinh_trang_bien_ban($dong)) ?></td>
          <td><?= $dong['nop_luc'] ? e(date('H:i', strtotime($dong['nop_luc']))) : '–' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$danh_sach_phong): ?><tr><td colspan="4" class="center muted">Chưa có sinh viên nào được duyệt vào ca này.</td></tr><?php endif; ?>
      </tbody></table></div>
    </details>
  </div>

  <div class="panel">
    <h3>Nhật ký sự cố và can thiệp</h3>
    <form class="cb-filter" method="get">
      <input type="hidden" name="ky" value="<?= $ma_ky_thi ?>"><input type="hidden" name="ca" value="<?= $ma_ca_thi ?>">
      <?= select_html('lc', DANH_SACH_LOAI_XU_LY, $loc_loai_can_thiep, 'Loại can thiệp: Tất cả') ?>
      <input type="text" name="lq" class="grow" placeholder="Tìm sinh viên hoặc người xử lý" value="<?= e(get('lq')) ?>">
      <label class="small">Từ <input type="datetime-local" name="tu" value="<?= e(get('tu')) ?>"></label>
      <label class="small">Đến <input type="datetime-local" name="den" value="<?= e(get('den')) ?>"></label>
      <button class="btn btn-dark">Lọc</button>
    </form>
    <div class="tbl-wrap">
    <?php if ($nhat_ky): ?>
    <table class="tbl wrapall"><thead><tr><th>Thời điểm</th><th>Sinh viên</th><th>Người xử lý</th><th>Sự cố / Can thiệp</th><th>Lý do cụ thể</th><th>Kết quả</th></tr></thead><tbody>
    <?php foreach ($nhat_ky as $su_co): ?>
      <tr>
        <td><?= e(date('H:i d/m/Y', strtotime($su_co['thoi_diem']))) ?></td>
        <td><?= $su_co['sinh_vien_id'] ? e($su_co['sv_ten'] . ' (' . $su_co['sv_ma'] . ')') : '<span class="muted">Cả ca thi</span>' ?></td>
        <td><?= e($su_co['nx_ten'] ?? '–') ?></td>
        <td><?= e($su_co['loai'] . ($su_co['pham_vi'] === 'ca_thi' ? ' (cả ca thi)' : '')) ?></td>
        <td class="cb-text"><?= e($su_co['ly_do']) ?></td>
        <td class="cb-text"><?= e($su_co['ket_qua'] ?? '–') ?></td>
      </tr>
    <?php endforeach; ?></tbody></table>
    <?php else: ?>
      <div class="empty">Không có sự cố nào<?= ($loc_loai_can_thiep || get('lq') || get('tu') || get('den')) ? ' phù hợp bộ lọc' : ' trong ca thi này' ?>.</div>
    <?php endif; ?>
    </div>
    <div class="cb-note">Nhật ký lưu lâu dài: người xử lý, sinh viên, lý do và thời điểm chính xác; không sửa hay xóa được.</div>
  </div>

  <form method="post" action="luu_bien_ban.php" class="cb-sumrow">
    <?= csrf_field() ?><input type="hidden" name="ky" value="<?= $ma_ky_thi ?>"><input type="hidden" name="ca" value="<?= $ma_ca_thi ?>">
    <div class="panel">
      <h3>Tổng kết ca thi</h3>
      <textarea name="tong_ket" rows="6" maxlength="2000" placeholder="Ghi nhận diễn biến ca thi, sự cố và các thao tác xử lý (không bắt buộc)..."<?= $da_xac_nhan ? ' readonly' : '' ?>><?= e($tong_ket) ?></textarea>
      <?php if (!$da_xac_nhan): ?>
        <div class="cb-btns">
          <button class="btn" name="act" value="luu">Lưu ghi chú</button>
          <button class="btn btn-primary" name="act" value="xac_nhan" data-confirm="Xác nhận biên bản? Sau khi xác nhận sẽ không sửa được nữa.">Xác nhận biên bản</button>
        </div>
      <?php endif; ?>
    </div>
    <div class="panel cb-sign"><b>QUẢN LÝ PHỤ TRÁCH CA THI</b><br><span class="muted small">(Ký và ghi rõ họ tên)</span><div class="cb-sign-space"></div><?= e($ten_can_bo_phu_trach) ?></div>
  </form>
<?php endif; ?>
<?php require ROOT . '/app/views/can_bo_bottom.php'; ?>
