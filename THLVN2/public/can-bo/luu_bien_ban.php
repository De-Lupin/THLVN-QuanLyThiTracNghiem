<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$ma_can_bo = (int)$can_bo_hien_tai['id'];

if (!is_post()) {
    chuyen_trang_can_bo('bien_ban.php');
}
csrf_verify();

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon] = chon_ky_thi_va_ca_thi();
$ma_ca_thi = $ca_thi_dang_chon ? (int)$ca_thi_dang_chon['id'] : 0;
$ma_ky_thi = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['id'] : 0;
$duong_dan_quay_lai = 'bien_ban.php?' . http_build_query(array_filter(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));

if (!$ca_thi_dang_chon) {
    flash('err', 'Chưa chọn ca thi.');
    chuyen_trang_can_bo('bien_ban.php');
}

$bien_ban = lay_bien_ban_ca_thi($ma_ca_thi);
if ($bien_ban && !empty($bien_ban['xac_nhan_luc'])) {
    flash('err', 'Biên bản đã được xác nhận, không sửa được.');
    chuyen_trang_can_bo($duong_dan_quay_lai);
}

$hanh_dong = post('act');
$tong_ket = trim(post('tong_ket'));
$trang_thai_ca = lay_trang_thai_ca_thi($ca_thi_dang_chon);

if (mb_strlen($tong_ket) > 2000) {
    $_SESSION['du_lieu_cu_bien_ban'] = $_POST;
    flash('err', 'Phần tổng kết tối đa 2000 ký tự.');
    chuyen_trang_can_bo($duong_dan_quay_lai);
}

if ($hanh_dong === 'luu') {
    q(
        'INSERT INTO bien_ban (ca_thi_id, tong_ket, nguoi_lap_id) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE tong_ket = IF(xac_nhan_luc IS NULL, VALUES(tong_ket), tong_ket),
         nguoi_lap_id = COALESCE(nguoi_lap_id, VALUES(nguoi_lap_id))',
        [$ma_ca_thi, $tong_ket, $ma_can_bo]
    );
    log_action('Lưu ghi chú biên bản ca thi', "{$ky_thi_dang_chon['ma']} ca #$ma_ca_thi", $ma_can_bo);
    flash('ok', 'Đã lưu phần tổng kết.');
    chuyen_trang_can_bo($duong_dan_quay_lai);
}

if ($hanh_dong === 'xac_nhan') {
    $danh_sach_phong = lay_danh_sach_phong_thi($ma_ca_thi);
    $so_chua_nop = count(array_filter($danh_sach_phong, fn($dong) => in_array($dong['trang_thai_thi'], ['dang_lam', 'bi_khoa'], true)));

    if ($trang_thai_ca[0] !== 'da_dong') {
        $_SESSION['du_lieu_cu_bien_ban'] = $_POST;
        flash('err', 'Ca thi chưa kết thúc, chưa xác nhận biên bản được.');
        chuyen_trang_can_bo($duong_dan_quay_lai);
    }
    if ($so_chua_nop > 0) {
        $_SESSION['du_lieu_cu_bien_ban'] = $_POST;
        flash('err', "Còn $so_chua_nop sinh viên chưa nộp bài. Hãy xử lý xong ở mục Giám sát thi hoặc Xử lý sự cố rồi mới xác nhận.");
        chuyen_trang_can_bo($duong_dan_quay_lai);
    }

    $so_da_nop = count(array_filter($danh_sach_phong, fn($dong) => $dong['trang_thai_thi'] === 'da_nop'));
    $so_vang = count(array_filter($danh_sach_phong, fn($dong) => $dong['trang_thai_thi'] === 'chua_vao'));
    $so_su_co = (int)fetch_val('SELECT COUNT(*) FROM su_co WHERE ca_thi_id = ?', [$ma_ca_thi]);

    db()->beginTransaction();
    try {
        q(
            'INSERT INTO bien_ban (ca_thi_id, tong_ket, nguoi_lap_id) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE tong_ket = VALUES(tong_ket),
             nguoi_lap_id = COALESCE(nguoi_lap_id, VALUES(nguoi_lap_id))',
            [$ma_ca_thi, $tong_ket, $ma_can_bo]
        );
        $so_dong_cap_nhat = q(
            'UPDATE bien_ban SET so_duoc_duyet = ?, so_da_nop = ?, so_vang = ?, so_su_co = ?, xac_nhan_luc = NOW(), nguoi_xac_nhan_id = ?
             WHERE ca_thi_id = ? AND xac_nhan_luc IS NULL',
            [count($danh_sach_phong), $so_da_nop, $so_vang, $so_su_co, $ma_can_bo, $ma_ca_thi]
        )->rowCount();

        if ($so_dong_cap_nhat < 1) {
            throw new RuntimeException('Biên bản đã được xác nhận trước đó.');
        }
        db()->commit();
    } catch (RuntimeException $loi_nghiep_vu) {
        db()->rollBack();
        flash('err', $loi_nghiep_vu->getMessage());
        chuyen_trang_can_bo($duong_dan_quay_lai);
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Xác nhận biên bản ca thi', "{$ky_thi_dang_chon['ma']} ca #$ma_ca_thi", $ma_can_bo);
    flash('ok', 'Đã xác nhận biên bản. Từ giờ biên bản không sửa được nữa.');
    chuyen_trang_can_bo($duong_dan_quay_lai);
}

flash('err', 'Thao tác không hợp lệ.');
chuyen_trang_can_bo($duong_dan_quay_lai);
