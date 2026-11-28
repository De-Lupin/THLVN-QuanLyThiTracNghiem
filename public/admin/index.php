<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
$hks = hoc_ky_options();
$hk = (int)get('hk', (string)(fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1 LIMIT 1') ?: ($hks[0]['id'] ?? 0)));
$tongUser = (int)fetch_val('SELECT COUNT(*) FROM users');
$dangDienRa = (int)fetch_val("SELECT COUNT(*) FROM ky_thi k WHERE k.hoc_ky_id = ? AND k.trang_thai = 'da_duyet' AND EXISTS (SELECT 1 FROM ca_thi c WHERE c.ky_thi_id = k.id AND NOW() BETWEEN TIMESTAMP(c.ngay,c.gio_mo) AND TIMESTAMP(c.ngay,c.gio_dong))", [$hk]);
$caHomNay = (int)fetch_val('SELECT COUNT(*) FROM ca_thi c JOIN ky_thi k ON k.id = c.ky_thi_id WHERE c.ngay = CURDATE() AND k.hoc_ky_id = ?', [$hk]);
$dangLam = (int)fetch_val('SELECT COUNT(*) FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id WHERE l.nop_luc IS NULL AND k.hoc_ky_id = ?', [$hk]);
// 8 tuần gần nhất
$tuan = []; $monday = strtotime('monday this week');
for ($i = 7; $i >= 0; $i--) $tuan[date('Y-m-d', strtotime("-$i week", $monday))] = 0;
foreach (fetch_all('SELECT DATE_SUB(DATE(l.bat_dau), INTERVAL WEEKDAY(l.bat_dau) DAY) AS t, COUNT(*) AS n FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id WHERE k.hoc_ky_id = ? GROUP BY t', [$hk]) as $r)
    if (isset($tuan[$r['t']])) $tuan[$r['t']] = (int)$r['n'];
$gan = fetch_all('SELECT n.*, u.ho_ten, u.vai_tro FROM nhat_ky n LEFT JOIN users u ON u.id = n.user_id ORDER BY n.id DESC LIMIT 5');
$apage = 'dash'; $atitle = 'Dashboard quản trị'; $asub = 'Tổng quan hoạt động toàn hệ thống thi trắc nghiệm';
$atools = '<form method="get">' . select_html('hk', opts_from_rows($hks), (string)$hk) . ' <button class="btn btn-sm btn-dark">Xem</button></form>';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="grid g4">
  <div class="card stat"><div class="lbl">Tổng người dùng</div><div class="val" style="color:var(--purple)"><?= number_format($tongUser, 0, ',', '.') ?></div></div>
  <div class="card stat"><div class="lbl">Kỳ thi đang diễn ra</div><div class="val" style="color:var(--green)"><?= $dangDienRa ?></div></div>
  <div class="card stat"><div class="lbl">Ca thi hôm nay</div><div class="val" style="color:var(--blue)"><?= $caHomNay ?></div></div>
  <div class="card stat"><div class="lbl">SV đang làm bài</div><div class="val" style="color:var(--orange)"><?= $dangLam ?></div></div>
</div>
<div class="grid" style="grid-template-columns:3fr 2fr;margin-top:18px">
  <div class="card"><h3>Số lượt thi theo tuần</h3><?= svg_bars(array_map(fn($d) => date('d/m', strtotime($d)), array_keys($tuan)), array_values($tuan)) ?></div>
  <div class="card"><h3>Cảnh báo hệ thống</h3>
    <?php $al = admin_alerts(); if ($al): foreach (array_slice($al, 0, 8) as [$c, $t, $l]): ?>
      <div style="padding:7px 0;border-bottom:1px solid #eee"><a href="<?= e(url('admin/' . $l)) ?>" style="color:var(--<?= e($c) ?>)">● <?= e($t) ?></a></div>
    <?php endforeach; else: ?><?= empty_box(160) ?><?php endif; ?></div>
</div>
<div class="card" style="margin-top:18px"><div class="bar" style="margin:0 0 8px"><h3 style="margin:0">Hoạt động gần đây</h3><a href="<?= e(url('admin/nhat-ky.php')) ?>">Xem nhật ký ›</a></div>
<?php if ($gan): ?><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($gan as $g): ?><tr><td><?= e(fmt_dt($g['created_at'], 'd/m/Y H:i')) ?></td><td><?= e($g['ho_ten'] ?? 'Hệ thống') ?><?= $g['vai_tro'] ? ' <span class="muted small">(' . e(VAI_TRO[$g['vai_tro']]) . ')</span>' : '' ?></td><td><?= e($g['hanh_dong']) ?><?= $g['doi_tuong'] ? ' – ' . e($g['doi_tuong']) : '' ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><?= empty_box(100) ?><?php endif; ?></div>
<?php require ROOT . '/app/views/admin/_bottom.php';
