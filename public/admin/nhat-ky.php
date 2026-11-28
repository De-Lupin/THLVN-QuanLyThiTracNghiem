<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
$w = []; $p = [];
if ($v = get('nguoi')) { $w[] = '(u.ho_ten LIKE ? OR u.ma_dinh_danh LIKE ?)'; array_push($p, like($v), like($v)); }
if ($v = get('hanh_dong')) { $w[] = 'n.hanh_dong = ?'; $p[] = $v; }
if (($v = get('tu')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $w[] = 'n.created_at >= ?'; $p[] = $v . ' 00:00:00'; }
if (($v = get('den')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $w[] = 'n.created_at <= ?'; $p[] = $v . ' 23:59:59'; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$from = "FROM nhat_ky n LEFT JOIN users u ON u.id = n.user_id $where";
if (get('xuat') === 'csv') {
    $rs = fetch_all("SELECT n.created_at, u.ho_ten, u.ma_dinh_danh, u.vai_tro, n.hanh_dong, n.doi_tuong, n.ip $from ORDER BY n.id DESC LIMIT 5000", $p);
    log_action('Xuất nhật ký', count($rs) . ' dòng');
    csv_download('nhat-ky-' . date('Ymd') . '.csv', ['Thời điểm', 'Người thực hiện', 'Mã', 'Vai trò', 'Thao tác', 'Đối tượng', 'IP'],
        array_map(fn($r) => [$r['created_at'], $r['ho_ten'] ?? 'Hệ thống', $r['ma_dinh_danh'], $r['vai_tro'] ? VAI_TRO[$r['vai_tro']] : '', $r['hanh_dong'], $r['doi_tuong'], $r['ip']], $rs));
}
$pg = paginate((int)fetch_val("SELECT COUNT(*) $from", $p), 15);
$rows = fetch_all("SELECT n.*, u.ho_ten, u.ma_dinh_danh, u.vai_tro $from ORDER BY n.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
$acts = array_column(fetch_all('SELECT DISTINCT hanh_dong FROM nhat_ky ORDER BY hanh_dong'), 'hanh_dong');
$apage = 'logs'; $atitle = 'Nhật ký hoạt động hệ thống'; $asub = 'Ghi lại các thao tác quan trọng để kiểm tra, giám sát và đối soát khiếu nại';
require ROOT . '/app/views/admin/_top.php'; ?>
<form class="panel filters" method="get">
  <input type="text" name="nguoi" placeholder="Người thực hiện..." value="<?= old('nguoi') ?>">
  <?= select_html('hanh_dong', array_combine($acts, $acts), get('hanh_dong'), 'Loại thao tác: Tất cả') ?>
  <input type="date" name="tu" value="<?= old('tu') ?>" title="Từ ngày"><input type="date" name="den" value="<?= old('den') ?>" title="Đến ngày">
  <button class="btn btn-dark">Lọc</button><a class="btn" href="<?= e(url('admin/nhat-ky.php' . qs(['xuat' => 'csv']))) ?>">Xuất nhật ký</a>
</form>
<div class="panel"><div class="tbl-wrap">
<?php if ($rows): ?><table class="tbl"><thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Vai trò</th><th>Thao tác</th><th>Đối tượng</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(fmt_dt($r['created_at'], 'd/m/Y H:i:s')) ?></td><td><?= e($r['ho_ten'] ?: ($r['ma_dinh_danh'] ?? 'Hệ thống')) ?></td><td><?= $r['vai_tro'] ? e(VAI_TRO[$r['vai_tro']]) : '—' ?></td><td><?= e($r['hanh_dong']) ?></td><td><?= e($r['doi_tuong']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><div class="empty">Không có dòng nhật ký nào.</div><?php endif; ?></div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'dòng nhật ký')) ?></span><?= pager_html($pg) ?></div></div>
<div class="muted small">Mỗi dòng gồm: người thực hiện, thao tác, thời điểm. Nhật ký chỉ xem, không sửa hoặc xóa được.</div>
<?php require ROOT . '/app/views/admin/_bottom.php';
