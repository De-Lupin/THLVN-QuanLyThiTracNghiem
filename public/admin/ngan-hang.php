<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
if (is_post()) {
    csrf_verify(); $id = (int)post('id'); $c = fetch_one('SELECT * FROM cau_hoi WHERE id = ?', [$id]);
    if ($c && in_array(post('act'), ['an', 'bat_lai'], true)) {
        q('UPDATE cau_hoi SET trang_thai = ? WHERE id = ?', [post('act') === 'an' ? 'da_an' : 'dang_dung', $id]);
        log_action(post('act') === 'an' ? 'Ẩn câu hỏi' : 'Bật lại câu hỏi', $c['ma']); flash('ok', (post('act') === 'an' ? 'Đã ẩn câu ' : 'Đã bật lại câu ') . $c['ma'] . '.');
    }
    $back = post('back'); redirect(safe_next($back) ?: 'admin/ngan-hang.php');
}
$RS = "(c.muc_do = 'nhan_biet' AND c.so_luot_tra_loi >= 10 AND c.so_luot_dung / c.so_luot_tra_loi < 0.3)";   // cần rà soát (SR-3.5)
$st = fetch_one("SELECT COUNT(*) tong, SUM(trang_thai='dang_dung') dung, SUM(trang_thai='da_an') an, SUM($RS) rs FROM cau_hoi c");
$w = []; $p = [];
if ($v = get('q')) { $w[] = '(c.ma LIKE ? OR c.noi_dung LIKE ?)'; array_push($p, like($v), like($v)); }
if ($v = get('hoc_phan')) { $w[] = 'c.hoc_phan_id = ?'; $p[] = (int)$v; }
if (($v = get('muc_do')) && isset(MUC_DO[$v])) { $w[] = 'c.muc_do = ?'; $p[] = $v; }
$TT = ['dang_dung' => 'Đang dùng', 'da_an' => 'Đã ẩn', 'can_ra_soat' => 'Cần rà soát'];
if ($v = get('trang_thai')) { if ($v === 'can_ra_soat') $w[] = $RS; elseif (isset($TT[$v])) { $w[] = 'c.trang_thai = ?'; $p[] = $v; } }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$pg = paginate((int)fetch_val("SELECT COUNT(*) FROM cau_hoi c $where", $p));
$rows = fetch_all("SELECT c.*, hp.ten AS mon, gv.ho_ten AS gv, ($RS) AS rs FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id LEFT JOIN users gv ON gv.id = c.giang_vien_id $where ORDER BY c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$apage = 'bank'; $atitle = 'Ngân hàng câu hỏi toàn hệ thống'; $asub = 'Giám sát chất lượng và số lượng câu hỏi của tất cả học phần';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="grid g4">
  <div class="card stat"><div class="lbl">Tổng câu hỏi</div><div class="val" style="color:var(--purple)"><?= (int)$st['tong'] ?></div></div>
  <div class="card stat"><div class="lbl">Đang dùng</div><div class="val" style="color:var(--green)"><?= (int)$st['dung'] ?></div></div>
  <div class="card stat"><div class="lbl">Đã ẩn</div><div class="val" style="color:#777"><?= (int)$st['an'] ?></div></div>
  <div class="card stat"><div class="lbl">Cần rà soát</div><div class="val" style="color:var(--orange)"><?= (int)$st['rs'] ?></div></div>
</div>
<form class="panel filters" method="get" style="margin-top:18px">
  <input type="text" name="q" class="grow" placeholder="Nhập mã hoặc nội dung câu hỏi..." value="<?= old('q') ?>">
  <?= select_html('hoc_phan', opts_from_rows(fetch_all('SELECT id, ten FROM hoc_phan ORDER BY ten')), get('hoc_phan'), 'Tất cả học phần') ?>
  <?= select_html('muc_do', MUC_DO, get('muc_do'), 'Mức độ: Tất cả') ?>
  <?= select_html('trang_thai', $TT, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <button class="btn btn-dark">Lọc</button>
</form>
<div class="panel"><div class="tbl-wrap">
<?php if ($rows): ?><table class="tbl"><thead><tr><th>Mã</th><th>Nội dung câu hỏi</th><th>Học phần</th><th>Mức độ</th><th>GV phụ trách</th><th>Tỷ lệ đúng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($rows as $c): $ty = $c['so_luot_tra_loi'] > 0 ? round(100 * $c['so_luot_dung'] / $c['so_luot_tra_loi']) . '%' : '—';
  [$tt, $col] = $c['trang_thai'] === 'da_an' ? ['Đã ẩn', 'gray'] : ($c['rs'] ? ['Cần rà soát', 'orange'] : ['Đang dùng', 'green']); ?>
<tr><td><?= e($c['ma']) ?></td><td><?= e(mb_strimwidth($c['noi_dung'], 0, 70, '…')) ?></td><td><?= e($c['mon']) ?></td><td><?= e(MUC_DO[$c['muc_do']]) ?></td><td><?= e($c['gv']) ?></td><td><?= e($ty) ?></td><td><?= badge($tt, $col) ?></td>
<td class="act"><a href="<?= e(url('admin/cau-hoi-chi-tiet.php?id=' . $c['id'])) ?>">Chi tiết</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>"><input type="hidden" name="act" value="<?= $c['trang_thai'] === 'da_an' ? 'bat_lai' : 'an' ?>"><button class="link-btn"><?= $c['trang_thai'] === 'da_an' ? 'Bật lại' : 'Ẩn' ?></button></form></td></tr>
<?php endforeach; ?></tbody></table><?php else: ?><div class="empty">Không có câu hỏi nào phù hợp.</div><?php endif; ?></div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'câu hỏi')) ?></span><?= pager_html($pg) ?></div></div>
<div class="muted small">Quy tắc: Admin chỉ xem, ẩn hoặc bật lại câu hỏi; nội dung do giảng viên phụ trách chỉnh sửa. Câu đã dùng trong đề không được xóa. “Cần rà soát”: câu Nhận biết có từ 10 lượt trả lời trở lên mà dưới 30% trả lời đúng.</div>
<?php require ROOT . '/app/views/admin/_bottom.php';
