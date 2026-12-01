<?php
declare(strict_types=1);

/**
 * Chức năng giảng viên – Phòng thi và bảng điểm (xử lý dữ liệu).
 * Mọi SQL dùng prepared statement (PDO).
 * Dùng các bảng: ky_thi, lop_hoc_phan, sinh_vien, lop_sinh_vien, bai_lam, de_thi_cau_hoi (xem phong_thi.sql).
 */

require_once __DIR__ . '/ham_thong_ke.php';

const GV_TT_KY_THI = [
    'nhap'      => 'Bản nháp',
    'cho_duyet' => 'Chờ Trưởng khoa duyệt',
    'da_duyet'  => 'Đã duyệt',
    'tu_choi'   => 'Bị từ chối',
];
const GV_THOI_LUONG_MIN = 5;
const GV_THOI_LUONG_MAX = 300;
const GV_LAN_THI_MAX    = 10;
const GV_SO_CAU_MAX     = 200;

/** Lớp học phần do giảng viên đang đăng nhập phụ trách. */
function gv_lop_phan_cong(): array
{
    $st = gv_db()->prepare(
        'SELECT l.id, l.ma_lop, l.ten_lop, l.mon_hoc_id, m.ten_mon
           FROM lop_hoc_phan l
           JOIN mon_hoc m ON m.id = l.mon_hoc_id
          WHERE l.giang_vien_id = ?
          ORDER BY l.ma_lop'
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Giá trị ban đầu của form tạo kỳ thi. */
function gv_ky_thi_mac_dinh(): array
{
    return [
        'mon_hoc_id' => 0, 'lop_hoc_phan_id' => 0, 'thoi_luong' => '', 'so_lan_thi' => '',
        'xao_tron_cau_hoi' => 0, 'xao_tron_dap_an' => 0, 'xem_dap_an' => 0, 'quan_trong' => 0,
        'so' => ['nhan_biet' => '', 'thong_hieu' => '', 'van_dung' => ''],
    ];
}

/** Chuyển một dòng ky_thi trong CSDL thành giá trị cho form. */
function gv_ky_thi_thanh_form(array $kt): array
{
    $v = gv_ky_thi_mac_dinh();
    foreach (['mon_hoc_id', 'lop_hoc_phan_id', 'thoi_luong', 'so_lan_thi', 'xao_tron_cau_hoi', 'xao_tron_dap_an', 'xem_dap_an', 'quan_trong'] as $c) {
        $v[$c] = (int)$kt[$c];
    }
    foreach (array_keys(GV_MUC_DO) as $k) {
        $v['so'][$k] = (string)(int)$kt['so_' . $k];
    }
    return $v;
}

/**
 * Kiểm tra dữ liệu form kỳ thi. Trả về [lỗi, dữ liệu].
 * Thiếu câu ở bất kỳ mức độ nào thì chặn lưu, không bù từ mức độ khác.
 */
function gv_kiem_tra_ky_thi(array $in, array $mon_ids, array $lops): array
{
    $loi = [];

    $mon = (int)($in['mon_hoc_id'] ?? 0);
    if (!in_array($mon, $mon_ids, true)) {
        $loi['mon'] = 'Hãy chọn môn học được phân công.';
    }

    $lop_id = (int)($in['lop_hoc_phan_id'] ?? 0);
    $lop = null;
    foreach ($lops as $l) {
        if ((int)$l['id'] === $lop_id) {
            $lop = $l;
        }
    }
    if ($lop === null) {
        $loi['lop'] = 'Hãy chọn lớp học phần bạn phụ trách.';
    } elseif ($mon > 0 && (int)$lop['mon_hoc_id'] !== $mon) {
        $loi['lop'] = 'Lớp học phần không thuộc môn học đã chọn.';
    }

    $tl = trim((string)($in['thoi_luong'] ?? ''));
    $thoi_luong = ctype_digit($tl) ? (int)$tl : 0;
    if ($thoi_luong < GV_THOI_LUONG_MIN || $thoi_luong > GV_THOI_LUONG_MAX) {
        $loi['thoi_luong'] = 'Thời lượng làm bài phải từ ' . GV_THOI_LUONG_MIN . ' đến ' . GV_THOI_LUONG_MAX . ' phút.';
    }

    $sl = trim((string)($in['so_lan_thi'] ?? ''));
    $so_lan = ctype_digit($sl) ? (int)$sl : 0;
    if ($so_lan < 1 || $so_lan > GV_LAN_THI_MAX) {
        $loi['so_lan_thi'] = 'Số lần được thi phải từ 1 đến ' . GV_LAN_THI_MAX . '.';
    }

    $tho = is_array($in['so'] ?? null) ? $in['so'] : [];
    $hien = [];
    $ma_tran = [];
    $tong = 0;
    $so_hop_le = true;
    foreach (GV_MUC_DO as $k => $ten) {
        $raw = trim((string)($tho[$k] ?? ''));
        $hien[$k] = $raw;
        if ($raw === '') {
            $raw = '0';
        }
        if (!ctype_digit($raw) || (int)$raw > GV_SO_CAU_MAX) {
            $loi['so_' . $k] = "Số câu mức $ten phải là số nguyên từ 0 đến " . GV_SO_CAU_MAX . '.';
            $so_hop_le = false;
            $ma_tran[$k] = 0;
        } else {
            $ma_tran[$k] = (int)$raw;
            $tong += $ma_tran[$k];
        }
    }
    if ($so_hop_le && $tong < 1) {
        $loi['tong'] = 'Tổng số câu của đề phải từ 1 câu trở lên.';
    }
    if ($so_hop_le && $tong >= 1 && !isset($loi['mon'])) {
        $kha = gv_so_cau_kha_dung($mon);
        $thieu = [];
        foreach (GV_MUC_DO as $k => $ten) {
            if ($ma_tran[$k] > $kha[$k]) {
                $thieu[] = "$ten cần {$ma_tran[$k]}, hiện có {$kha[$k]}";
            }
        }
        if ($thieu) {
            $loi['ma_tran'] = 'Thiếu câu, không thể lưu: ' . implode('; ', $thieu)
                . '. Đề không bù câu từ mức độ khác, hãy bổ sung câu hỏi hoặc giảm số câu yêu cầu.';
        }
    }

    return [$loi, [
        'mon_hoc_id' => $mon, 'lop_hoc_phan_id' => $lop_id, 'thoi_luong' => $thoi_luong, 'so_lan_thi' => $so_lan,
        'xao_tron_cau_hoi' => !empty($in['xao_tron_cau_hoi']) ? 1 : 0,
        'xao_tron_dap_an'  => !empty($in['xao_tron_dap_an']) ? 1 : 0,
        'xem_dap_an'       => !empty($in['xem_dap_an']) ? 1 : 0,
        'quan_trong'       => !empty($in['quan_trong']) ? 1 : 0,
        'so' => $hien, 'ma_tran' => $ma_tran,
    ]];
}

/**
 * Lưu kỳ thi (thêm mới hoặc sửa) và chọn ngẫu nhiên câu hỏi cho đề theo ma trận.
 * Chỉ sửa được kỳ thi ở trạng thái nháp hoặc bị từ chối. Trả về mã kỳ thi.
 */
function gv_luu_ky_thi(array $d, ?int $id, string $trang_thai): int
{
    $db = gv_db();
    $khoa_dong = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $db->beginTransaction();
    try {
        $st = $db->prepare(
            'SELECT m.ten_mon, l.ma_lop FROM lop_hoc_phan l JOIN mon_hoc m ON m.id = l.mon_hoc_id WHERE l.id = ?'
        );
        gv_bind($st, [$d['lop_hoc_phan_id']]);
        $st->execute();
        $ten_lop = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ten_lop) {
            throw new RuntimeException('Không tìm thấy lớp học phần.');
        }
        $ten = 'Kỳ thi ' . $ten_lop['ten_mon'] . ' – ' . $ten_lop['ma_lop'];
        $gia_tri = [
            $ten, $d['mon_hoc_id'], $d['lop_hoc_phan_id'], $d['thoi_luong'], $d['so_lan_thi'],
            $d['xao_tron_cau_hoi'], $d['xao_tron_dap_an'], $d['xem_dap_an'], $d['quan_trong'],
            $d['ma_tran']['nhan_biet'], $d['ma_tran']['thong_hieu'], $d['ma_tran']['van_dung'], $trang_thai,
        ];

        if ($id !== null) {
            $st = $db->prepare('SELECT trang_thai, nguoi_tao_id FROM ky_thi WHERE id = ?' . $khoa_dong);
            gv_bind($st, [$id]);
            $st->execute();
            $cu = $st->fetch(PDO::FETCH_ASSOC);
            if (!$cu || (int)$cu['nguoi_tao_id'] !== gv_user_id() || !in_array($cu['trang_thai'], ['nhap', 'tu_choi'], true)) {
                throw new RuntimeException('Không sửa được kỳ thi này.');
            }
            $st = $db->prepare(
                'UPDATE ky_thi SET ten_ky_thi = ?, mon_hoc_id = ?, lop_hoc_phan_id = ?, thoi_luong = ?, so_lan_thi = ?,
                        xao_tron_cau_hoi = ?, xao_tron_dap_an = ?, xem_dap_an = ?, quan_trong = ?,
                        so_nhan_biet = ?, so_thong_hieu = ?, so_van_dung = ?, trang_thai = ?, ngay_sua = CURRENT_TIMESTAMP
                  WHERE id = ?'
            );
            gv_bind($st, array_merge($gia_tri, [$id]));
            $st->execute();
            $st = $db->prepare('DELETE FROM de_thi_cau_hoi WHERE ky_thi_id = ?');
            gv_bind($st, [$id]);
            $st->execute();
            $kid = $id;
        } else {
            $st = $db->prepare(
                'INSERT INTO ky_thi (ten_ky_thi, mon_hoc_id, lop_hoc_phan_id, thoi_luong, so_lan_thi,
                        xao_tron_cau_hoi, xao_tron_dap_an, xem_dap_an, quan_trong,
                        so_nhan_biet, so_thong_hieu, so_van_dung, trang_thai, nguoi_tao_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            gv_bind($st, array_merge($gia_tri, [gv_user_id()]));
            $st->execute();
            $kid = (int)$db->lastInsertId();
        }

        // Chọn ngẫu nhiên câu hỏi cho từng mức độ; thiếu câu thì dừng, không bù mức độ khác
        $them = $db->prepare('INSERT INTO de_thi_cau_hoi (ky_thi_id, cau_hoi_id) VALUES (?, ?)');
        foreach (array_keys(GV_MUC_DO) as $k) {
            $can = (int)$d['ma_tran'][$k];
            if ($can <= 0) {
                continue;
            }
            $st = $db->prepare(
                "SELECT c.id FROM cau_hoi c
                  WHERE c.mon_hoc_id = ? AND c.muc_do = ? AND c.trang_thai = 'hien'
                    AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)"
            );
            gv_bind($st, [$d['mon_hoc_id'], $k]);
            $st->execute();
            $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            if (count($ids) < $can) {
                throw new RuntimeException('Không đủ câu hỏi ở một mức độ.');
            }
            shuffle($ids);
            foreach (array_slice($ids, 0, $can) as $cid) {
                gv_bind($them, [$kid, $cid]);
                $them->execute();
            }
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    return $kid;
}

/** Lấy một kỳ thi do giảng viên đang đăng nhập tạo. */
function gv_lay_ky_thi(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $st = gv_db()->prepare('SELECT * FROM ky_thi WHERE id = ? AND nguoi_tao_id = ?');
    gv_bind($st, [$id, gv_user_id()]);
    $st->execute();
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function gv_ky_thi_sua_duoc(array $kt): bool
{
    return in_array($kt['trang_thai'], ['nhap', 'tu_choi'], true);
}

/** Danh sách kỳ thi của giảng viên (mới nhất trước). */
function gv_ds_ky_thi(): array
{
    $st = gv_db()->prepare(
        'SELECT k.id, k.ten_ky_thi, k.lop_hoc_phan_id, k.thoi_luong, k.so_lan_thi, k.trang_thai, k.quan_trong, k.ngay_tao,
                (k.so_nhan_biet + k.so_thong_hieu + k.so_van_dung) AS tong_cau,
                m.ten_mon, l.ma_lop,
                (SELECT COUNT(*) FROM bai_lam b WHERE b.ky_thi_id = k.id) AS so_bai
           FROM ky_thi k
           JOIN mon_hoc m ON m.id = k.mon_hoc_id
           JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id
          WHERE k.nguoi_tao_id = ?
          ORDER BY k.id DESC
          LIMIT 50'
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Gửi Trưởng khoa duyệt một kỳ thi đã lưu. Trả về [thành công, thông báo]. */
function gv_gui_duyet_ky_thi(int $id): array
{
    $kt = gv_lay_ky_thi($id);
    if ($kt === null) {
        return [false, 'Không tìm thấy kỳ thi.'];
    }
    if (!gv_ky_thi_sua_duoc($kt)) {
        return [false, 'Chỉ gửi duyệt được bản nháp hoặc kỳ thi bị từ chối.'];
    }
    $tong = (int)$kt['so_nhan_biet'] + (int)$kt['so_thong_hieu'] + (int)$kt['so_van_dung'];
    $st = gv_db()->prepare(
        "SELECT COUNT(*) FROM de_thi_cau_hoi d JOIN cau_hoi c ON c.id = d.cau_hoi_id
          WHERE d.ky_thi_id = ? AND c.trang_thai = 'hien'"
    );
    gv_bind($st, [$id]);
    $st->execute();
    if ((int)$st->fetchColumn() < $tong) {
        return [false, 'Có câu trong đề đã bị ẩn hoặc xóa. Hãy mở kỳ thi, bấm Lưu kỳ thi để chọn lại câu hỏi rồi gửi duyệt.'];
    }
    $st = gv_db()->prepare("UPDATE ky_thi SET trang_thai = 'cho_duyet', ngay_sua = CURRENT_TIMESTAMP WHERE id = ?");
    gv_bind($st, [$id]);
    $st->execute();
    return [true, 'Đã gửi Trưởng khoa duyệt.'];
}

/** Xóa kỳ thi ở trạng thái nháp hoặc bị từ chối (chưa có bài làm). */
function gv_xoa_ky_thi(int $id): bool
{
    $kt = gv_lay_ky_thi($id);
    if ($kt === null || !gv_ky_thi_sua_duoc($kt)) {
        return false;
    }
    $db = gv_db();
    $db->beginTransaction();
    try {
        $st = $db->prepare('DELETE FROM de_thi_cau_hoi WHERE ky_thi_id = ?');
        gv_bind($st, [$id]);
        $st->execute();
        $st = $db->prepare('DELETE FROM ky_thi WHERE id = ?');
        gv_bind($st, [$id]);
        $st->execute();
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    return true;
}

/** Các kỳ thi đã duyệt của giảng viên, dùng cho ô chọn kỳ thi ở phần bảng điểm. */
function gv_ky_thi_da_duyet(): array
{
    $st = gv_db()->prepare(
        "SELECT id, ten_ky_thi, lop_hoc_phan_id, ngay_tao FROM ky_thi
          WHERE nguoi_tao_id = ? AND trang_thai = 'da_duyet' ORDER BY id DESC"
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Bảng điểm một kỳ thi của một lớp học phần: mọi sinh viên trong lớp, điểm cao nhất của từng người.
 * Trả về null nếu lớp hoặc kỳ thi không thuộc giảng viên / kỳ thi chưa được duyệt.
 */
function gv_bang_diem(int $lop_id, int $ky_thi_id): ?array
{
    $st = gv_db()->prepare(
        "SELECT k.id, k.ten_ky_thi, k.so_lan_thi, l.ma_lop
           FROM ky_thi k JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id
          WHERE k.id = ? AND k.lop_hoc_phan_id = ? AND k.nguoi_tao_id = ? AND l.giang_vien_id = ?
            AND k.trang_thai = 'da_duyet'"
    );
    gv_bind($st, [$ky_thi_id, $lop_id, gv_user_id(), gv_user_id()]);
    $st->execute();
    $kt = $st->fetch(PDO::FETCH_ASSOC);
    if (!$kt) {
        return null;
    }

    $st = gv_db()->prepare(
        'SELECT s.id, s.ma_sinh_vien, s.ho_ten,
                (SELECT MAX(b.diem) FROM bai_lam b WHERE b.ky_thi_id = ? AND b.sinh_vien_id = s.id) AS diem,
                (SELECT COUNT(*) FROM bai_lam b WHERE b.ky_thi_id = ? AND b.sinh_vien_id = s.id) AS so_lan
           FROM lop_sinh_vien x
           JOIN sinh_vien s ON s.id = x.sinh_vien_id
          WHERE x.lop_hoc_phan_id = ?
          ORDER BY s.ma_sinh_vien'
    );
    gv_bind($st, [$ky_thi_id, $ky_thi_id, $lop_id]);
    $st->execute();
    $ds = $st->fetchAll(PDO::FETCH_ASSOC);

    $diem = [];
    foreach ($ds as $r) {
        if ($r['diem'] !== null) {
            $diem[] = (float)$r['diem'];
        }
    }
    return [
        'ky_thi' => $kt,
        'ds'     => $ds,
        'tong_sv'   => count($ds),
        'da_thi'    => count($diem),
        'trung_binh' => $diem ? array_sum($diem) / count($diem) : null,
        'cao_nhat'   => $diem ? max($diem) : null,
        'thap_nhat'  => $diem ? min($diem) : null,
    ];
}

/** Hiển thị điểm theo kiểu Việt Nam: 8,50. */
function gv_dinh_dang_diem(?float $d): string
{
    return $d === null ? '—' : number_format($d, 2, ',', '.');
}
