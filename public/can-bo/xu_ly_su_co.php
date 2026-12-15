<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$ma_can_bo = (int)$can_bo_hien_tai['id'];

if (!is_post()) {
    chuyen_trang_can_bo('su_co.php');
}
csrf_verify();

/**
 * Áp dụng một lần xử lý sự cố. Trả về [thanh_cong, thong_bao].
 * $ma_gv_dong_y > 0 nghĩa là đã có giảng viên đồng ý.
 */
function thuc_hien_xu_ly_su_co(
    array $ky_thi,
    array $ca_thi,
    int $ma_sv,
    string $hanh_dong,
    string $pham_vi,
    int $so_phut,
    string $ly_do,
    int $ma_gv_dong_y,
    int $ma_can_bo
): array {
    $ma_ky_thi = (int)$ky_thi['id'];
    $ma_ca_thi = (int)$ca_thi['id'];
    $thoi_luong = (int)$ky_thi['thoi_luong'];

    if (!in_array($hanh_dong, ['tiep_tuc', 'gia_han', 'mo_lai'], true)) {
        return [false, 'Hãy chọn thao tác xử lý.'];
    }
    if (!in_array($pham_vi, ['mot_sv', 'ca_thi'], true)) {
        return [false, 'Hãy chọn phạm vi xử lý.'];
    }
    if ($pham_vi === 'ca_thi' && $hanh_dong !== 'gia_han') {
        return [false, 'Phạm vi cả ca thi chỉ dùng khi gia hạn thời gian.'];
    }
    if (lay_trang_thai_ca_thi($ca_thi)[0] === 'chua_mo') {
        return [false, 'Ca thi chưa mở, chưa có sự cố để xử lý.'];
    }
    if (kiem_tra_bien_ban_da_xac_nhan($ma_ca_thi)) {
        return [false, 'Biên bản của ca này đã được xác nhận, không xử lý thêm được.'];
    }
    if ($hanh_dong === 'tiep_tuc') {
        $so_phut = 0;
    } elseif ($so_phut < 1 || $so_phut > SO_PHUT_GIA_HAN_TRAN) {
        return [false, 'Số phút cộng thêm phải từ 1 đến ' . SO_PHUT_GIA_HAN_TRAN . '.'];
    }
    if ($pham_vi === 'mot_sv' && $ma_sv <= 0) {
        return [false, 'Hãy chọn một sinh viên trong danh sách.'];
    }

    $thong_bao_can_gv = 'Trường hợp này cần giảng viên đồng ý: hãy chọn giảng viên và tích xác nhận giảng viên đã đồng ý.';

    require_once __DIR__ . '/../../app/sinh_vien.php';
    sv_nop_tu_dong_het_han($ma_ky_thi);

    db()->beginTransaction();
    try {
        $loai_su_co = '';
        $ket_qua_xu_ly = '';
        $doi_tuong_log = '';

        if ($pham_vi === 'ca_thi') {
            if (!$ma_gv_dong_y) {
                throw new RuntimeException($thong_bao_can_gv);
            }
            $so_sv_duoc_cong = q(
                'UPDATE luot_thi SET cong_them_phut = cong_them_phut + ? WHERE ky_thi_id = ? AND ca_thi_id = ? AND nop_luc IS NULL',
                [$so_phut, $ma_ky_thi, $ma_ca_thi]
            )->rowCount();

            if ($so_sv_duoc_cong < 1) {
                throw new RuntimeException('Không có sinh viên nào đang làm bài trong ca này để cộng thêm giờ.');
            }
            $loai_su_co = "Cộng thêm giờ ($so_phut phút)";
            $ket_qua_xu_ly = "Cộng thêm $so_phut phút cho $so_sv_duoc_cong sinh viên đang làm bài";
            $doi_tuong_log = 'cả ca';
        } else {
            $luot_thi = fetch_one(
                'SELECT lt.*, u.ma_dinh_danh FROM luot_thi lt
                 JOIN users u ON u.id = lt.sinh_vien_id
                 WHERE lt.ky_thi_id = ? AND lt.ca_thi_id = ? AND lt.sinh_vien_id = ?
                 ORDER BY lt.id DESC LIMIT 1 FOR UPDATE',
                [$ma_ky_thi, $ma_ca_thi, $ma_sv]
            );
            if (!$luot_thi) {
                throw new RuntimeException('Sinh viên này chưa vào thi trong ca này.');
            }
            $luot_thi['lt_id'] = $luot_thi['id'];
            $doi_tuong_log = $luot_thi['ma_dinh_danh'];

            if ($hanh_dong === 'tiep_tuc') {
                if ($luot_thi['nop_luc']) {
                    throw new RuntimeException('Sinh viên đã nộp bài. Nếu bài bị nộp tự động khi mất kết nối thì dùng "Mở lại bài thi".');
                }
                if (!(int)$luot_thi['bi_khoa'] && !kiem_tra_mat_ket_noi($luot_thi)) {
                    throw new RuntimeException('Sinh viên đang kết nối ổn định và không bị khóa, không cần xử lý.');
                }
                q('UPDATE luot_thi SET bi_khoa = 0, so_lan_vao_lai = 0, ket_noi_cuoi = NOW() WHERE id = ?', [(int)$luot_thi['id']]);
                $loai_su_co = 'Cho tiếp tục bài đã lưu';
                $ket_qua_xu_ly = 'Sinh viên tiếp tục từ bài đã lưu (' . (int)$luot_thi['so_cau_da_luu'] . '/' . (int)$ky_thi['so_cau'] . ' câu)';
            } elseif ($hanh_dong === 'gia_han') {
                if ($luot_thi['nop_luc']) {
                    throw new RuntimeException('Sinh viên đã nộp bài, không gia hạn được. Nếu bài bị nộp tự động khi mất kết nối thì dùng "Mở lại bài thi".');
                }
                $tong_phut_gia_han = (int)$luot_thi['cong_them_phut'] + $so_phut;
                if (($tong_phut_gia_han > SO_PHUT_GIA_HAN_TOI_DA || $tong_phut_gia_han > (int)$luot_thi['mat_ket_noi_phut']) && !$ma_gv_dong_y) {
                    throw new RuntimeException('Gia hạn vượt mức (tổng ' . $tong_phut_gia_han . ' phút, quá ' . SO_PHUT_GIA_HAN_TOI_DA . ' phút hoặc quá thời gian mất kết nối ' . (int)$luot_thi['mat_ket_noi_phut'] . ' phút). ' . $thong_bao_can_gv);
                }
                q('UPDATE luot_thi SET cong_them_phut = cong_them_phut + ? WHERE id = ?', [$so_phut, (int)$luot_thi['id']]);
                $luot_thi_moi = $luot_thi;
                $luot_thi_moi['cong_them_phut'] = (int)$luot_thi['cong_them_phut'] + $so_phut;
                $loai_su_co = "Cộng thêm giờ ($so_phut phút)";
                $ket_qua_xu_ly = "Cộng thêm $so_phut phút; hạn nộp mới " . date('H:i', tinh_han_nop_bai($luot_thi_moi, $thoi_luong));
            } else {
                // Mở lại bài thi
                if (!$luot_thi['nop_luc'] || ($luot_thi['nop_kieu'] ?? '') !== 'mat_ket_noi') {
                    throw new RuntimeException('Chỉ mở lại được bài do hệ thống tự nộp khi mất kết nối.');
                }
                if (time() > tinh_han_nop_bai($luot_thi, $thoi_luong) + THOI_GIAN_MO_LAI_PHUT * 60) {
                    throw new RuntimeException('Đã quá ' . THOI_GIAN_MO_LAI_PHUT . ' phút sau giờ hết, không mở lại bài được.');
                }
                if ($so_phut > SO_PHUT_GIA_HAN_TOI_DA && !$ma_gv_dong_y) {
                    throw new RuntimeException('Mở lại bài với hơn ' . SO_PHUT_GIA_HAN_TOI_DA . ' phút làm tiếp. ' . $thong_bao_can_gv);
                }
                $moc_het_gio_goc = strtotime($luot_thi['bat_dau']) + $thoi_luong * 60;
                $so_phut_cong_tong = max((int)$luot_thi['cong_them_phut'], (int)ceil((time() + $so_phut * 60 - $moc_het_gio_goc) / 60));
                // Hủy phần thống kê câu hỏi đã cộng lúc nộp trước đó (nộp lại sẽ cộng lại, tránh đếm đôi)
                q('UPDATE cau_hoi c JOIN bai_lam_chi_tiet b ON b.cau_hoi_id = c.id
                   SET c.so_luot_tra_loi = GREATEST(0, c.so_luot_tra_loi - 1), c.so_luot_dung = GREATEST(0, c.so_luot_dung - b.dung)
                   WHERE b.luot_thi_id = ? AND b.dap_an_id IS NOT NULL', [(int)$luot_thi['id']]);
                q(
                    'UPDATE luot_thi SET nop_luc = NULL, nop_kieu = NULL, diem = NULL, so_cau_dung = NULL,
                     bi_khoa = 0, ket_noi_cuoi = NOW(), mo_lai_so_lan = mo_lai_so_lan + 1, cong_them_phut = ? WHERE id = ?',
                    [$so_phut_cong_tong, (int)$luot_thi['id']]
                );
                $loai_su_co = "Mở lại bài thi ($so_phut phút)";
                $ket_qua_xu_ly = "Điểm cũ bị hủy; sinh viên làm tiếp từ bài đã lưu, còn $so_phut phút";
            }
        }

        q(
            'INSERT INTO su_co (ca_thi_id, sinh_vien_id, loai, ly_do, nguoi_xu_ly_id, so_phut, pham_vi, giang_vien_dong_y_id, ket_qua)
             VALUES (?,?,?,?,?,?,?,?,?)',
            [$ma_ca_thi, $pham_vi === 'mot_sv' ? $ma_sv : null, $loai_su_co, $ly_do, $ma_can_bo, $so_phut ?: null, $pham_vi, $ma_gv_dong_y ?: null, $ket_qua_xu_ly]
        );
        db()->commit();
    } catch (RuntimeException $loi_nghiep_vu) {
        db()->rollBack();
        return [false, $loi_nghiep_vu->getMessage()];
    } catch (Throwable $loi_he_thong) {
        db()->rollBack();
        throw $loi_he_thong;
    }

    log_action('Xử lý sự cố khi thi', "$loai_su_co · {$ky_thi['ma']} ca #$ma_ca_thi · $doi_tuong_log", $ma_can_bo);
    return [true, "Đã xử lý: $loai_su_co. $ket_qua_xu_ly."];
}

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon] = chon_ky_thi_va_ca_thi();
$ma_ca_thi = $ca_thi_dang_chon ? (int)$ca_thi_dang_chon['id'] : 0;
$ma_ky_thi = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['id'] : 0;
$ma_sv_chon = (int)post('sv');
$duong_dan_quay_lai = 'su_co.php?' . http_build_query(array_filter(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi, 'sv' => $ma_sv_chon]));

if (!$ky_thi_dang_chon || !$ca_thi_dang_chon) {
    flash('err', 'Chưa chọn ca thi.');
    chuyen_trang_can_bo('su_co.php');
}

$ly_do = trim(post('ly_do'));
$ma_gv_dong_y = 0;
$loi = null;

if ($ly_do === '' || mb_strlen($ly_do) > 255) {
    $loi = 'Hãy nhập lý do xử lý cụ thể (tối đa 255 ký tự).';
} elseif (empty($_POST['khach_quan'])) {
    $loi = 'Hãy tích xác nhận đây là sự cố khách quan.';
} elseif (!empty($_POST['gv_dong_y'])) {
    $giang_vien = fetch_one(
        "SELECT u.id FROM users u
         WHERE u.id = ? AND u.vai_tro = 'giang_vien'
           AND (
               u.id = ?
               OR EXISTS (SELECT 1 FROM phan_cong pc WHERE pc.user_id = u.id AND pc.hoc_phan_id = ?)
               OR EXISTS (SELECT 1 FROM lop_hoc_phan lhp JOIN ky_thi kt ON kt.lop_hoc_phan_id = lhp.id WHERE kt.id = ? AND lhp.giang_vien_id = u.id)
           )",
        [(int)post('gv_id'), (int)($ky_thi_dang_chon['giang_vien_id'] ?? 0), (int)($ky_thi_dang_chon['hoc_phan_id'] ?? 0), $ma_ky_thi]
    );
    if (!$giang_vien) {
        $loi = 'Giảng viên được chọn không phụ trách kỳ thi này.';
    } else {
        $ma_gv_dong_y = (int)$giang_vien['id'];
    }
}

if (!$loi) {
    [$thanh_cong, $thong_bao] = thuc_hien_xu_ly_su_co(
        $ky_thi_dang_chon,
        $ca_thi_dang_chon,
        $ma_sv_chon,
        post('hanh_dong'),
        post('pham_vi'),
        (int)post('so_phut'),
        $ly_do,
        $ma_gv_dong_y,
        $ma_can_bo
    );
    if ($thanh_cong) {
        flash('ok', $thong_bao);
        chuyen_trang_can_bo($duong_dan_quay_lai);
    }
    $loi = $thong_bao;
}

$_SESSION['du_lieu_cu_su_co'] = $_POST;
flash('err', $loi);
chuyen_trang_can_bo($duong_dan_quay_lai);
