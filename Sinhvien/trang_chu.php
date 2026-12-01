<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');

// ----- Lấy dữ liệu -----
$cau_lenh = $ket_noi->prepare("SELECT * FROM nguoi_dung WHERE ma = ?");
$cau_lenh->execute([$sinh_vien['ma']]);
$ho_so = $cau_lenh->fetch();

$hoc_ky = lay_hoc_ky_hien_tai($ket_noi);

$cau_lenh = $ket_noi->prepare("SELECT COUNT(*) FROM sinh_vien_lop_hoc_phan WHERE ma_sinh_vien = ?");
$cau_lenh->execute([$sinh_vien['ma']]);
$so_lop_hoc_phan = (int)$cau_lenh->fetchColumn();

// Chia các kỳ thi của sinh viên thành 3 nhóm: đến giờ thi, sắp tới, đã hoàn thành
$ky_thi_den_gio = [];
$ky_thi_sap_toi = [];
$ky_thi_hoan_thanh = [];
foreach (lay_tat_ca_ky_thi_cua_sinh_vien($ket_noi, $sinh_vien['ma']) as $ky_thi) {
    $phan_loai = phan_loai_ky_thi_cua_sinh_vien($ky_thi);
    if ($phan_loai === 'den_gio')         { $ky_thi_den_gio[] = $ky_thi; }
    elseif ($phan_loai === 'sap_toi')     { $ky_thi_sap_toi[] = $ky_thi; }
    elseif ($phan_loai === 'hoan_thanh')  { $ky_thi_hoan_thanh[] = $ky_thi; }
}
$ky_thi_hoan_thanh = array_reverse($ky_thi_hoan_thanh);   // bài thi mới nhất lên đầu
$ky_thi_chinh = $ky_thi_den_gio[0] ?? null;               // kỳ thi hiển thị trong khung "Đã đến giờ thi"

$so_ket_qua_da_cong_bo = 0;
foreach ($ky_thi_hoan_thanh as $ky_thi) { if ($ky_thi['cong_bo_diem']) { $so_ket_qua_da_cong_bo++; } }

$ngay_cac_ky_thi_sap_toi = [];
foreach ($ky_thi_sap_toi as $ky_thi) { $ngay_cac_ky_thi_sap_toi[] = date('d/m', strtotime($ky_thi['gio_bat_dau'])); }
$ngay_cac_ky_thi_sap_toi = array_slice(array_unique($ngay_cac_ky_thi_sap_toi), 0, 2);

$danh_sach_thong_bao = lay_thong_bao_cua_sinh_vien($ket_noi, $sinh_vien['ma'], 3);

$tieu_de_trang = 'Trang chủ sinh viên';
require __DIR__ . '/chung/dau_trang.php';
?>

<!-- Lời chào -->
<table class="khung_banner"><tr>
    <td>
        KHÔNG GIAN SINH VIÊN
        <h2 style="color:#fff; margin:6px 0;">Xin chào, <?= lam_sach($ho_so['ho_ten']) ?>!</h2>
        <?php if ($so_lop_hoc_phan > 0): ?>
            Bạn đã được phân lớp học phần. Theo dõi lịch thi, kết quả và thông báo tại đây.
        <?php else: ?>
            Bạn chưa được phân lớp học phần. Vui lòng liên hệ nhà trường.
        <?php endif; ?>
    </td>
    <td align="right" valign="top"><span class="huy_hieu huy_hieu_xanh_duong">Đã đăng nhập - Sinh viên</span></td>
</tr></table>

<p class="chu_phu">
    <span class="ben_phai">Cập nhật lúc <?= date('H:i d/m/Y') ?></span>
    <?= $hoc_ky ? lam_sach($hoc_ky['ten_hoc_ky']) : 'Chưa có học kỳ đang hoạt động' ?>
</p>

<!-- Bốn ô thống kê -->
<table class="thong_ke"><tr>
    <td class="o_thong_ke">
        Lớp học phần
        <div class="so_lon"><?= $so_lop_hoc_phan ?></div>
        <span class="chu_phu">Đã được phân lớp</span>
    </td>
    <td class="o_thong_ke">
        Kỳ thi đến giờ
        <div class="so_lon"><?= count($ky_thi_den_gio) ?></div>
        <span class="chu_phu"><?= $ky_thi_chinh ? lam_sach($ky_thi_chinh['ten_ky_thi']) . ' - ' . khoang_gio_thi($ky_thi_chinh) : 'Chưa có kỳ thi đến giờ' ?></span>
    </td>
    <td class="o_thong_ke">
        Kỳ thi sắp tới
        <div class="so_lon"><?= count($ky_thi_sap_toi) ?></div>
        <span class="chu_phu"><?= $ngay_cac_ky_thi_sap_toi ? implode(' và ', $ngay_cac_ky_thi_sap_toi) : 'Chưa có lịch thi mới' ?></span>
    </td>
    <td class="o_thong_ke">
        Bài thi đã hoàn thành
        <div class="so_lon"><?= count($ky_thi_hoan_thanh) ?></div>
        <span class="chu_phu"><?= $so_ket_qua_da_cong_bo ?> kết quả đã công bố</span>
    </td>
</tr></table>

<!-- Hàng giữa: bên trái là kỳ thi, bên phải là hồ sơ -->
<table class="bo_cuc"><tr>
<td class="cot_trai">

    <fieldset class="khung_nen_nhat">
        <legend>Đã đến giờ thi</legend>
        <?php if ($ky_thi_chinh):
            $da_bat_dau_lam = !empty($ky_thi_chinh['gio_bat_dau_lam']);
            $duoc_vao_phong = $da_bat_dau_lam || duoc_phep_vao_thi($ky_thi_chinh);
        ?>
            <span class="ben_phai huy_hieu <?= $duoc_vao_phong ? 'huy_hieu_xanh_la' : 'huy_hieu_cam' ?>">
                <?= $duoc_vao_phong ? 'Có thể vào phòng' : 'Kỳ thi đã đóng' ?>
            </span>
            <h3 style="margin:4px 0;"><?= lam_sach($ky_thi_chinh['ten_ky_thi']) ?></h3>
            <p>
                <span class="huy_hieu"><?= ten_loai_ky_thi($ky_thi_chinh['loai_ky_thi']) ?></span>
                <span class="huy_hieu"><?= ten_don_vi_to_chuc($ky_thi_chinh['don_vi_to_chuc']) ?></span>
            </p>
            <p class="chu_phu">
                Lớp học phần: <?= lam_sach($ky_thi_chinh['ten_lop_hoc_phan']) ?>
                <?php if ($ky_thi_chinh['don_vi_to_chuc'] === 'giao_vien'): ?> - Giảng viên: <?= lam_sach($ky_thi_chinh['ten_giao_vien']) ?><?php endif; ?><br>
                <?= dinh_dang_ngay($ky_thi_chinh['gio_bat_dau']) ?> - <?= khoang_gio_thi($ky_thi_chinh) ?> - <?= $ky_thi_chinh['thoi_gian_phut'] ?> phút - <?= $ky_thi_chinh['so_cau_hoi'] ?> câu<br>
                <?= lam_sach($ky_thi_chinh['ten_phong_thi']) ?> - <?= $da_bat_dau_lam ? 'Bạn đang làm bài.' : 'Bạn chưa bắt đầu làm bài.' ?>
            </p>
            <?php if ($duoc_vao_phong): ?>
                <a class="nut nut_chinh" href="<?= $da_bat_dau_lam ? 'lam_bai.php' : 'luu_y_quan_trong.php' ?>?ma_ky_thi=<?= $ky_thi_chinh['ma'] ?>">
                    <?= $da_bat_dau_lam ? 'Làm tiếp bài thi' : 'Vào phòng thi trực tuyến' ?>
                </a>
            <?php else: ?>
                <a class="nut" href="luu_y_quan_trong.php?ma_ky_thi=<?= $ky_thi_chinh['ma'] ?>">Vào phòng thi</a>
            <?php endif; ?>
            <a href="quy_che_thi.php">Xem quy chế thi</a>
            <p class="chu_phu">Phòng thi chỉ khả dụng khi bạn đã đăng nhập và nhập đúng mã vào phòng thi do giáo viên hoặc nhà trường cung cấp. Sau khi nhập mã, hệ thống đếm ngược 10 giây rồi bắt đầu làm bài.</p>
        <?php else: ?>
            <p>Hiện chưa có kỳ thi nào đến giờ.</p>
        <?php endif; ?>
    </fieldset>

    <fieldset>
        <legend>Kỳ thi sắp tới</legend>
        <span class="ben_phai"><a href="lich_thi.php">Tất cả lịch thi →</a></span>
        <?php if (!$ky_thi_sap_toi): ?>
            <p>Chưa có kỳ thi sắp tới.</p>
        <?php endif; ?>
        <?php foreach (array_slice($ky_thi_sap_toi, 0, 5) as $ky_thi): ?>
            <div class="dong_danh_sach">
                <span class="ben_phai"><span class="huy_hieu huy_hieu_xanh_duong">Sắp tới</span></span>
                <b><?= lam_sach($ky_thi['ten_ky_thi']) ?></b><br>
                <span class="chu_phu">
                    <?= ten_loai_ky_thi($ky_thi['loai_ky_thi']) ?> - <?= ten_don_vi_to_chuc($ky_thi['don_vi_to_chuc']) ?><br>
                    <?= dinh_dang_ngay($ky_thi['gio_bat_dau']) ?> - <?= khoang_gio_thi($ky_thi) ?> - <?= $ky_thi['thoi_gian_phut'] ?> phút - <?= $ky_thi['so_cau_hoi'] ?> câu
                </span>
                <a href="luu_y_quan_trong.php?ma_ky_thi=<?= $ky_thi['ma'] ?>">Vào phòng chờ</a>
            </div>
        <?php endforeach; ?>
        <p class="chu_phu">Chưa đến giờ thi. Vui lòng theo dõi lịch và chuẩn bị trước mỗi ca.</p>
    </fieldset>

</td>
<td class="cot_phai">

    <fieldset>
        <legend>Hồ sơ của tôi</legend>
        <?php if ($ho_so['da_xac_minh']): ?><span class="huy_hieu huy_hieu_xanh_la">Đã xác minh</span><?php endif; ?>
        <?php if ($so_lop_hoc_phan > 0): ?><span class="huy_hieu huy_hieu_xanh_la">Đã phân lớp</span><?php endif; ?>
        <p class="chu_phu">Họ và tên<br><b style="color:#222; font-size:14px;"><?= lam_sach($ho_so['ho_ten']) ?></b></p>
        <p class="chu_phu">Mã số sinh viên<br><b style="color:#222; font-size:14px;"><?= lam_sach($ho_so['ma_dang_nhap']) ?></b></p>
        <p class="chu_phu">Lớp<br><b style="color:#222; font-size:14px;"><?= lam_sach($ho_so['lop']) ?></b></p>
        <p class="chu_phu">Khoa<br><b style="color:#222; font-size:14px;"><?= lam_sach($ho_so['khoa']) ?></b></p>
        <p class="chu_phu">Email<br><b style="color:#222; font-size:14px;"><?= lam_sach($ho_so['email']) ?></b></p>
        <a class="nut" href="chinh_sua_ho_so.php">Chỉnh sửa hồ sơ</a><br><br>
        <a href="quan_ly_tai_khoan.php">Quản lý tài khoản →</a>
    </fieldset>

</td>
</tr></table>

<!-- Bài thi đã hoàn thành -->
<fieldset>
    <legend>Bài thi đã hoàn thành</legend>
    <span class="ben_phai"><a href="lich_thi.php?hien_thi=hoan_thanh">Xem kết quả →</a></span>
    <?php if (!$ky_thi_hoan_thanh): ?>
        <p>Chưa có bài thi nào hoàn thành.</p>
    <?php else: ?>
    <table class="bang">
    <tr><th>Bài thi</th><th>Loại</th><th>Ngày thi</th><th>Điểm / 10</th><th>Trạng thái</th><th>Chi tiết</th></tr>
    <?php foreach (array_slice($ky_thi_hoan_thanh, 0, 5) as $ky_thi): ?>
    <tr>
        <td><b><?= lam_sach($ky_thi['ten_ky_thi']) ?></b></td>
        <td><?= ten_loai_ky_thi($ky_thi['loai_ky_thi']) ?></td>
        <td><?= dinh_dang_ngay($ky_thi['gio_bat_dau']) ?></td>
        <td><?= $ky_thi['cong_bo_diem'] ? number_format($ky_thi['diem'], 1) . ' / 10' : '---' ?></td>
        <td><span class="huy_hieu <?= $ky_thi['cong_bo_diem'] ? 'huy_hieu_xanh_la' : 'huy_hieu_cam' ?>"><?= $ky_thi['cong_bo_diem'] ? 'Đã công bố' : 'Chưa công bố' ?></span></td>
        <td><a href="ket_qua.php?ma_ky_thi=<?= $ky_thi['ma'] ?>">Xem kết quả →</a></td>
    </tr>
    <?php endforeach; ?>
    </table>
    <?php endif; ?>
    <p class="chu_phu">Điểm số được hiển thị trên thang điểm 10 sau khi người tổ chức kỳ thi công bố.</p>
</fieldset>

<!-- Hàng cuối: thông báo và phản hồi -->
<table class="bo_cuc"><tr>
<td class="cot_trai">

    <fieldset>
        <legend>Thông báo từ giáo viên và nhà trường</legend>
        <span class="ben_phai"><a href="thong_bao.php">Tất cả thông báo →</a></span>
        <?php if (!$danh_sach_thong_bao): ?>
            <p>Chưa có thông báo.</p>
        <?php endif; ?>
        <?php foreach ($danh_sach_thong_bao as $thong_bao): ?>
            <div class="dong_danh_sach">
                <?php if (!$thong_bao['da_doc']): ?><span class="ben_phai huy_hieu huy_hieu_xanh_duong">Mới</span><?php endif; ?>
                <b><?= lam_sach($thong_bao['tieu_de']) ?></b><br>
                <span class="chu_phu"><?= lam_sach($thong_bao['ten_nguoi_gui']) ?> - <?= dinh_dang_thoi_gian($thong_bao['ngay_gui']) ?></span><br>
                <?= lam_sach(mb_strimwidth($thong_bao['noi_dung'], 0, 120, '...', 'UTF-8')) ?>
            </div>
        <?php endforeach; ?>
        <p class="chu_phu">Bạn có thể xem điểm và gửi thắc mắc về đề thi trong mục Kết quả thi.</p>
    </fieldset>

</td>
<td class="cot_phai">

    <fieldset>
        <legend>Phản hồi về đề thi</legend>
        <p>Gửi câu hỏi về nội dung đề hoặc kết quả bài thi để người tổ chức kỳ thi xem xét.</p>
        <a class="nut" href="gui_phan_hoi.php">Gửi phản hồi / thắc mắc về đề thi</a>
        <p class="chu_phu">Nếu gặp sự cố khi thi, liên hệ cán bộ phụ trách ca thi để được hỗ trợ. <a href="ho_tro.php">Xem thông tin hỗ trợ</a></p>
    </fieldset>

</td>
</tr></table>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
