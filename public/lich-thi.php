<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Lịch thi'; $nav = 'lich';
$w = ["k.trang_thai = 'da_duyet'"]; $p = [];
if ($v = get('q')) { $w[] = '(k.ten LIKE ? OR hp.ten LIKE ?)'; $p[] = "%$v%"; $p[] = "%$v%"; }
if ($v = get('khoa')) { $w[] = 'hp.khoa_id = ?'; $p[] = (int)$v; }
if (($v = get('nhom')) && isset(NHOM_KY_THI[$v])) { $w[] = 'k.nhom = ?'; $p[] = $v; }
if ($v = get('hoc_ky')) { $w[] = 'k.hoc_ky_id = ?'; $p[] = (int)$v; }
$where = 'WHERE ' . implode(' AND ', $w);
$total = (int)fetch_val("SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id $where", $p);
$pg = paginate($total);
$rows = fetch_all(ky_thi_sql() . " $where ORDER BY bat_dau IS NULL, bat_dau DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
require ROOT . '/app/views/header.php'; ?>
<h1>Lịch thi</h1>
<form class="filters card" method="get" style="margin-bottom:16px">
  <input type="text" name="q" class="grow" placeholder="Tên kỳ thi hoặc môn thi..." value="<?= old('q') ?>">
  <?= select_html('khoa', opts_from_rows(khoa_options()), get('khoa'), 'Tất cả khoa') ?>
  <?= select_html('nhom', NHOM_KY_THI, get('nhom'), 'Tất cả loại') ?>
  <?= select_html('hoc_ky', opts_from_rows(hoc_ky_options()), get('hoc_ky'), 'Tất cả học kỳ') ?>
  <button class="btn btn-dark">Lọc</button>
</form>
<div class="card tbl-wrap">
<?php if ($rows): ?>
<table class="tbl"><thead><tr><th>Kỳ thi</th><th>Môn thi</th><th>Khoa</th><th>Học kỳ</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $k): [$st, $col] = ky_thi_status($k); ?>
<tr><td><b><?= e($k['ten']) ?></b><br><span class="muted small"><?= e(NHOM_KY_THI[$k['nhom']]) ?></span></td><td><?= e($k['mon']) ?></td><td><?= e($k['khoa']) ?></td><td><?= e($k['hoc_ky']) ?></td>
<td><?= e(fmt_dt($k['bat_dau'], 'd/m/Y')) ?><br><span class="muted small"><?= (int)$k['thoi_luong'] ?> phút · <?= (int)$k['so_cau'] ?> câu</span></td><td><?= badge($st, $col) ?></td>
<td><a href="<?= e(url('ky-thi.php?id=' . $k['id'])) ?>">Chi tiết</a></td></tr>
<?php endforeach; ?></tbody></table>
<?php else: ?><div class="empty">Không có kỳ thi nào phù hợp.</div><?php endif; ?>
</div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'kỳ thi')) ?></span><?= pager_html($pg) ?></div>
<?php require ROOT . '/app/views/footer.php';
