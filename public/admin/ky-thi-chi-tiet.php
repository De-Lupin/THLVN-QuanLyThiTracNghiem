<?php
// Chi tiết một kỳ thi (Admin): thông tin, các ca thi, số lượt thi đã nộp
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

$k = fetch_one(ky_thi_sql() . ' WHERE k.id = ?', [(int)get('id')]);
if ($k && $khoaTK !== null && (int)$k['khoa_id'] !== $khoaTK) $k = null;   // Trưởng khoa chỉ xem kỳ thi của khoa mình
if (!$k) { flash('err', 'Không tìm thấy kỳ thi.'); redirect('admin/ky-thi.php'); }

$dsCa = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM luot_thi l WHERE l.ca_thi_id = c.id) AS so_luot
                   FROM ca_thi c WHERE ky_thi_id = ? ORDER BY ngay, gio_mo', [$k['id']]);
$thongKe = fetch_one('SELECT COUNT(*) AS so_bai, AVG(diem) AS diem_tb FROM luot_thi WHERE ky_thi_id = ? AND nop_luc IS NOT NULL', [$k['id']]);
[$nhanTT, $mauTT] = ky_thi_status($k);

$apage = 'exams';
$atitle = 'Chi tiết kỳ thi ' . $k['ma'];
$asub = $k['ten'];
$atools = '<a class="btn" href="' . e(url('admin/ky-thi.php')) . '">‹ Về danh sách</a>';
require ROOT . '/app/views/admin_top.php'; ?>

<div class="panel">
  <dl class="info">
    <dt>Trạng thái</dt><dd><?= badge($nhanTT, $mauTT) ?></dd>
    <dt>Học kỳ</dt><dd><?= e($k['hoc_ky']) ?></dd>
    <dt>Học phần</dt><dd><?= e($k['mon']) ?> – <?= e($k['khoa']) ?></dd>
    <dt>Giảng viên</dt><dd><?= e($k['giang_vien']) ?></dd>
    <dt>Nhóm / Loại</dt><dd><?= e(NHOM_KY_THI[$k['nhom']]) ?> · <?= e(LOAI_KY_THI[$k['loai']]) ?></dd>
    <dt>Thời lượng / Số câu / Số lần thi</dt><dd><?= (int)$k['thoi_luong'] ?> phút · <?= (int)$k['so_cau'] ?> câu · <?= (int)$k['so_lan_thi'] ?> lần</dd>
    <dt>Lượt thi đã nộp</dt><dd><?= (int)$thongKe['so_bai'] ?><?= $thongKe['diem_tb'] !== null ? ' · điểm TB ' . number_format((float)$thongKe['diem_tb'], 2, ',', '') : '' ?></dd>
  </dl>
</div>

<div class="panel">
  <h3>Các ca thi</h3>
  <?php if ($dsCa): ?>
    <table class="tbl">
      <thead><tr><th>Phòng</th><th>Ngày</th><th>Giờ mở</th><th>Giờ đóng</th><th>Số lượt thi</th></tr></thead>
      <tbody>
      <?php foreach ($dsCa as $ca): ?>
        <tr><td><?= e($ca['phong']) ?></td><td><?= e(fmt_dt($ca['ngay'], 'd/m/Y')) ?></td><td><?= e(substr($ca['gio_mo'], 0, 5)) ?></td><td><?= e(substr($ca['gio_dong'], 0, 5)) ?></td><td><?= (int)$ca['so_luot'] ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?><div class="empty">Kỳ thi chưa có ca thi.</div><?php endif; ?>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';
