<?php
declare(strict_types=1);

/**
 * Chức năng giảng viên – Thống kê ngân hàng câu hỏi (xử lý dữ liệu).
 * Mọi SQL dùng prepared statement (PDO).
 * Đọc từ các bảng: cau_hoi, de_thi_cau_hoi, bai_lam_chi_tiet, ky_thi (xem phong_thi.sql).
 */

require_once __DIR__ . '/ham_ngan_hang.php';

const GV_NGUONG_LUOT = 3;   // cần tối thiểu bấy nhiêu lượt làm bài mới đánh giá chất lượng câu hỏi
const GV_DUNG_THAP   = 30;  // tỉ lệ làm đúng (%) dưới mức này: nên rà soát (đáp án sai hoặc quá khó)
const GV_DUNG_CAO    = 95;  // tỉ lệ làm đúng (%) trên mức này: nên rà soát (quá dễ)
const GV_SO_DONG_TK  = 10;

/** Số câu khả dụng (đang hiện, chưa bị thay bằng bản mới) của một môn, theo từng mức độ. */
function gv_so_cau_kha_dung(int $mon_id): array
{
    $kq = array_fill_keys(array_keys(GV_MUC_DO), 0);
    $st = gv_db()->prepare(
        "SELECT c.muc_do, COUNT(*) AS n
           FROM cau_hoi c
          WHERE c.mon_hoc_id = ? AND c.trang_thai = 'hien'
            AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)
          GROUP BY c.muc_do"
    );
    gv_bind($st, [$mon_id]);
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (isset($kq[$r['muc_do']])) {
            $kq[$r['muc_do']] = (int)$r['n'];
        }
    }
    return $kq;
}

/** Cơ cấu câu hỏi theo mức độ trong phạm vi các môn. Trả về [mức độ => ['hien' => n, 'an' => n]]. */
function gv_tk_co_cau(array $mon_ids): array
{
    $kq = [];
    foreach (array_keys(GV_MUC_DO) as $k) {
        $kq[$k] = ['hien' => 0, 'an' => 0];
    }
    if (!$mon_ids) {
        return $kq;
    }
    $st = gv_db()->prepare(
        "SELECT c.muc_do, c.trang_thai, COUNT(*) AS n
           FROM cau_hoi c
          WHERE c.mon_hoc_id IN (" . gv_marks($mon_ids) . ")
            AND c.trang_thai IN ('hien', 'an')
            AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)
          GROUP BY c.muc_do, c.trang_thai"
    );
    gv_bind($st, $mon_ids);
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (isset($kq[$r['muc_do']][$r['trang_thai']])) {
            $kq[$r['muc_do']][$r['trang_thai']] = (int)$r['n'];
        }
    }
    return $kq;
}

/**
 * Chất lượng câu hỏi: lượt làm, tỉ lệ đúng, số lần dùng trong đề.
 * $chi_ra_soat = true: chỉ lấy câu cần rà soát (đủ lượt làm và tỉ lệ đúng quá thấp hoặc quá cao).
 * Trả về [dòng, tổng].
 */
function gv_tk_chat_luong(array $mon_ids, bool $chi_ra_soat, int $trang): array
{
    if (!$mon_ids) {
        return [[], 0];
    }
    $tu = "FROM cau_hoi c
           LEFT JOIN (SELECT cau_hoi_id, COUNT(*) AS n, COALESCE(SUM(dung), 0) AS d
                        FROM bai_lam_chi_tiet GROUP BY cau_hoi_id) b ON b.cau_hoi_id = c.id
           LEFT JOIN (SELECT cau_hoi_id, COUNT(DISTINCT ky_thi_id) AS so_de
                        FROM de_thi_cau_hoi GROUP BY cau_hoi_id) t ON t.cau_hoi_id = c.id";
    $where = ['c.mon_hoc_id IN (' . gv_marks($mon_ids) . ')',
              "c.trang_thai IN ('hien', 'an')",
              'NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'];
    $p = $mon_ids;
    if ($chi_ra_soat) {
        $where[] = 'COALESCE(b.n, 0) >= ? AND (COALESCE(b.d, 0) * 100 < ? * b.n OR COALESCE(b.d, 0) * 100 > ? * b.n)';
        array_push($p, GV_NGUONG_LUOT, GV_DUNG_THAP, GV_DUNG_CAO);
    }
    $dk = implode(' AND ', $where);

    $st = gv_db()->prepare("SELECT COUNT(*) $tu WHERE $dk");
    gv_bind($st, $p);
    $st->execute();
    $tong = (int)$st->fetchColumn();

    $p[] = GV_SO_DONG_TK;
    $p[] = (max(1, $trang) - 1) * GV_SO_DONG_TK;
    $st = gv_db()->prepare(
        "SELECT c.id, c.ma_cau, c.noi_dung, c.muc_do, c.trang_thai,
                COALESCE(b.n, 0) AS so_bai, COALESCE(b.d, 0) AS so_dung, COALESCE(t.so_de, 0) AS so_de
           $tu
          WHERE $dk
          ORDER BY c.id DESC
          LIMIT ? OFFSET ?"
    );
    gv_bind($st, $p);
    $st->execute();
    return [$st->fetchAll(PDO::FETCH_ASSOC), $tong];
}

/** Tỉ lệ làm đúng (%), hoặc null nếu chưa có lượt làm. */
function gv_tk_ty_le(array $r): ?int
{
    return (int)$r['so_bai'] > 0 ? (int)round((int)$r['so_dung'] * 100 / (int)$r['so_bai']) : null;
}

/** Gợi ý rà soát cho một dòng. Trả về chuỗi, hoặc null nếu chưa cần rà soát. */
function gv_tk_goi_y(array $r): ?string
{
    if ((int)$r['so_bai'] < GV_NGUONG_LUOT) {
        return null;
    }
    $ty_le = (int)$r['so_dung'] * 100 / (int)$r['so_bai'];
    if ($ty_le < GV_DUNG_THAP) {
        return 'Tỉ lệ đúng thấp: kiểm tra lại đáp án đúng và mức độ đã gán.';
    }
    if ($ty_le > GV_DUNG_CAO) {
        return 'Tỉ lệ đúng quá cao: có thể quá dễ so với mức độ đã gán.';
    }
    return null;
}

/**
 * Cảnh báo thiếu câu: đối chiếu ngân hàng câu hỏi với ma trận của kỳ thi gần nhất của từng môn.
 * Trả về ['thieu' => [...], 'chua_co_ky_thi' => [tên môn...], 'du' => [tên môn...]].
 */
function gv_tk_thieu_cau(array $mon_ids): array
{
    $kq = ['thieu' => [], 'chua_co_ky_thi' => [], 'du' => []];
    foreach ($mon_ids as $mon) {
        $st = gv_db()->prepare(
            'SELECT k.id, k.so_nhan_biet, k.so_thong_hieu, k.so_van_dung, m.ten_mon
               FROM ky_thi k JOIN mon_hoc m ON m.id = k.mon_hoc_id
              WHERE k.mon_hoc_id = ? AND k.nguoi_tao_id = ?
              ORDER BY k.id DESC LIMIT 1'
        );
        gv_bind($st, [$mon, gv_user_id()]);
        $st->execute();
        $kt = $st->fetch(PDO::FETCH_ASSOC);
        if (!$kt) {
            $st = gv_db()->prepare('SELECT ten_mon FROM mon_hoc WHERE id = ?');
            gv_bind($st, [$mon]);
            $st->execute();
            $kq['chua_co_ky_thi'][] = (string)$st->fetchColumn();
            continue;
        }
        $kha = gv_so_cau_kha_dung($mon);
        $co_thieu = false;
        foreach (GV_MUC_DO as $k => $ten) {
            $can = (int)$kt['so_' . $k];
            if ($can > $kha[$k]) {
                $co_thieu = true;
                $kq['thieu'][] = [
                    'mon_id' => $mon, 'ten_mon' => $kt['ten_mon'], 'muc_do' => $k, 'ten_muc' => $ten,
                    'can' => $can, 'co' => $kha[$k], 'thieu' => $can - $kha[$k],
                ];
            }
        }
        if (!$co_thieu) {
            $kq['du'][] = (string)$kt['ten_mon'];
        }
    }
    return $kq;
}
