<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$ma_can_bo = (int)$can_bo_hien_tai['id'];

if (!is_post()) {
    chuyen_trang_can_bo('ca_thi.php');
}
csrf_verify();

/** Kiểm tra ngày, giờ, phòng của ca thi. Trả về câu báo lỗi hoặc null nếu hợp lệ. */
function kiem_tra_hop_le_ca_thi(string $ngay, string $gio_mo, string $gio_dong, string $phong): ?string {
    $doi_tuong_ngay = DateTime::createFromFormat('Y-m-d', $ngay);
    if (!$doi_tuong_ngay || $doi_tuong_ngay->format('Y-m-d') !== $ngay) {
        return 'Ngày thi không hợp lệ.';
    }
    foreach ([$gio_mo, $gio_dong] as $gio) {
        $doi_tuong_gio = DateTime::createFromFormat('H:i', $gio);
        if (!$doi_tuong_gio || $doi_tuong_gio->format('H:i') !== $gio) {
            return 'Giờ mở hoặc giờ đóng không hợp lệ.';
        }
    }
    if ($gio_dong <= $gio_mo) {
        return 'Giờ đóng phải sau giờ mở.';
    }
    if ($phong === '' || mb_strlen($phong) > 30) {
        return 'Hãy nhập phòng thi (tối đa 30 ký tự).';
    }
    return null;
}

/** Kiểm tra phòng đã có ca khác trùng giờ trong ngày chưa (bỏ qua ca có id = $bo_qua_id). */
function kiem_tra_trung_phong(string $phong, string $ngay, string $gio_mo, string $gio_dong, int $bo_qua_id): bool {
    $so_ca_trung = (int)fetch_val(
        'SELECT COUNT(*) FROM ca_thi WHERE phong = ? AND ngay = ? AND gio_mo < ? AND gio_dong > ? AND id <> ?',
        [$phong, $ngay, $gio_dong, $gio_mo, $bo_qua_id]
    );
    return $so_ca_trung > 0;
}

/** Tạo đường dẫn quay lại trang ca_thi.php giữ nguyên bộ lọc cũ. */
function lay_duong_dan_quay_lai_ca_thi(): string {
    parse_str(post('back'), $tham_so_cu);
    $giu_lai = [];
    foreach (['ky', 'tt', 'ca', 'q', 'dk', 'trang'] as $khoa) {
        if (isset($tham_so_cu[$khoa]) && is_string($tham_so_cu[$khoa]) && $tham_so_cu[$khoa] !== '') {
            $giu_lai[$khoa] = $tham_so_cu[$khoa];
        }
    }
    return 'ca_thi.php' . ($giu_lai ? '?' . http_build_query($giu_lai) : '');
}

$hanh_dong = post('act');
$ma_ky_thi = (int)post('ky');
$ky_thi = fetch_one("SELECT id, ma, ten FROM ky_thi WHERE id = ? AND trang_thai = 'da_duyet'", [$ma_ky_thi]);
if (!$ky_thi) {
    flash('err', 'Kỳ thi không hợp lệ hoặc chưa sẵn sàng.');
    chuyen_trang_can_bo('ca_thi.php');
}
$ma_ky_chu = $ky_thi['ma'];

if ($hanh_dong === 'tao_ca') {
    $ngay = post('ngay');
    $gio_mo = post('gio_mo');
    $gio_dong = post('gio_dong');
    $phong = post('phong');

    $loi = kiem_tra_hop_le_ca_thi($ngay, $gio_mo, $gio_dong, $phong);
    if (!$loi && $ngay < date('Y-m-d')) {
        $loi = 'Không tạo ca thi cho ngày đã qua.';
    }
    if (!$loi && strtotime("$ngay $gio_dong") <= time()) {
        $loi = 'Không tạo ca thi có thời gian kết thúc đã qua.';
    }
    if (!$loi && kiem_tra_trung_phong($phong, $ngay, $gio_mo, $gio_dong, 0)) {
        $loi = "Phòng $phong đã có ca thi trùng giờ trong ngày này.";
    }

    if ($loi) {
        $_SESSION['du_lieu_cu_can_bo'] = $_POST;
        flash('err', $loi);
        chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'moi' => 1]));
    }

    q('INSERT INTO ca_thi (ky_thi_id, phong, ngay, gio_mo, gio_dong) VALUES (?,?,?,?,?)', [$ma_ky_thi, $phong, $ngay, $gio_mo, $gio_dong]);
    $ma_ca_moi = (int)db()->lastInsertId();
    log_action('Tạo ca thi', "$ma_ky_chu $phong $ngay $gio_mo-$gio_dong", $ma_can_bo);
    flash('ok', 'Đã tạo ca thi.');
    chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_moi]));
}

if ($hanh_dong === 'sua_ca' || $hanh_dong === 'huy_ca') {
    $ma_ca_thi = (int)post('id');
    $ca_thi = fetch_one('SELECT * FROM ca_thi WHERE id = ? AND ky_thi_id = ?', [$ma_ca_thi, $ma_ky_thi]);
    if (!$ca_thi) {
        flash('err', 'Không tìm thấy ca thi.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_ca_thi());
    }

    $so_dang_lam = (int)fetch_val('SELECT COUNT(*) FROM luot_thi WHERE ca_thi_id = ? AND nop_luc IS NULL', [$ma_ca_thi]);
    $mo_ta_ca = "$ma_ky_chu {$ca_thi['phong']} {$ca_thi['ngay']} " . substr($ca_thi['gio_mo'], 0, 5);

    if ($so_dang_lam > 0) {
        flash('err', "Ca thi đang có $so_dang_lam sinh viên làm bài, không thể sửa hoặc hủy.");
        chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));
    }
    if (lay_bien_ban_ca_thi($ma_ca_thi) && ($hanh_dong === 'huy_ca' || kiem_tra_bien_ban_da_xac_nhan($ma_ca_thi))) {
        flash('err', 'Ca thi đã có biên bản, không thể sửa hoặc hủy.');
        chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));
    }

    if ($hanh_dong === 'sua_ca') {
        $ngay = post('ngay');
        $gio_mo = post('gio_mo');
        $gio_dong = post('gio_dong');
        $phong = post('phong');

        $loi = kiem_tra_hop_le_ca_thi($ngay, $gio_mo, $gio_dong, $phong);
        if (!$loi && lay_trang_thai_ca_thi($ca_thi)[0] === 'da_dong') {
            $loi = 'Ca thi đã đóng, không thể sửa.';
        }
        if (!$loi && (int)fetch_val('SELECT COUNT(*) FROM luot_thi WHERE ca_thi_id = ?', [$ma_ca_thi]) > 0) {
            $loi = 'Ca thi đã có sinh viên vào làm bài, không thể sửa.';
        }
        if (!$loi && $ngay < date('Y-m-d')) {
            $loi = 'Không dời ca thi về ngày đã qua.';
        }
        if (!$loi && strtotime("$ngay $gio_dong") <= time()) {
            $loi = 'Không dời ca thi sang thời gian kết thúc đã qua.';
        }
        if (!$loi && kiem_tra_trung_phong($phong, $ngay, $gio_mo, $gio_dong, $ma_ca_thi)) {
            $loi = "Phòng $phong đã có ca thi trùng giờ trong ngày này.";
        }

        if ($loi) {
            $_SESSION['du_lieu_cu_can_bo'] = $_POST;
            flash('err', $loi);
            chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));
        }

        q('UPDATE ca_thi SET phong = ?, ngay = ?, gio_mo = ?, gio_dong = ? WHERE id = ?', [$phong, $ngay, $gio_mo, $gio_dong, $ma_ca_thi]);
        log_action('Sửa ca thi', "$mo_ta_ca → $phong $ngay $gio_mo-$gio_dong", $ma_can_bo);
        flash('ok', 'Đã lưu thay đổi của ca thi.');
        chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));
    }

    // Hủy ca thi
    $so_da_thi = (int)fetch_val('SELECT COUNT(*) FROM luot_thi WHERE ca_thi_id = ?', [$ma_ca_thi]);
    $so_su_co = (int)fetch_val('SELECT COUNT(*) FROM su_co WHERE ca_thi_id = ?', [$ma_ca_thi]);
    if ($so_da_thi > 0 || $so_su_co > 0) {
        flash('err', 'Ca thi đã có lượt làm bài hoặc sự cố được ghi nhận, không thể hủy để giữ nguyên dữ liệu.');
        chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi]));
    }

    db()->beginTransaction();
    try {
        q("UPDATE du_thi SET ca_thi_id = NULL, trang_thai = 'chua_duyet', nguoi_duyet_id = NULL, duyet_luc = NULL WHERE ca_thi_id = ?", [$ma_ca_thi]);
        q('DELETE FROM ca_thi WHERE id = ?', [$ma_ca_thi]);
        db()->commit();
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Hủy ca thi', $mo_ta_ca, $ma_can_bo);
    flash('ok', 'Đã hủy ca thi. Sinh viên đã xếp vào ca này quay về trạng thái chưa xếp ca.');
    chuyen_trang_can_bo('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi]));
}

flash('err', 'Thao tác không hợp lệ.');
chuyen_trang_can_bo(lay_duong_dan_quay_lai_ca_thi());
