<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
$q = get('q'); $u = $k = $c = [];
if ($q !== '') {
    $l = like($q);
    $u = fetch_all('SELECT id, ma_dinh_danh, ho_ten, vai_tro FROM users WHERE ho_ten LIKE ? OR ma_dinh_danh LIKE ? OR email LIKE ? LIMIT 8', [$l, $l, $l]);
    $k = fetch_all('SELECT id, ma, ten FROM ky_thi WHERE ma LIKE ? OR ten LIKE ? LIMIT 8', [$l, $l]);
    $c = fetch_all('SELECT id, ma, noi_dung FROM cau_hoi WHERE ma LIKE ? OR noi_dung LIKE ? LIMIT 8', [$l, $l]);
}
$apage = ''; $atitle = 'Kết quả tìm kiếm'; $asub = $q !== '' ? 'Từ khóa: ' . $q : 'Nhập từ khóa ở ô tìm kiếm phía trên';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="grid g3">
<div class="panel"><h3>Người dùng (<?= count($u) ?>)</h3><?php foreach ($u as $r): ?><div><a href="<?= e(url('admin/nguoi-dung.php?q=' . urlencode($r['ma_dinh_danh']))) ?>"><?= e($r['ma_dinh_danh']) ?> – <?= e($r['ho_ten']) ?></a> <span class="muted small">(<?= e(VAI_TRO[$r['vai_tro']]) ?>)</span></div><?php endforeach; if (!$u) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
<div class="panel"><h3>Kỳ thi (<?= count($k) ?>)</h3><?php foreach ($k as $r): ?><div><a href="<?= e(url('admin/ky-thi-chi-tiet.php?id=' . $r['id'])) ?>"><?= e($r['ma']) ?> – <?= e($r['ten']) ?></a></div><?php endforeach; if (!$k) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
<div class="panel"><h3>Câu hỏi (<?= count($c) ?>)</h3><?php foreach ($c as $r): ?><div><a href="<?= e(url('admin/cau-hoi-chi-tiet.php?id=' . $r['id'])) ?>"><?= e($r['ma']) ?> – <?= e(mb_strimwidth($r['noi_dung'], 0, 50, '…')) ?></a></div><?php endforeach; if (!$c) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
</div>
<?php require ROOT . '/app/views/admin/_bottom.php';
