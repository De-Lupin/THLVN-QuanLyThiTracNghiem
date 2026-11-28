<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
$k = fetch_one(ky_thi_sql() . ' WHERE k.id = ?', [(int)get('id')]);
if (!$k) { flash('err', 'Không tìm thấy kỳ thi.'); redirect('admin/ky-thi.php'); }
$ca = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM luot_thi l WHERE l.ca_thi_id = c.id) AS luot FROM ca_thi c WHERE ky_thi_id = ? ORDER BY ngay, gio_mo', [$k['id']]);
$tk = fetch_one('SELECT COUNT(*) AS n, AVG(diem) AS tb FROM luot_thi WHERE ky_thi_id = ? AND nop_luc IS NOT NULL', [$k['id']]);
[$st, $col] = ky_thi_status($k);
$apage = 'exams'; $atitle = 'Chi tiết kỳ thi ' . $k['ma']; $asub = $k['ten'];
$atools = '<a class="btn" href="' . e(url('admin/ky-thi.php')) . '">‹ Về danh sách</a>';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="panel"><dl class="info">
<dt>Trạng thái</dt><dd><?= badge($st, $col) ?></dd><dt>Học kỳ</dt><dd><?= e($k['hoc_ky']) ?></dd><dt>Học phần</dt><dd><?= e($k['mon']) ?> – <?= e($k['khoa']) ?></dd>
<dt>Giảng viên</dt><dd><?= e($k['giang_vien']) ?></dd><dt>Nhóm / Loại</dt><dd><?= e(NHOM_KY_THI[$k['nhom']]) ?> · <?= e(LOAI_KY_THI[$k['loai']]) ?></dd>
<dt>Thời lượng / Số câu / Số lần thi</dt><dd><?= (int)$k['thoi_luong'] ?> phút · <?= (int)$k['so_cau'] ?> câu · <?= (int)$k['so_lan_thi'] ?> lần</dd>
<dt>Lượt thi đã nộp</dt><dd><?= (int)$tk['n'] ?><?= $tk['tb'] !== null ? ' · điểm TB ' . number_format((float)$tk['tb'], 2, ',', '') : '' ?></dd></dl></div>
<div class="panel"><h3>Các ca thi</h3>
<?php if ($ca): ?><table class="tbl"><thead><tr><th>Phòng</th><th>Ngày</th><th>Giờ mở</th><th>Giờ đóng</th><th>Số lượt thi</th></tr></thead><tbody>
<?php foreach ($ca as $c): ?><tr><td><?= e($c['phong']) ?></td><td><?= e(fmt_dt($c['ngay'], 'd/m/Y')) ?></td><td><?= e(substr($c['gio_mo'], 0, 5)) ?></td><td><?= e(substr($c['gio_dong'], 0, 5)) ?></td><td><?= (int)$c['luot'] ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><div class="empty">Kỳ thi chưa có ca thi.</div><?php endif; ?></div>
<?php require ROOT . '/app/views/admin/_bottom.php';
