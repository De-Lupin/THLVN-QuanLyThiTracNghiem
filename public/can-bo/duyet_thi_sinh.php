<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$ma_can_bo = (int)$can_bo_hien_tai['id'];

if (!is_post()) {
    chuyen_trang_can_bo('ca_thi.php');
}
csrf_verify();

/** Tạo đường dẫn quay lại trang ca_thi.php giữ nguyên bộ lọc cũ. */
function lay_duong_dan_quay_lai_du_thi(): string {
    parse_str(post('back'), $tham_so_cu);
    $giu_lai = [];
    foreach (['ky', 'tt', 'ca', 'q', 'dk', 'lop', 'pd', 'trang'] as $khoa) {
        if (isset($tham_so_cu[$khoa]) && is_string($tham_so_cu[$khoa]) && $tham_so_cu[$khoa] !== '') {
            $giu_lai[$khoa] = $tham_so_cu[$khoa];
        }
    }
    return 'ca_thi.php' . ($giu_lai ? '?' . http_build_query($giu_lai) : '');
}

$hanh_dong = post('act');
$danh_sach_id_sv = (array)($_POST['sv'] ?? []);

// Nút Duyệt / Loại / Khôi phục trên từng dòng riêng lẻ
if (preg_match('/^(duyet|loai|khoi_phuc):(\d+)$/', $hanh_dong, $khop)) {
    $hanh_dong = $khop[1];
    $danh_sach_id_sv = [(int)$khop[2]];
}

$ma_ky_thi = (int)post('ky');
$ky_thi = fetch_one("SELECT id, ma, ten FROM ky_thi WHERE id = ? AND trang_thai IN ('da_duyet','da_khoa')", [$ma_ky_thi]);
if (!$ky_thi) {
    flash('err', 'Kỳ thi không hợp lệ hoặc chưa sẵn sàng.');
    chuyen_trang_can_bo('ca_thi.php');
}
$ma_ky_chu = $ky_thi['ma'];

if (!in_array($hanh_dong, ['xep', 'duyet', 'loai', 'khoi_phuc', 'duyet_ca'], true)) {
    flash('err', 'Thao tác không hợp lệ.');
    chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
}

// Xử lý duyệt nhanh toàn bộ sinh viên đủ điều kiện trong một ca thi
if ($hanh_dong === 'duyet_ca') {
    $ma_ca_duyet = (int)post('ca_duyet');
    $ca_duyet = fetch_one('SELECT * FROM ca_thi WHERE id = ? AND ky_thi_id = ?', [$ma_ca_duyet, $ma_ky_thi]);
    if (!$ca_duyet) {
        flash('err', 'Ca thi không hợp lệ.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }
    if (lay_trang_thai_ca_thi($ca_duyet)[0] === 'da_dong') {
        flash('err', 'Ca thi này đã đóng, không thể duyệt thêm.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }

    $so_duyet_nhanh = (int)fetch_val(
        "SELECT COUNT(*) FROM du_thi WHERE ky_thi_id = ? AND ca_thi_id = ? AND trang_thai = 'chua_duyet' AND du_dieu_kien = 1",
        [$ma_ky_thi, $ma_ca_duyet]
    );
    if ($so_duyet_nhanh <= 0) {
        flash('warn', 'Không có sinh viên chờ duyệt nào đủ điều kiện trong ca thi này.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }

    q(
        "UPDATE du_thi SET trang_thai = 'da_duyet', nguoi_duyet_id = ?, duyet_luc = NOW()
         WHERE ky_thi_id = ? AND ca_thi_id = ? AND trang_thai = 'chua_duyet' AND du_dieu_kien = 1",
        [$ma_can_bo, $ma_ky_thi, $ma_ca_duyet]
    );

    log_action('Duyệt nhanh cả ca thi', "$ma_ky_chu ca #$ma_ca_duyet: $so_duyet_nhanh sinh viên", $ma_can_bo);
    flash('ok', "Đã duyệt nhanh $so_duyet_nhanh sinh viên đủ điều kiện vào ca thi.");
    chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
}

$danh_sach_id_sach = array_values(array_unique(array_filter(array_map('intval', $danh_sach_id_sv))));
if (!$danh_sach_id_sach) {
    flash('err', 'Hãy tích chọn ít nhất một sinh viên trong danh sách.');
    chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
}

$danh_sach_dong = fetch_all(
    'SELECT d.*, (SELECT COUNT(*) FROM luot_thi lt WHERE lt.ky_thi_id = d.ky_thi_id AND lt.sinh_vien_id = d.sinh_vien_id) AS so_luot
     FROM du_thi d WHERE d.ky_thi_id = ? AND d.id IN (' . tao_chuoi_hoi_cham($danh_sach_id_sach) . ')',
    array_merge([$ma_ky_thi], $danh_sach_id_sach)
);

$so_cap_nhat = 0;
$danh_sach_bo_qua = [];
$ghi_bo_qua = function (string $ly_do) use (&$danh_sach_bo_qua) {
    $danh_sach_bo_qua[$ly_do] = ($danh_sach_bo_qua[$ly_do] ?? 0) + 1;
};

if ($hanh_dong === 'xep') {
    $ca_dich = fetch_one('SELECT * FROM ca_thi WHERE id = ? AND ky_thi_id = ?', [(int)post('ca_xep'), $ma_ky_thi]);
    if (!$ca_dich) {
        flash('err', 'Hãy chọn ca thi để xếp sinh viên.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }
    if (lay_trang_thai_ca_thi($ca_dich)[0] === 'da_dong') {
        flash('err', 'Ca thi này đã đóng, không xếp thêm sinh viên.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }
    if (kiem_tra_bien_ban_da_xac_nhan((int)$ca_dich['id'])) {
        flash('err', 'Biên bản ca thi này đã được xác nhận, không thể xếp thêm sinh viên.');
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    }

    db()->beginTransaction();
    try {
        foreach ($danh_sach_dong as $dong) {
            if ((int)$dong['so_luot'] > 0) {
                $ghi_bo_qua('đã vào thi nên không đổi ca được');
            } elseif ($dong['trang_thai'] === 'da_loai') {
                $ghi_bo_qua('đã bị loại khỏi danh sách');
            } elseif (!empty($dong['ca_thi_id']) && kiem_tra_bien_ban_da_xac_nhan((int)$dong['ca_thi_id'])) {
                $ghi_bo_qua('biên bản ca thi cũ đã được xác nhận');
            } elseif (!(int)$dong['du_dieu_kien']) {
                $ghi_bo_qua('không đủ điều kiện dự thi');
            } elseif ((int)$dong['ca_thi_id'] === (int)$ca_dich['id']) {
                $ghi_bo_qua('đã ở sẵn trong ca này');
            } else {
                q("UPDATE du_thi SET ca_thi_id = ?, trang_thai = 'chua_duyet', nguoi_duyet_id = NULL, duyet_luc = NULL WHERE id = ?", [(int)$ca_dich['id'], (int)$dong['id']]);
                $so_cap_nhat++;
            }
        }
        db()->commit();
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Xếp sinh viên vào ca thi', "$ma_ky_chu ca #{$ca_dich['id']}: $so_cap_nhat sinh viên", $ma_can_bo);
    $thong_bao = "Đã xếp $so_cap_nhat sinh viên vào ca thi ngày " . date('d/m/Y', strtotime($ca_dich['ngay'])) . ' (' . substr($ca_dich['gio_mo'], 0, 5) . '), phòng ' . $ca_dich['phong'] . '. Những sinh viên đã duyệt được đổi ca sẽ cần duyệt lại.';
} elseif ($hanh_dong === 'duyet') {
    $map_ca_thi = [];
    foreach (fetch_all('SELECT * FROM ca_thi WHERE ky_thi_id = ?', [$ma_ky_thi]) as $ca_item) {
        $map_ca_thi[(int)$ca_item['id']] = $ca_item;
    }

    db()->beginTransaction();
    try {
        foreach ($danh_sach_dong as $dong) {
            $ca_cua_sv = $dong['ca_thi_id'] ? ($map_ca_thi[(int)$dong['ca_thi_id']] ?? null) : null;
            if ($dong['trang_thai'] === 'da_duyet') {
                $ghi_bo_qua('đã được duyệt từ trước');
            } elseif ($dong['trang_thai'] === 'da_loai') {
                $ghi_bo_qua('đã bị loại khỏi danh sách');
            } elseif (!(int)$dong['du_dieu_kien']) {
                $ghi_bo_qua('không đủ điều kiện dự thi');
            } elseif (!$dong['ca_thi_id']) {
                $ghi_bo_qua('chưa được xếp vào ca thi');
            } elseif ($ca_cua_sv && kiem_tra_bien_ban_da_xac_nhan((int)$ca_cua_sv['id'])) {
                $ghi_bo_qua('biên bản ca thi đã được xác nhận');
            } elseif ($ca_cua_sv && lay_trang_thai_ca_thi($ca_cua_sv)[0] === 'da_dong') {
                if (count($danh_sach_dong) === 1) {
                    throw new RuntimeException('Ca thi này đã đóng, không thể duyệt thêm.');
                }
                $ghi_bo_qua('ca thi này đã đóng, không thể duyệt thêm');
            } else {
                q("UPDATE du_thi SET trang_thai = 'da_duyet', nguoi_duyet_id = ?, duyet_luc = NOW() WHERE id = ?", [$ma_can_bo, (int)$dong['id']]);
                $so_cap_nhat++;
            }
        }
        db()->commit();
    } catch (RuntimeException $loi_nghiep_vu) {
        db()->rollBack();
        flash('err', $loi_nghiep_vu->getMessage());
        chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Duyệt sinh viên dự thi', "$ma_ky_chu: $so_cap_nhat sinh viên", $ma_can_bo);
    $thong_bao = "Đã duyệt $so_cap_nhat sinh viên vào phòng thi.";
} elseif ($hanh_dong === 'loai') {
    db()->beginTransaction();
    try {
        foreach ($danh_sach_dong as $dong) {
            if ($dong['trang_thai'] === 'da_loai') {
                $ghi_bo_qua('đã bị loại từ trước');
            } elseif ((int)$dong['so_luot'] > 0) {
                $ghi_bo_qua('đã vào thi nên không loại được');
            } elseif (!empty($dong['ca_thi_id']) && kiem_tra_bien_ban_da_xac_nhan((int)$dong['ca_thi_id'])) {
                $ghi_bo_qua('biên bản ca thi đã được xác nhận');
            } else {
                q("UPDATE du_thi SET trang_thai = 'da_loai', ca_thi_id = NULL, nguoi_duyet_id = NULL, duyet_luc = NULL WHERE id = ?", [(int)$dong['id']]);
                $so_cap_nhat++;
            }
        }
        db()->commit();
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Loại sinh viên khỏi danh sách dự thi', "$ma_ky_chu: $so_cap_nhat sinh viên", $ma_can_bo);
    $thong_bao = "Đã loại $so_cap_nhat sinh viên khỏi danh sách dự thi.";
} else {
    db()->beginTransaction();
    try {
        foreach ($danh_sach_dong as $dong) {
            if ($dong['trang_thai'] !== 'da_loai') {
                $ghi_bo_qua('không ở trạng thái đã loại');
            } else {
                q("UPDATE du_thi SET trang_thai = 'chua_duyet', nguoi_duyet_id = NULL, duyet_luc = NULL WHERE id = ?", [(int)$dong['id']]);
                $so_cap_nhat++;
            }
        }
        db()->commit();
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Khôi phục sinh viên dự thi', "$ma_ky_chu: $so_cap_nhat sinh viên", $ma_can_bo);
    $thong_bao = "Đã khôi phục $so_cap_nhat sinh viên về danh sách chờ duyệt.";
}

flash($so_cap_nhat > 0 ? 'ok' : 'warn', $so_cap_nhat > 0 ? $thong_bao : 'Không có sinh viên nào được cập nhật.');
foreach ($danh_sach_bo_qua as $ly_do => $so_luong) {
    flash('info', "Bỏ qua $so_luong sinh viên: $ly_do.");
}
chuyen_trang_can_bo(lay_duong_dan_quay_lai_du_thi());