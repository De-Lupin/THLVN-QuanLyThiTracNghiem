<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
if (is_post()) {
    csrf_verify(); $id = (int)post('id'); $k = fetch_one('SELECT * FROM ky_thi WHERE id = ?', [$id]); $act = post('act');
    if ($k && $act === 'khoa') { q("UPDATE ky_thi SET trang_thai = 'da_khoa' WHERE id = ?", [$id]); log_action('Khóa kỳ thi', $k['ma']); flash('ok', 'Đã khóa kỳ thi ' . $k['ma'] . '. Không thể tạo thêm ca thi mới; ca đang có sinh viên làm bài không bị ảnh hưởng.'); }
    elseif ($k && $act === 'mo_khoa') { q("UPDATE ky_thi SET trang_thai = ? WHERE id = ?", [$k['loai'] === 'quan_trong' && !$k['giang_vien_id'] ? 'cho_duyet' : 'da_duyet', $id]); log_action('Mở khóa kỳ thi', $k['ma']); flash('ok', 'Đã mở khóa kỳ thi ' . $k['ma'] . '.'); }
    redirect('admin/ky-thi.php');
}
$w = []; $p = [];
if ($v = get('q')) { $w[] = '(k.ma LIKE ? OR k.ten LIKE ? OR hp.ten LIKE ?)'; array_push($p, like($v), like($v), like($v)); }
if ($v = get('khoa')) { $w[] = 'hp.khoa_id = ?'; $p[] = (int)$v; }
if (($v = get('loai')) && isset(LOAI_KY_THI[$v])) { $w[] = 'k.loai = ?'; $p[] = $v; }
$TT = ['da_duyet' => 'Đã duyệt', 'cho_duyet' => 'Chờ duyệt', 'da_khoa' => 'Đã khóa'];
if (($v = get('trang_thai')) && isset($TT[$v])) { $w[] = 'k.trang_thai = ?'; $p[] = $v; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$pg = paginate((int)fetch_val("SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id $where", $p));
$rows = fetch_all(ky_thi_sql() . " $where ORDER BY k.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$apage = 'exams'; $atitle = 'Quản lý kỳ thi toàn hệ thống'; $asub = 'Giám sát kỳ thi của mọi khoa; Admin không chỉnh sửa nội dung đề của giảng viên';
require ROOT . '/app/views/admin/_top.php'; ?>
<form class="panel filters" method="get">
  <input type="text" name="q" class="grow" placeholder="Nhập mã hoặc tên kỳ thi..." value="<?= old('q') ?>">
  <?= select_html('khoa', opts_from_rows(khoa_options()), get('khoa'), 'Tất cả khoa') ?>
  <?= select_html('loai', LOAI_KY_THI, get('loai'), 'Loại: Tất cả') ?>
  <?= select_html('trang_thai', $TT, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <button class="btn btn-dark">Lọc</button>
</form>
<div class="panel"><div class="tbl-wrap">
<?php if ($rows): ?><table class="tbl"><thead><tr><th>Mã</th><th>Tên kỳ thi & học phần</th><th>Giảng viên</th><th>Loại</th><th>Số ca</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($rows as $k): [$st, $col] = ky_thi_status($k); ?>
<tr><td><?= e($k['ma']) ?></td><td><b><?= e($k['ten']) ?></b><br><span class="muted small"><?= e($k['mon']) ?></span></td><td><?= e($k['giang_vien']) ?></td><td><?= e(LOAI_KY_THI[$k['loai']]) ?></td><td><?= (int)$k['so_ca'] ?></td><td><?= badge($st, $col) ?></td>
<td class="act"><a href="<?= e(url('admin/ky-thi-chi-tiet.php?id=' . $k['id'])) ?>">Chi tiết</a>
<form method="post" data-confirm="<?= $k['trang_thai'] === 'da_khoa' ? 'Mở khóa' : 'Khóa' ?> kỳ thi <?= e($k['ma']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><input type="hidden" name="act" value="<?= $k['trang_thai'] === 'da_khoa' ? 'mo_khoa' : 'khoa' ?>"><button class="link-btn <?= $k['trang_thai'] === 'da_khoa' ? '' : 'danger' ?>"><?= $k['trang_thai'] === 'da_khoa' ? 'Mở khóa' : 'Khóa' ?></button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php else: ?><div class="empty">Không có kỳ thi nào phù hợp.</div><?php endif; ?></div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'kỳ thi')) ?></span><?= pager_html($pg) ?></div></div>
<div class="panel muted small">Quy tắc: kỳ thi quan trọng chỉ tạo được ca thi sau khi Trưởng khoa duyệt. Khóa kỳ thi sẽ chặn tạo ca mới; ca đang có sinh viên làm bài không bị ảnh hưởng.</div>
<?php require ROOT . '/app/views/admin/_bottom.php';
