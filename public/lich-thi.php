<?php
// Lịch thi đầy đủ (từ liên kết "Xem tất cả các kỳ thi") — có lọc và phân trang
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Lịch thi';
$nav = 'lich';

// Gom điều kiện lọc: chỉ kỳ thi đã duyệt + các ô người dùng chọn
$loc = new BoLoc();
$loc->themCoDinh("k.trang_thai = 'da_duyet'");
$loc->timKiem('(k.ten LIKE ? OR hp.ten LIKE ?)', get('q'), 2);
$loc->them('hp.khoa_id = ?', get('khoa'));
$loc->them('k.nhom = ?', get('nhom'));
$loc->them('k.hoc_ky_id = ?', get('hoc_ky'));

$tong = (int)fetch_val('SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id ' . $loc->where(), $loc->thamSo);
$pg = paginate($tong);
$dsKyThi = fetch_all(ky_thi_sql() . ' ' . $loc->where() . " ORDER BY bat_dau IS NULL, bat_dau DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $loc->thamSo);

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
<?php if ($dsKyThi): ?>
  <table class="tbl">
    <thead><tr><th>Kỳ thi</th><th>Môn thi</th><th>Khoa</th><th>Học kỳ</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($dsKyThi as $k): [$nhanTT, $mauTT] = ky_thi_status($k); ?>
      <tr>
        <td><b><?= e($k['ten']) ?></b><br><span class="muted small"><?= e(NHOM_KY_THI[$k['nhom']]) ?></span></td>
        <td><?= e($k['mon']) ?></td>
        <td><?= e($k['khoa']) ?></td>
        <td><?= e($k['hoc_ky']) ?></td>
        <td><?= e(fmt_dt($k['bat_dau'], 'd/m/Y')) ?><br><span class="muted small"><?= (int)$k['thoi_luong'] ?> phút · <?= (int)$k['so_cau'] ?> câu</span></td>
        <td><?= badge($nhanTT, $mauTT) ?></td>
        <td><a href="<?= e(url('ky-thi.php?id=' . $k['id'])) ?>">Chi tiết</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <div class="empty">Không có kỳ thi nào phù hợp.</div>
<?php endif; ?>
</div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'kỳ thi')) ?></span><?= pager_html($pg) ?></div>

<?php require ROOT . '/app/views/footer.php';
