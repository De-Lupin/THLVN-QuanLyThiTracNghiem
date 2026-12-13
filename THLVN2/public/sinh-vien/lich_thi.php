<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];

$hien_thi = $_GET['hien_thi'] ?? 'tat_ca';
$ten_phan_loai = ['hoan_thanh' => 'Đã hoàn thành', 'den_gio' => 'Đến giờ thi', 'sap_toi' => 'Sắp tới', 'da_ket_thuc' => 'Đã kết thúc'];

$danh_sach = [];
foreach (sv_tat_ca_ky_thi($sv_id) as $kt) {
    $kt['phan_loai'] = sv_phan_loai_ky_thi($kt);
    if ($hien_thi === 'sap_toi' && !in_array($kt['phan_loai'], ['sap_toi', 'den_gio'], true)) { continue; }
    if ($hien_thi === 'hoan_thanh' && $kt['phan_loai'] !== 'hoan_thanh') { continue; }
    $danh_sach[] = $kt;
}

$tieu_de_trang = 'Lịch thi';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Lịch thi</h2>
<p>
    <a href="lich_thi.php">Tất cả</a> |
    <a href="lich_thi.php?hien_thi=sap_toi">Sắp tới</a> |
    <a href="lich_thi.php?hien_thi=hoan_thanh">Đã hoàn thành</a>
</p>
<table class="bang">
<tr><th>Kỳ thi</th><th>Môn</th><th>Nhóm</th><th>Giờ bắt đầu</th><th>Thời gian</th><th>Trạng thái</th><th>Thao tác</th></tr>
<?php foreach ($danh_sach as $kt): ?>
<tr>
    <td><?= e($kt['ten']) ?></td>
    <td><?= e($kt['ten_mon'] ?? '—') ?></td>
    <td><?= e(sv_ten_nhom_ky_thi($kt['nhom'])) ?></td>
    <td><?= e(sv_dinh_dang_thoi_gian($kt['gio_bat_dau'])) ?></td>
    <td><?= (int)$kt['thoi_luong'] ?> phút</td>
    <td><?= e($ten_phan_loai[$kt['phan_loai']]) ?></td>
    <td>
        <?php if ($kt['phan_loai'] === 'hoan_thanh'): ?>
            <a href="ket_qua.php?ma_ky_thi=<?= (int)$kt['id'] ?>">Xem kết quả</a>
        <?php elseif ($kt['phan_loai'] === 'den_gio' || $kt['phan_loai'] === 'sap_toi'): ?>
            <a href="luu_y_quan_trong.php?ma_ky_thi=<?= (int)$kt['id'] ?>">Vào phòng thi</a>
        <?php else: ?>---<?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
<?php if (!$danh_sach): ?><tr><td colspan="7">Không có kỳ thi nào.</td></tr><?php endif; ?>
</table>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
