<?php
// SCR-008: Quản lý kỳ thi — xem, lọc, duyệt, khóa / mở khóa (không sửa nội dung đề của giảng viên)
//   Admin: tất cả khoa, được khóa / mở khóa.   Trưởng khoa: chỉ kỳ thi của khoa mình, được duyệt kỳ thi quan trọng.
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

// Đảm bảo cột trang_thai_truoc_khoa tồn tại (tương thích CSDL cũ chưa chạy lại schema.sql)
$coCotTrangThaiTruocKhoa = (bool)fetch_val(
    "SELECT 1 FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ky_thi' AND COLUMN_NAME = 'trang_thai_truoc_khoa'"
);
if (!$coCotTrangThaiTruocKhoa) {
    try {
        q("ALTER TABLE ky_thi ADD COLUMN trang_thai_truoc_khoa enum('nhap','cho_duyet','da_duyet','tu_choi') DEFAULT NULL AFTER trang_thai");
        $coCotTrangThaiTruocKhoa = true;
    } catch (Throwable $e) {
        // Bỏ qua nếu tài khoản DB không có quyền ALTER; vẫn chạy được với fallback bên dưới
    }
}

// ----- Duyệt / khóa / mở khóa kỳ thi -----
if (is_post()) {
    csrf_verify();
    $kyThi = fetch_one(ky_thi_sql() . ' WHERE k.id = ?', [(int)post('id')]);
    if ($kyThi && $khoaTK !== null && (int)$kyThi['khoa_id'] !== $khoaTK) $kyThi = null;   // Trưởng khoa không đụng tới kỳ thi khoa khác

    if ($kyThi && post('act') === 'duyet' && $kyThi['trang_thai'] === 'cho_duyet') {
        q("UPDATE ky_thi SET trang_thai = 'da_duyet' WHERE id = ?", [$kyThi['id']]);
        // Lập danh sách dự thi từ danh sách lớp học phần để cán bộ coi thi xếp ca và duyệt sinh viên
        if ($kyThi['lop_hoc_phan_id']) {
            q("INSERT IGNORE INTO du_thi (ky_thi_id, sinh_vien_id, lop_hoc_phan_id, du_dieu_kien, trang_thai)
               SELECT ?, ls.sinh_vien_id, ls.lop_hoc_phan_id, 1, 'chua_duyet' FROM lop_sinh_vien ls WHERE ls.lop_hoc_phan_id = ?",
              [$kyThi['id'], $kyThi['lop_hoc_phan_id']]);
        }
        log_action('Duyệt kỳ thi', $kyThi['ma']);
        flash('ok', 'Đã duyệt kỳ thi ' . $kyThi['ma'] . '. Cán bộ coi thi có thể tạo ca thi.');
    } elseif ($kyThi && post('act') === 'tu_choi' && $kyThi['trang_thai'] === 'cho_duyet') {
        q("UPDATE ky_thi SET trang_thai = 'tu_choi' WHERE id = ?", [$kyThi['id']]);
        log_action('Từ chối kỳ thi', $kyThi['ma']);
        flash('ok', 'Đã từ chối kỳ thi ' . $kyThi['ma'] . '. Giảng viên có thể chỉnh sửa và gửi lại.');
    } elseif ($kyThi && $laAdmin && post('act') === 'khoa' && $kyThi['trang_thai'] !== 'da_khoa') {
        if ($coCotTrangThaiTruocKhoa) {
            q("UPDATE ky_thi SET trang_thai_truoc_khoa = trang_thai, trang_thai = 'da_khoa' WHERE id = ?", [$kyThi['id']]);
        } else {
            q("UPDATE ky_thi SET trang_thai = 'da_khoa' WHERE id = ?", [$kyThi['id']]);
        }
        log_action('Khóa kỳ thi', $kyThi['ma']);
        flash('ok', 'Đã khóa kỳ thi ' . $kyThi['ma'] . '. Không thể tạo thêm ca thi mới; ca đang có sinh viên làm bài không bị ảnh hưởng.');
    } elseif ($kyThi && $laAdmin && post('act') === 'mo_khoa' && $kyThi['trang_thai'] === 'da_khoa') {
        if ($coCotTrangThaiTruocKhoa) {
            q("UPDATE ky_thi SET trang_thai = COALESCE(trang_thai_truoc_khoa, 'da_duyet'), trang_thai_truoc_khoa = NULL WHERE id = ?", [$kyThi['id']]);
        } else {
            q("UPDATE ky_thi SET trang_thai = 'da_duyet' WHERE id = ?", [$kyThi['id']]);
        }
        log_action('Mở khóa kỳ thi', $kyThi['ma']);
        flash('ok', 'Đã mở khóa kỳ thi ' . $kyThi['ma'] . '.');
    }
    redirect('admin/ky-thi.php');
}

// ----- Danh sách + bộ lọc -----
$nhanTrangThai = ['da_duyet' => 'Đã duyệt', 'cho_duyet' => 'Chờ duyệt', 'tu_choi' => 'Bị từ chối', 'nhap' => 'Bản nháp', 'da_khoa' => 'Đã khóa'];
$loc = new BoLoc();
$loc->timKiem('(k.ma LIKE ? OR k.ten LIKE ? OR hp.ten LIKE ?)', get('q'), 3);
$loc->them('hp.khoa_id = ?', $khoaTK !== null ? (string)$khoaTK : get('khoa'));   // Trưởng khoa: luôn lọc theo khoa mình
$loc->them('k.loai = ?', get('loai'));
$loc->them('k.trang_thai = ?', get('trang_thai'));

$pg = paginate((int)fetch_val('SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id ' . $loc->where(), $loc->thamSo));
$dsKyThi = fetch_all(ky_thi_sql() . ' ' . $loc->where() . " ORDER BY k.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $loc->thamSo);

$apage = 'exams';
$atitle = 'Quản lý kỳ thi toàn hệ thống';
$asub = $laAdmin ? 'Giám sát kỳ thi của mọi khoa; không chỉnh sửa nội dung đề của giảng viên' : 'Kỳ thi của khoa; duyệt các kỳ thi quan trọng';
require ROOT . '/app/views/admin_top.php'; ?>

<form class="panel filters" method="get">
  <input type="text" name="q" class="grow" placeholder="Nhập mã hoặc tên kỳ thi..." value="<?= old('q') ?>">
  <?php if ($laAdmin): ?><?= select_html('khoa', opts_from_rows(khoa_options()), get('khoa'), 'Tất cả khoa') ?><?php endif; ?>
  <?= select_html('loai', LOAI_KY_THI, get('loai'), 'Loại: Tất cả') ?>
  <?= select_html('trang_thai', $nhanTrangThai, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <button class="btn btn-dark">Lọc</button>
</form>

<div class="panel">
  <div class="tbl-wrap">
  <?php if ($dsKyThi): ?>
    <table class="tbl">
      <thead><tr><th>Mã</th><th>Tên kỳ thi & học phần</th><th>Giảng viên</th><th>Loại</th><th>Số ca</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($dsKyThi as $k): [$nhanTT, $mauTT] = ky_thi_status($k); $daKhoa = $k['trang_thai'] === 'da_khoa'; ?>
        <tr>
          <td><?= e($k['ma']) ?></td>
          <td><b><?= e($k['ten']) ?></b><br><span class="muted small"><?= e($k['mon']) ?></span></td>
          <td><?= e($k['giang_vien']) ?></td>
          <td><?= e(LOAI_KY_THI[$k['loai']]) ?></td>
          <td><?= (int)$k['so_ca'] ?></td>
          <td><?= badge($nhanTT, $mauTT) ?></td>
          <td class="act">
            <a href="<?= e(url('admin/ky-thi-chi-tiet.php?id=' . $k['id'])) ?>">Chi tiết</a>
            <?php if ($k['trang_thai'] === 'cho_duyet'): ?>
              <form method="post" data-confirm="Duyệt kỳ thi <?= e($k['ma']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><input type="hidden" name="act" value="duyet"><button class="link-btn">Duyệt</button></form>
              <form method="post" data-confirm="Từ chối kỳ thi <?= e($k['ma']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><input type="hidden" name="act" value="tu_choi"><button class="link-btn danger">Từ chối</button></form>
            <?php endif; ?>
            <?php if ($laAdmin): ?>
            <form method="post" data-confirm="<?= $daKhoa ? 'Mở khóa' : 'Khóa' ?> kỳ thi <?= e($k['ma']) ?>?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
              <input type="hidden" name="act" value="<?= $daKhoa ? 'mo_khoa' : 'khoa' ?>">
              <button class="link-btn <?= $daKhoa ? '' : 'danger' ?>"><?= $daKhoa ? 'Mở khóa' : 'Khóa' ?></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?><div class="empty">Không có kỳ thi nào phù hợp.</div><?php endif; ?>
  </div>
  <div class="bar"><span class="muted small"><?= e(pager_info($pg, 'kỳ thi')) ?></span><?= pager_html($pg) ?></div>
</div>
<div class="panel muted small">Quy tắc: kỳ thi quan trọng chỉ tạo được ca thi sau khi Trưởng khoa duyệt. Khóa kỳ thi sẽ chặn tạo ca mới; ca đang có sinh viên làm bài không bị ảnh hưởng.</div>
<?php require ROOT . '/app/views/admin_bottom.php';
