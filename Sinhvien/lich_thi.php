<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$hien_thi = $_GET['hien_thi'] ?? 'tat_ca';   // tat_ca, sap_toi, hoan_thanh
$ten_phan_loai = ['hoan_thanh' => 'Đã hoàn thành', 'den_gio' => 'Đến giờ thi', 'sap_toi' => 'Sắp tới', 'da_ket_thuc' => 'Đã kết thúc'];

$danh_sach = [];
foreach (lay_tat_ca_ky_thi_cua_sinh_vien($ket_noi, $sinh_vien['ma']) as $ky_thi) {
    $ky_thi['phan_loai'] = phan_loai_ky_thi_cua_sinh_vien($ky_thi);
    if ($hien_thi === 'sap_toi' && !in_array($ky_thi['phan_loai'], ['sap_toi', 'den_gio'], true)) { continue; }
    if ($hien_thi === 'hoan_thanh' && $ky_thi['phan_loai'] !== 'hoan_thanh') { continue; }
    $danh_sach[] = $ky_thi;
}

$tieu_de_trang = 'Lịch thi';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Lịch thi</h2>
<p>
    <a href="lich_thi.php">Tất cả</a> |
    <a href="lich_thi.php?hien_thi=sap_toi">Sắp tới</a> |
    <a href="lich_thi.php?hien_thi=hoan_thanh">Đã hoàn thành</a>
</p>
<table class="bang">
<tr><th>Kỳ thi</th><th>Loại</th><th>Tổ chức</th><th>Giờ bắt đầu</th><th>Thời gian</th><th>Trạng thái</th><th>Thao tác</th></tr>
<?php foreach ($danh_sach as $ky_thi): ?>
<tr>
    <td><?= lam_sach($ky_thi['ten_ky_thi']) ?></td>
    <td><?= ten_loai_ky_thi($ky_thi['loai_ky_thi']) ?></td>
    <td><?= ten_don_vi_to_chuc($ky_thi['don_vi_to_chuc']) ?></td>
    <td><?= dinh_dang_thoi_gian($ky_thi['gio_bat_dau']) ?></td>
    <td><?= $ky_thi['thoi_gian_phut'] ?> phút</td>
    <td><?= $ten_phan_loai[$ky_thi['phan_loai']] ?></td>
    <td>
        <?php if ($ky_thi['phan_loai'] === 'hoan_thanh'): ?>
            <a href="ket_qua.php?ma_ky_thi=<?= $ky_thi['ma'] ?>">Xem kết quả</a>
        <?php elseif ($ky_thi['phan_loai'] === 'den_gio' || $ky_thi['phan_loai'] === 'sap_toi'): ?>
            <a href="luu_y_quan_trong.php?ma_ky_thi=<?= $ky_thi['ma'] ?>">Vào phòng thi</a>
        <?php else: ?>---<?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
<?php if (!$danh_sach): ?><tr><td colspan="7">Không có kỳ thi nào.</td></tr><?php endif; ?>
</table>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
