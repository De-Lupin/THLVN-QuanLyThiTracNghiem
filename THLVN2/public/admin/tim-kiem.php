<?php
// Tìm kiếm chung (ô tìm kiếm ở thanh trên): người dùng, kỳ thi, câu hỏi
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

$tuKhoa = get('q');
$dsUser = $dsKyThi = $dsCau = [];
if ($tuKhoa !== '') {
    $l = like($tuKhoa);
    // Trưởng khoa: chỉ tìm trong khoa mình (người dùng cùng khoa, không gồm Admin/Trưởng khoa; kỳ thi và câu hỏi của khoa)
    $thamK = $khoaTK !== null ? [$khoaTK] : [];
    $dsUser = fetch_all("SELECT id, ma_dinh_danh, ho_ten, vai_tro FROM users WHERE (ho_ten LIKE ? OR ma_dinh_danh LIKE ? OR email LIKE ?)"
        . ($khoaTK !== null ? " AND khoa_id = ? AND vai_tro IN ('sinh_vien','giang_vien','can_bo')" : '') . ' LIMIT 8', array_merge([$l, $l, $l], $thamK));
    $dsKyThi = fetch_all('SELECT k.id, k.ma, k.ten FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id WHERE (k.ma LIKE ? OR k.ten LIKE ?)'
        . ($khoaTK !== null ? ' AND hp.khoa_id = ?' : '') . ' LIMIT 8', array_merge([$l, $l], $thamK));
    $dsCau = fetch_all('SELECT c.id, c.ma, c.noi_dung FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id WHERE (c.ma LIKE ? OR c.noi_dung LIKE ?)'
        . ($khoaTK !== null ? ' AND hp.khoa_id = ?' : '') . ' LIMIT 8', array_merge([$l, $l], $thamK));
}

$apage = '';
$atitle = 'Kết quả tìm kiếm';
$asub = $tuKhoa !== '' ? 'Từ khóa: ' . $tuKhoa : 'Nhập từ khóa ở ô tìm kiếm phía trên';
require ROOT . '/app/views/admin_top.php'; ?>
<div class="grid g3">
  <div class="panel"><h3>Người dùng (<?= count($dsUser) ?>)</h3>
    <?php foreach ($dsUser as $r): ?>
      <div><a href="<?= e(url('admin/nguoi-dung.php?q=' . urlencode($r['ma_dinh_danh']))) ?>"><?= e($r['ma_dinh_danh']) ?> – <?= e($r['ho_ten']) ?></a> <span class="muted small">(<?= e(VAI_TRO[$r['vai_tro']]) ?>)</span></div>
    <?php endforeach; if (!$dsUser) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
  <div class="panel"><h3>Kỳ thi (<?= count($dsKyThi) ?>)</h3>
    <?php foreach ($dsKyThi as $r): ?>
      <div><a href="<?= e(url('admin/ky-thi-chi-tiet.php?id=' . $r['id'])) ?>"><?= e($r['ma']) ?> – <?= e($r['ten']) ?></a></div>
    <?php endforeach; if (!$dsKyThi) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
  <div class="panel"><h3>Câu hỏi (<?= count($dsCau) ?>)</h3>
    <?php foreach ($dsCau as $r): ?>
      <div><a href="<?= e(url('admin/cau-hoi-chi-tiet.php?id=' . $r['id'])) ?>"><?= e($r['ma']) ?> – <?= e(mb_strimwidth($r['noi_dung'], 0, 50, '…')) ?></a></div>
    <?php endforeach; if (!$dsCau) echo '<span class="muted">Không có kết quả.</span>'; ?></div>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';
