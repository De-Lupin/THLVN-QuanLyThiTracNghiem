<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];

$ho_so = sv_ho_so($sv_id);
$hoc_ky = sv_hoc_ky_hien_tai();
$so_lop_hoc_phan = sv_so_lop_hoc_phan($sv_id);

$ky_thi_den_gio = [];
$ky_thi_sap_toi = [];
$ky_thi_hoan_thanh = [];
foreach (sv_tat_ca_ky_thi($sv_id) as $kt) {
    $pl = sv_phan_loai_ky_thi($kt);
    if ($pl === 'den_gio')        { $ky_thi_den_gio[] = $kt; }
    elseif ($pl === 'sap_toi')    { $ky_thi_sap_toi[] = $kt; }
    elseif ($pl === 'hoan_thanh') { $ky_thi_hoan_thanh[] = $kt; }
}
$ky_thi_hoan_thanh = array_reverse($ky_thi_hoan_thanh);
$ky_thi_chinh = $ky_thi_den_gio[0] ?? null;

$so_ket_qua_da_cong_bo = 0;
foreach ($ky_thi_hoan_thanh as $kt) {
    if (!empty($kt['cong_bo_diem'])) { $so_ket_qua_da_cong_bo++; }
}

$ngay_cac_ky_thi_sap_toi = [];
foreach ($ky_thi_sap_toi as $kt) {
    if (!empty($kt['gio_bat_dau'])) {
        $ngay_cac_ky_thi_sap_toi[] = date('d/m', strtotime($kt['gio_bat_dau']));
    }
}
$ngay_cac_ky_thi_sap_toi = array_slice(array_unique($ngay_cac_ky_thi_sap_toi), 0, 2);

$danh_sach_thong_bao = sv_ds_thong_bao($sv_id, 3);

$tieu_de_trang = 'Trang chủ sinh viên';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<table class="khung_banner"><tr>
    <td>
        KHÔNG GIAN SINH VIÊN
        <h2 style="color:#fff; margin:6px 0;">Xin chào, <?= e($ho_so['ho_ten'] ?: $ho_so['ma_dinh_danh']) ?>!</h2>
        <?php if ($so_lop_hoc_phan > 0): ?>
            Bạn đang tham gia <?= $so_lop_hoc_phan ?> lớp học phần. Theo dõi lịch thi, vào phòng thi và xem kết quả tại đây.
        <?php else: ?>
            Bạn chưa được phân lớp học phần. Vui lòng liên hệ khoa nếu có sai sót.
        <?php endif; ?>
    </td>
    <td align="right" valign="top"><span class="huy_hieu huy_hieu_xanh_duong">Đã đăng nhập - Sinh viên</span></td>
</tr></table>

<p class="chu_phu">
    <span class="ben_phai">Cập nhật lúc <?= date('H:i d/m/Y') ?></span>
    <?= $hoc_ky ? e($hoc_ky['ten']) : 'Chưa có học kỳ đang hoạt động' ?>
</p>

<table class="thong_ke"><tr>
    <td class="o_thong_ke">
        Lớp học phần
        <div class="so_lon"><?= $so_lop_hoc_phan ?></div>
        <span class="chu_phu">Đã được phân lớp</span>
    </td>
    <td class="o_thong_ke">
        Kỳ thi đến giờ
        <div class="so_lon"><?= count($ky_thi_den_gio) ?></div>
        <span class="chu_phu"><?= $ky_thi_chinh ? e($ky_thi_chinh['ten']) . ' · ' . e(sv_khoang_gio_thi($ky_thi_chinh)) : 'Chưa có kỳ thi đến giờ' ?></span>
    </td>
    <td class="o_thong_ke">
        Kỳ thi sắp tới
        <div class="so_lon"><?= count($ky_thi_sap_toi) ?></div>
        <span class="chu_phu"><?= $ngay_cac_ky_thi_sap_toi ? e(implode(' và ', $ngay_cac_ky_thi_sap_toi)) : 'Chưa có lịch thi mới' ?></span>
    </td>
    <td class="o_thong_ke">
        Bài thi đã hoàn thành
        <div class="so_lon"><?= count($ky_thi_hoan_thanh) ?></div>
        <span class="chu_phu"><?= $so_ket_qua_da_cong_bo ?> kết quả đã công bố</span>
    </td>
</tr></table>

<table class="bo_cuc"><tr>
<td class="cot_trai">
    <fieldset class="khung_nen_nhat">
        <legend>Đã đến giờ thi</legend>
        <?php if ($ky_thi_chinh):
            $da_bat_dau_lam = !empty($ky_thi_chinh['gio_bat_dau_lam']);
            $duoc_vao_phong = $da_bat_dau_lam || sv_duoc_phep_vao_thi($ky_thi_chinh);
        ?>
            <span class="ben_phai huy_hieu <?= $duoc_vao_phong ? 'huy_hieu_xanh_la' : 'huy_hieu_cam' ?>">
                <?= $duoc_vao_phong ? 'Có thể vào phòng' : 'Chờ duyệt / đến giờ' ?>
            </span>
            <h3 style="margin:4px 0;"><?= e($ky_thi_chinh['ten']) ?></h3>
            <p>
                <span class="huy_hieu"><?= e(sv_ten_nhom_ky_thi($ky_thi_chinh['nhom'])) ?></span>
                <span class="huy_hieu"><?= e(sv_ten_loai_ky_thi($ky_thi_chinh['loai'])) ?></span>
            </p>
            <p class="chu_phu">
                Môn: <?= e($ky_thi_chinh['ten_mon'] ?? '—') ?>
                <?php if (!empty($ky_thi_chinh['ten_lop_hoc_phan'])): ?> · Lớp: <?= e($ky_thi_chinh['ten_lop_hoc_phan']) ?><?php endif; ?>
                <?php if (!empty($ky_thi_chinh['ten_giao_vien'])): ?> · GV: <?= e($ky_thi_chinh['ten_giao_vien']) ?><?php endif; ?><br>
                <?= e(sv_dinh_dang_ngay($ky_thi_chinh['gio_bat_dau'])) ?> · <?= e(sv_khoang_gio_thi($ky_thi_chinh)) ?> · <?= (int)$ky_thi_chinh['thoi_luong'] ?> phút · <?= (int)$ky_thi_chinh['so_cau_hoi'] ?> câu<br>
                Phòng <?= e($ky_thi_chinh['ten_phong_thi'] ?? '—') ?> · <?= $da_bat_dau_lam ? 'Bạn đang làm bài.' : 'Bạn chưa bắt đầu làm bài.' ?>
            </p>
            <?php if ($duoc_vao_phong): ?>
                <a class="nut nut_chinh" href="<?= $da_bat_dau_lam ? 'lam_bai.php' : 'luu_y_quan_trong.php' ?>?ma_ky_thi=<?= (int)$ky_thi_chinh['id'] ?>">
                    <?= $da_bat_dau_lam ? 'Làm tiếp bài thi' : 'Vào phòng thi trực tuyến' ?>
                </a>
            <?php else: ?>
                <a class="nut" href="luu_y_quan_trong.php?ma_ky_thi=<?= (int)$ky_thi_chinh['id'] ?>">Vào phòng chờ</a>
            <?php endif; ?>
            <a href="quy_che_thi.php">Xem quy chế thi</a>
            <p class="chu_phu">Phòng thi chỉ khả dụng khi bạn được duyệt vào ca thi và trong thời gian mở ca.</p>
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
        <?php foreach (array_slice($ky_thi_sap_toi, 0, 5) as $kt): ?>
            <div class="dong_danh_sach">
                <span class="ben_phai"><span class="huy_hieu huy_hieu_xanh_duong">Sắp tới</span></span>
                <b><?= e($kt['ten']) ?></b><br>
                <span class="chu_phu">
                    <?= e(sv_ten_nhom_ky_thi($kt['nhom'])) ?> · <?= e($kt['ten_mon'] ?? '—') ?><br>
                    <?= e(sv_dinh_dang_ngay($kt['gio_bat_dau'])) ?> · <?= e(sv_khoang_gio_thi($kt)) ?> · <?= (int)$kt['thoi_luong'] ?> phút · <?= (int)$kt['so_cau_hoi'] ?> câu
                </span>
                <a href="luu_y_quan_trong.php?ma_ky_thi=<?= (int)$kt['id'] ?>">Vào phòng chờ</a>
            </div>
        <?php endforeach; ?>
        <p class="chu_phu">Chưa đến giờ thi. Vui lòng theo dõi lịch và chuẩn bị trước mỗi ca.</p>
    </fieldset>
</td>
<td class="cot_phai">
    <fieldset>
        <legend>Hồ sơ của tôi</legend>
        <?php if (!empty($ho_so['email_verified_at'])): ?><span class="huy_hieu huy_hieu_xanh_la">Đã xác minh</span><?php endif; ?>
        <?php if ($so_lop_hoc_phan > 0): ?><span class="huy_hieu huy_hieu_xanh_la">Đã phân lớp</span><?php endif; ?>
        <p class="chu_phu">Họ và tên<br><b style="color:#222; font-size:14px;"><?= e($ho_so['ho_ten']) ?></b></p>
        <p class="chu_phu">Mã số sinh viên<br><b style="color:#222; font-size:14px;"><?= e($ho_so['ma_dinh_danh']) ?></b></p>
        <p class="chu_phu">Lớp<br><b style="color:#222; font-size:14px;"><?= e($ho_so['lop'] ?? '—') ?></b></p>
        <p class="chu_phu">Khoa<br><b style="color:#222; font-size:14px;"><?= e($ho_so['ten_khoa'] ?? '—') ?></b></p>
        <p class="chu_phu">Email<br><b style="color:#222; font-size:14px;"><?= e($ho_so['email'] ?? '—') ?></b></p>
        <a class="nut" href="chinh_sua_ho_so.php">Chỉnh sửa hồ sơ</a><br><br>
        <a href="<?= e(url('doi-mat-khau.php')) ?>">Đổi mật khẩu →</a>
    </fieldset>
</td>
</tr></table>

<fieldset>
    <legend>Bài thi đã hoàn thành</legend>
    <span class="ben_phai"><a href="lich_thi.php?hien_thi=hoan_thanh">Xem kết quả →</a></span>
    <?php if (!$ky_thi_hoan_thanh): ?>
        <p>Chưa có bài thi nào hoàn thành.</p>
    <?php else: ?>
    <table class="bang">
    <tr><th>Bài thi</th><th>Loại</th><th>Ngày thi</th><th>Điểm / 10</th><th>Trạng thái</th><th>Chi tiết</th></tr>
    <?php foreach (array_slice($ky_thi_hoan_thanh, 0, 5) as $kt): ?>
    <tr>
        <td><b><?= e($kt['ten']) ?></b></td>
        <td><?= e(sv_ten_nhom_ky_thi($kt['nhom'])) ?></td>
        <td><?= e(sv_dinh_dang_ngay($kt['gio_nop_bai'])) ?></td>
        <td><?= !empty($kt['cong_bo_diem']) && $kt['diem'] !== null ? number_format((float)$kt['diem'], 2) . ' / 10' : '---' ?></td>
        <td><span class="huy_hieu <?= !empty($kt['cong_bo_diem']) ? 'huy_hieu_xanh_la' : 'huy_hieu_cam' ?>"><?= !empty($kt['cong_bo_diem']) ? 'Đã công bố' : 'Chưa công bố' ?></span></td>
        <td><a href="ket_qua.php?ma_ky_thi=<?= (int)$kt['id'] ?>">Xem kết quả →</a></td>
    </tr>
    <?php endforeach; ?>
    </table>
    <?php endif; ?>
    <p class="chu_phu">Điểm số được hiển thị trên thang điểm 10 sau khi người tổ chức kỳ thi công bố.</p>
</fieldset>

<table class="bo_cuc"><tr>
<td class="cot_trai">
    <fieldset>
        <legend>Thông báo từ giáo viên và nhà trường</legend>
        <span class="ben_phai"><a href="thong_bao.php">Tất cả thông báo →</a></span>
        <?php if (!$danh_sach_thong_bao): ?>
            <p>Chưa có thông báo.</p>
        <?php endif; ?>
        <?php foreach ($danh_sach_thong_bao as $tb): ?>
            <div class="dong_danh_sach">
                <?php if (!$tb['da_doc']): ?><span class="ben_phai huy_hieu huy_hieu_xanh_duong">Mới</span><?php endif; ?>
                <b><?= e($tb['tieu_de']) ?></b><br>
                <span class="chu_phu"><?= e($tb['ten_nguoi_gui']) ?> · <?= e(sv_dinh_dang_thoi_gian($tb['created_at'])) ?></span><br>
                <?= e(mb_strimwidth($tb['noi_dung'], 0, 120, '...', 'UTF-8')) ?>
            </div>
        <?php endforeach; ?>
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
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
