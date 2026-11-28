<?php
require_once __DIR__ . '/../../app/bootstrap.php'; $me = require_role('admin');
$hks = hoc_ky_options();
$hk = (int)get('hk', (string)(fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1 LIMIT 1') ?: 0)); $khoa = (int)get('khoa');
$LOAI = ['tong_hop' => 'Tổng hợp', 'theo_khoa' => 'Theo khoa', 'pho_diem' => 'Phổ điểm & xu hướng']; $loai = isset($LOAI[get('loai')]) ? get('loai') : 'tong_hop';

$w = ['l.nop_luc IS NOT NULL']; $p = [];
if ($hk) { $w[] = 'k.hoc_ky_id = ?'; $p[] = $hk; }
if ($khoa) { $w[] = 'hp.khoa_id = ?'; $p[] = $khoa; }
$base = 'FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id WHERE ' . implode(' AND ', $w);
$tong = fetch_one("SELECT COUNT(*) luot, AVG(l.diem) tb, SUM(l.diem >= 5) dat, SUM(l.diem < 5) d1, SUM(l.diem >= 5 AND l.diem < 7) d2, SUM(l.diem >= 7 AND l.diem < 9) d3, SUM(l.diem >= 9) d4 $base", $p);
$suco = (int)fetch_val('SELECT COUNT(*) FROM su_co s JOIN ca_thi c ON c.id = s.ca_thi_id JOIN ky_thi k ON k.id = c.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id WHERE 1=1' . ($hk ? ' AND k.hoc_ky_id = ' . $hk : '') . ($khoa ? ' AND hp.khoa_id = ' . $khoa : ''));
$tuan = []; $monday = strtotime('monday this week'); for ($i = 7; $i >= 0; $i--) $tuan[date('Y-m-d', strtotime("-$i week", $monday))] = 0;
foreach (fetch_all("SELECT DATE_SUB(DATE(l.nop_luc), INTERVAL WEEKDAY(l.nop_luc) DAY) t, COUNT(*) n $base GROUP BY t", $p) as $r) if (isset($tuan[$r['t']])) $tuan[$r['t']] = (int)$r['n'];

$on = $hk ? ' AND k.hoc_ky_id = ' . $hk : '';
$theoKhoa = fetch_all("SELECT kh.ten, COUNT(DISTINCT k.id) ky_thi, COUNT(l.id) luot, AVG(l.diem) tb, SUM(l.diem >= 5) dat
  FROM khoa kh LEFT JOIN hoc_phan hp ON hp.khoa_id = kh.id LEFT JOIN ky_thi k ON k.hoc_phan_id = hp.id $on LEFT JOIN luot_thi l ON l.ky_thi_id = k.id AND l.nop_luc IS NOT NULL
  " . ($khoa ? 'WHERE kh.id = ' . $khoa : '') . ' GROUP BY kh.id ORDER BY kh.ten');
$luot = (int)$tong['luot']; $tb = $luot ? number_format((float)$tong['tb'], 1, ',', '') : '—'; $dat = $luot ? round(100 * $tong['dat'] / $luot) . '%' : '—';

if (get('xuat') === 'excel') {
    log_action('Xuất báo cáo (Excel)', 'Thống kê & báo cáo');
    $rows = [['TỔNG HỢP', '', '', '', ''], ['Lượt thi', $luot], ['Điểm TB', $tb], ['Tỷ lệ đạt', $dat], ['Sự cố đã xử lý', $suco], [], ['Khoa', 'Số kỳ thi', 'Lượt thi', 'Điểm TB', 'Tỷ lệ đạt']];
    foreach ($theoKhoa as $r) $rows[] = [$r['ten'], $r['ky_thi'], $r['luot'], $r['luot'] ? number_format((float)$r['tb'], 1, ',', '') : '', $r['luot'] ? round(100 * $r['dat'] / $r['luot']) . '%' : ''];
    csv_download('bao-cao-thong-ke-' . date('Ymd') . '.csv', [], $rows);
}
$printMode = get('in') === '1'; if ($printMode) log_action('Xuất báo cáo (PDF/in)', 'Thống kê & báo cáo');
$apage = 'report'; $atitle = 'Thống kê & báo cáo'; $asub = 'Báo cáo tổng hợp toàn trường theo học kỳ, khoa và loại báo cáo';
require ROOT . '/app/views/admin/_top.php'; ?>
<form class="panel filters no-print" method="get">
  <?= select_html('hk', opts_from_rows($hks), (string)$hk, 'Tất cả học kỳ') ?>
  <?= select_html('khoa', opts_from_rows(khoa_options()), (string)$khoa, 'Tất cả khoa') ?>
  <?= select_html('loai', $LOAI, $loai) ?>
  <button class="btn btn-dark">Xem</button>
  <a class="btn" href="<?= e(url('admin/thong-ke.php' . qs(['xuat' => 'excel']))) ?>">Xuất Excel</a>
  <a class="btn" target="_blank" href="<?= e(url('admin/thong-ke.php' . qs(['in' => '1']))) ?>">Xuất PDF</a>
</form>
<?php if ($loai === 'tong_hop'): ?>
<div class="grid g4">
  <div class="card stat"><div class="lbl">Lượt thi</div><div class="val" style="color:var(--purple)"><?= number_format($luot, 0, ',', '.') ?></div></div>
  <div class="card stat"><div class="lbl">Điểm trung bình toàn trường</div><div class="val" style="color:var(--blue)"><?= e($tb) ?></div></div>
  <div class="card stat"><div class="lbl">Tỷ lệ đạt (≥ 5,0)</div><div class="val" style="color:var(--green)"><?= e($dat) ?></div></div>
  <div class="card stat"><div class="lbl">Sự cố đã xử lý</div><div class="val" style="color:var(--orange)"><?= $suco ?></div></div>
</div><?php endif; ?>
<?php if ($loai !== 'theo_khoa'): ?>
<div class="grid g2" style="margin-top:18px">
  <div class="card"><h3>Phổ điểm toàn trường</h3><?= svg_bars(['Dưới 5', '5 – 6,9', '7 – 8,9', '9 – 10'], [(int)$tong['d1'], (int)$tong['d2'], (int)$tong['d3'], (int)$tong['d4']]) ?></div>
  <div class="card"><h3>Số lượt thi theo tuần</h3><?= svg_line(array_map(fn($d) => date('d/m', strtotime($d)), array_keys($tuan)), array_values($tuan)) ?></div>
</div><?php endif; ?>
<?php if ($loai !== 'pho_diem'): ?>
<div class="card" style="margin-top:18px"><h3>Thống kê theo khoa</h3>
<?php if (array_sum(array_column($theoKhoa, 'luot')) + array_sum(array_column($theoKhoa, 'ky_thi')) > 0): ?>
<table class="tbl"><thead><tr><th>Khoa</th><th>Số kỳ thi</th><th>Lượt thi</th><th>Điểm TB</th><th>Tỷ lệ đạt</th></tr></thead><tbody>
<?php foreach ($theoKhoa as $r): ?><tr><td><?= e($r['ten']) ?></td><td><?= (int)$r['ky_thi'] ?></td><td><?= (int)$r['luot'] ?></td><td><?= $r['luot'] ? e(number_format((float)$r['tb'], 1, ',', '')) : '—' ?></td><td><?= $r['luot'] ? round(100 * $r['dat'] / $r['luot']) . '%' : '—' ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><?= empty_box(120) ?><?php endif; ?></div><?php endif; ?>
<?php require ROOT . '/app/views/admin/_bottom.php';
