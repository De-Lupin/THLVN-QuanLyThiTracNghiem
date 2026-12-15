<?php
declare(strict_types=1);

/**
 * Hàm dùng chung cho khu vực Sinh viên (public/sinh-vien/*).
 * Dùng chung PDO, session, CSRF, auth từ app/bootstrap.php.
 */
require_once __DIR__ . '/bootstrap.php';

function sv_chuyen_trang(string $duongDan): never
{
    header('Location: ' . $duongDan);
    exit;
}

function sv_dinh_dang_thoi_gian(?string $chuoi): string
{
    return $chuoi ? date('H:i d/m/Y', strtotime($chuoi)) : '—';
}

function sv_dinh_dang_ngay(?string $chuoi): string
{
    return $chuoi ? date('d/m/Y', strtotime($chuoi)) : '—';
}

function sv_khoang_gio_thi(array $kyThi): string
{
    if (!empty($kyThi['gio_mo']) && !empty($kyThi['gio_dong'])) {
        return substr($kyThi['gio_mo'], 0, 5) . '–' . substr($kyThi['gio_dong'], 0, 5);
    }
    return 'Chưa xếp ca';
}

function sv_ten_nhom_ky_thi(string $nhom): string
{
    return NHOM_KY_THI[$nhom] ?? $nhom;
}

function sv_ten_loai_ky_thi(string $loai): string
{
    return LOAI_KY_THI[$loai] ?? $loai;
}

function sv_ho_so(int $svId): ?array
{
    return fetch_one(
        'SELECT u.*, kh.ten AS ten_khoa FROM users u LEFT JOIN khoa kh ON kh.id = u.khoa_id WHERE u.id = ?',
        [$svId]
    );
}

function sv_hoc_ky_hien_tai(): ?array
{
    return fetch_one('SELECT * FROM hoc_ky WHERE hien_tai = 1 LIMIT 1');
}

function sv_so_lop_hoc_phan(int $svId): int
{
    return (int)fetch_val('SELECT COUNT(*) FROM lop_sinh_vien WHERE sinh_vien_id = ?', [$svId]);
}

/**
 * Lấy tất cả kỳ thi của sinh viên (qua danh sách dự thi `du_thi` hoặc danh sách `lop_sinh_vien`).
 */
function sv_tat_ca_ky_thi(int $svId): array
{
    $sql = "SELECT k.*, hp.ten AS ten_mon, lhp.ten AS ten_lop_hoc_phan, gv.ho_ten AS ten_giao_vien,
                   d.trang_thai AS trang_thai_du_thi, d.du_dieu_kien, d.ca_thi_id AS ca_duoc_gan,
                   ca.id AS ca_thi_id, ca.phong AS ten_phong_thi, ca.ngay AS ca_ngay, ca.gio_mo, ca.gio_dong,
                   TIMESTAMP(ca.ngay, ca.gio_mo) AS gio_bat_dau,
                   TIMESTAMP(ca.ngay, ca.gio_dong) AS gio_ket_thuc,
                   lt.id AS luot_thi_id, lt.bat_dau AS gio_bat_dau_lam, lt.nop_luc AS gio_nop_bai,
                   lt.so_cau_dung, lt.diem, lt.bi_khoa, lt.cong_them_phut,
                   COALESCE(NULLIF((SELECT COUNT(*) FROM de_thi_cau_hoi dt WHERE dt.ky_thi_id = k.id), 0), k.so_cau) AS so_cau_hoi
            FROM ky_thi k
            LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
            LEFT JOIN lop_hoc_phan lhp ON lhp.id = k.lop_hoc_phan_id
            LEFT JOIN users gv ON gv.id = k.giang_vien_id
            LEFT JOIN du_thi d ON d.ky_thi_id = k.id AND d.sinh_vien_id = ?
            LEFT JOIN ca_thi ca ON ca.id = COALESCE(
                d.ca_thi_id,
                (SELECT c2.id FROM ca_thi c2 WHERE c2.ky_thi_id = k.id
                 ORDER BY TIMESTAMP(c2.ngay, c2.gio_dong) >= NOW() DESC, c2.ngay ASC, c2.gio_mo ASC LIMIT 1)
            )
            LEFT JOIN luot_thi lt ON lt.id = (
                SELECT MAX(l2.id) FROM luot_thi l2 WHERE l2.ky_thi_id = k.id AND l2.sinh_vien_id = ?
            )
            WHERE k.trang_thai IN ('da_duyet', 'da_khoa')
              AND ((d.id IS NOT NULL AND d.trang_thai <> 'da_loai')
                   OR (d.id IS NULL AND k.lop_hoc_phan_id IN (SELECT lop_hoc_phan_id FROM lop_sinh_vien WHERE sinh_vien_id = ?)))
            ORDER BY gio_bat_dau IS NULL, gio_bat_dau ASC, k.id DESC";
    return fetch_all($sql, [$svId, $svId, $svId]);
}

function sv_lay_ky_thi(int $kyThiId, int $svId): ?array
{
    foreach (sv_tat_ca_ky_thi($svId) as $kt) {
        if ((int)$kt['id'] === $kyThiId) {
            return $kt;
        }
    }
    return null;
}

/** Phân loại: 'hoan_thanh' | 'den_gio' | 'sap_toi' | 'da_ket_thuc'. */
function sv_phan_loai_ky_thi(array $kt): string
{
    if (!empty($kt['gio_nop_bai'])) {
        return 'hoan_thanh';
    }
    if (!empty($kt['gio_bat_dau_lam'])) {
        return 'den_gio';
    }
    if ($kt['trang_thai'] === 'da_khoa') {
        return 'da_ket_thuc';
    }
    if (empty($kt['gio_bat_dau'])) {
        return 'sap_toi';
    }
    $now = time();
    if ($now < strtotime($kt['gio_bat_dau'])) {
        return 'sap_toi';
    }
    if ($now <= strtotime($kt['gio_ket_thuc'])) {
        return 'den_gio';
    }
    return 'da_ket_thuc';
}

function sv_duoc_phep_vao_thi(array $kt): bool
{
    if ($kt['trang_thai'] !== 'da_duyet' || empty($kt['gio_bat_dau'])) {
        return false;
    }
    // Phải có tên trong danh sách dự thi đã được cán bộ duyệt và đủ điều kiện
    if ($kt['trang_thai_du_thi'] !== 'da_duyet' || !(int)$kt['du_dieu_kien']) {
        return false;
    }
    $now = time();
    return $now >= strtotime($kt['gio_bat_dau']) && $now <= strtotime($kt['gio_ket_thuc']);
}

function sv_so_giay_con_lai_den_gio_thi(array $kt): int
{
    if (empty($kt['gio_bat_dau'])) {
        return 0;
    }
    return max(0, strtotime($kt['gio_bat_dau']) - time());
}

function sv_lay_luot_thi_hien_tai(int $kyThiId, int $svId): ?array
{
    return fetch_one(
        'SELECT * FROM luot_thi WHERE ky_thi_id = ? AND sinh_vien_id = ? ORDER BY id DESC LIMIT 1',
        [$kyThiId, $svId]
    );
}

/** Lấy danh sách câu hỏi kèm 4 đáp án cho kỳ thi (ưu tiên đề đã chọn trong de_thi_cau_hoi). */
function sv_ds_cau_hoi_de(array $kt, int $svId): array
{
    $cauHois = fetch_all(
        "SELECT c.id, c.noi_dung, c.hinh_anh, c.giai_thich
         FROM de_thi_cau_hoi dt
         JOIN cau_hoi c ON c.id = dt.cau_hoi_id
         WHERE dt.ky_thi_id = ?
         ORDER BY c.id",
        [(int)$kt['id']]
    );
    if (!$cauHois && !empty($kt['hoc_phan_id'])) {
        $limit = max(1, (int)$kt['so_cau']);
        $cauHois = fetch_all(
            "SELECT id, noi_dung, hinh_anh, giai_thich
             FROM cau_hoi
             WHERE hoc_phan_id = ? AND trang_thai = 'dang_dung'
             ORDER BY id LIMIT $limit",
            [(int)$kt['hoc_phan_id']]
        );
    }
    if (!$cauHois) {
        return [];
    }

    $ids = array_map(static fn($r) => (int)$r['id'], $cauHois);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $dapAns = fetch_all("SELECT id, cau_hoi_id, thu_tu, noi_dung, dung FROM dap_an WHERE cau_hoi_id IN ($marks) ORDER BY thu_tu", $ids);
    $theoCau = [];
    foreach ($dapAns as $da) {
        $theoCau[(int)$da['cau_hoi_id']][] = $da;
    }

    foreach ($cauHois as &$c) {
        $opts = $theoCau[(int)$c['id']] ?? [];
        if (!empty($kt['xao_tron_dap_an']) && count($opts) > 1) {
            mt_srand((int)$kt['id'] * 10007 + $svId * 97 + (int)$c['id']);
            shuffle($opts);
        }
        $c['dap_an'] = $opts;
    }
    unset($c);

    if (!empty($kt['xao_tron_cau_hoi']) && count($cauHois) > 1) {
        mt_srand((int)$kt['id'] * 100003 + $svId);
        shuffle($cauHois);
    }
    mt_srand();
    return $cauHois;
}

function sv_ds_thong_bao(int $svId, int $gioiHan = 0): array
{
    $limitSql = $gioiHan > 0 ? ' LIMIT ' . (int)$gioiHan : '';
    return fetch_all(
        "SELECT tb.*, COALESCE(u.ho_ten, 'Nhà trường') AS ten_nguoi_gui,
                (SELECT COUNT(*) FROM thong_bao_da_doc d WHERE d.thong_bao_id = tb.id AND d.sinh_vien_id = ?) AS da_doc
         FROM thong_bao tb
         LEFT JOIN users u ON u.id = tb.nguoi_gui_id
         WHERE tb.hoc_phan_id IS NULL
            OR tb.hoc_phan_id IN (
                SELECT lhp.hoc_phan_id FROM lop_sinh_vien ls
                JOIN lop_hoc_phan lhp ON lhp.id = ls.lop_hoc_phan_id
                WHERE ls.sinh_vien_id = ?
            )
         ORDER BY tb.created_at DESC" . $limitSql,
        [$svId, $svId]
    );
}

function sv_cham_diem_luot_thi(array $luotThi, array $kt, string $nopKieu = 'thu_cong'): void
{
    $tongSoCau = (int)fetch_val('SELECT COUNT(*) FROM de_thi_cau_hoi WHERE ky_thi_id = ?', [(int)$kt['id']]);
    if ($tongSoCau <= 0) {
        $tongSoCau = max(1, (int)$kt['so_cau']);
    }

    $soCauDung = (int)fetch_val(
        'SELECT COUNT(*) FROM bai_lam_chi_tiet b
         JOIN dap_an d ON d.id = b.dap_an_id
         WHERE b.luot_thi_id = ? AND d.dung = 1',
        [(int)$luotThi['id']]
    );

    $diem = $tongSoCau > 0 ? round($soCauDung / $tongSoCau * 10, 2) : 0.0;
    $daNop = q(
        'UPDATE luot_thi SET nop_luc = NOW(), nop_kieu = ?, so_cau_dung = ?, diem = ? WHERE id = ? AND nop_luc IS NULL',
        [$nopKieu, $soCauDung, $diem, (int)$luotThi['id']]
    )->rowCount();
    if ($daNop < 1) {
        return;   // đã được nộp trước đó: không cộng thống kê lần nữa
    }

    // Đồng bộ thống kê câu hỏi — chỉ tính câu ĐÃ trả lời (câu bỏ trống không tính là một lượt trả lời)
    q(
        'UPDATE cau_hoi c
         JOIN bai_lam_chi_tiet b ON b.cau_hoi_id = c.id
         SET c.so_luot_tra_loi = c.so_luot_tra_loi + 1,
             c.so_luot_dung = c.so_luot_dung + b.dung
         WHERE b.luot_thi_id = ? AND b.dap_an_id IS NOT NULL',
        [(int)$luotThi['id']]
    );
}

/**
 * Lý do chưa vào được phòng thi (rỗng nếu được vào). Dùng cho phòng chờ để sinh viên biết rõ nguyên nhân.
 */
function sv_ly_do_chua_vao_thi(array $kt): string
{
    if ($kt['trang_thai'] === 'da_khoa') {
        return 'Kỳ thi đã bị khóa.';
    }
    if ($kt['trang_thai'] !== 'da_duyet') {
        return 'Kỳ thi chưa được duyệt.';
    }
    if (empty($kt['gio_bat_dau'])) {
        return 'Bạn chưa được xếp vào ca thi nào.';
    }
    if (($kt['trang_thai_du_thi'] ?? null) !== 'da_duyet') {
        return 'Bạn chưa được cán bộ coi thi duyệt vào ca thi này. Vui lòng liên hệ cán bộ coi thi.';
    }
    if (!(int)$kt['du_dieu_kien']) {
        return 'Bạn chưa đủ điều kiện dự thi. Vui lòng liên hệ khoa.';
    }
    $now = time();
    if ($now > strtotime($kt['gio_ket_thuc'])) {
        return 'Ca thi đã đóng.';
    }
    if ($now < strtotime($kt['gio_bat_dau'])) {
        return 'Chưa đến giờ thi.';
    }
    return '';
}

/** Mọi ca thi của kỳ thi đã kết thúc chưa? (không có ca nào = coi như đã kết thúc) */
function sv_da_het_tat_ca_ca_thi(int $kyThiId): bool
{
    return (int)fetch_val(
        'SELECT COUNT(*) FROM ca_thi WHERE ky_thi_id = ? AND TIMESTAMP(ngay, gio_dong) > NOW()',
        [$kyThiId]
    ) === 0;
}

/**
 * Sinh viên đã xác nhận (đọc lưu ý + nhập mã) cho LƯỢT THI HIỆN TẠI chưa?
 * Giá trị lưu trong session = số lượt đã nộp + 1 tại thời điểm xác nhận; nộp bài xong thì không còn khớp,
 * nên thi lại bắt buộc xác nhận / nhập mã lại (không vào thẳng bằng đường dẫn).
 */
function sv_da_xac_nhan_vao_thi(int $kyThiId, int $svId): bool
{
    return (int)($_SESSION['da_xac_nhan_vao_thi'][$kyThiId] ?? 0) === sv_so_luot_da_nop($kyThiId, $svId) + 1;
}

function sv_danh_dau_da_xac_nhan(int $kyThiId, int $svId): void
{
    $_SESSION['da_xac_nhan_vao_thi'][$kyThiId] = sv_so_luot_da_nop($kyThiId, $svId) + 1;
}

/* ----- Khóa nhập sai mã vào phòng: lưu trong CSDL (xóa cookie / đổi trình duyệt cũng không reset được) ----- */

const SV_SO_LAN_NHAP_MA_TOI_DA = 5;
const SV_GIAY_KHOA_NHAP_MA = 60;

function sv_dam_bao_bang_khoa_ma(): void
{
    static $xong = false;
    if ($xong) return;
    q('CREATE TABLE IF NOT EXISTS nhap_ma_phong_sai (
          ky_thi_id INT NOT NULL,
          sinh_vien_id INT NOT NULL,
          so_lan INT NOT NULL DEFAULT 0,
          khoa_den DATETIME DEFAULT NULL,
          PRIMARY KEY (ky_thi_id, sinh_vien_id)
       ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $xong = true;
}

/** Số giây còn bị khóa nhập mã (0 = không bị khóa). */
function sv_giay_con_khoa_nhap_ma(int $kyThiId, int $svId): int
{
    sv_dam_bao_bang_khoa_ma();
    $den = fetch_val('SELECT khoa_den FROM nhap_ma_phong_sai WHERE ky_thi_id = ? AND sinh_vien_id = ?', [$kyThiId, $svId]);
    return $den ? max(0, strtotime((string)$den) - time()) : 0;
}

function sv_ghi_nhan_nhap_ma_sai(int $kyThiId, int $svId): void
{
    sv_dam_bao_bang_khoa_ma();
    q('INSERT INTO nhap_ma_phong_sai (ky_thi_id, sinh_vien_id, so_lan) VALUES (?,?,1)
       ON DUPLICATE KEY UPDATE so_lan = so_lan + 1', [$kyThiId, $svId]);
    $so = (int)fetch_val('SELECT so_lan FROM nhap_ma_phong_sai WHERE ky_thi_id = ? AND sinh_vien_id = ?', [$kyThiId, $svId]);
    if ($so >= SV_SO_LAN_NHAP_MA_TOI_DA) {
        q('UPDATE nhap_ma_phong_sai SET so_lan = 0, khoa_den = DATE_ADD(NOW(), INTERVAL ' . (int)SV_GIAY_KHOA_NHAP_MA . ' SECOND)
           WHERE ky_thi_id = ? AND sinh_vien_id = ?', [$kyThiId, $svId]);
    }
}

function sv_xoa_nhap_ma_sai(int $kyThiId, int $svId): void
{
    sv_dam_bao_bang_khoa_ma();
    q('DELETE FROM nhap_ma_phong_sai WHERE ky_thi_id = ? AND sinh_vien_id = ?', [$kyThiId, $svId]);
}

/** Hạn nộp (timestamp) của một lượt thi = lúc bắt đầu + thời lượng + số phút được cộng thêm. */
function sv_han_nop(array $luotThi, array $kt): int
{
    return strtotime((string)$luotThi['bat_dau']) + ((int)$kt['thoi_luong'] + (int)$luotThi['cong_them_phut']) * 60;
}

/**
 * Tự nộp các bài đã quá hạn (sinh viên đóng trình duyệt / mất mạng). Nộp đáp án đã lưu.
 * Nếu lúc hết giờ máy sinh viên đã im lặng quá 60 giây thì gắn nhãn 'mat_ket_noi', ngược lại 'het_gio'.
 */
function sv_nop_tu_dong_het_han(?int $kyThiId = null): int
{
    $sql = 'SELECT lt.*, k.id AS kt_id, k.so_cau, k.thoi_luong FROM luot_thi lt JOIN ky_thi k ON k.id = lt.ky_thi_id
            WHERE lt.nop_luc IS NULL AND DATE_ADD(lt.bat_dau, INTERVAL (k.thoi_luong + lt.cong_them_phut) MINUTE) <= NOW()';
    $tham = [];
    if ($kyThiId !== null) { $sql .= ' AND lt.ky_thi_id = ?'; $tham[] = $kyThiId; }
    $n = 0;
    foreach (fetch_all($sql, $tham) as $l) {
        $kt = ['id' => $l['kt_id'], 'so_cau' => $l['so_cau'], 'thoi_luong' => $l['thoi_luong']];
        $han = sv_han_nop($l, $kt);
        $kieu = (empty($l['ket_noi_cuoi']) || strtotime((string)$l['ket_noi_cuoi']) < $han - 60) ? 'mat_ket_noi' : 'het_gio';
        sv_cham_diem_luot_thi($l, $kt, $kieu);
        $n++;
    }
    return $n;
}

/** Số lượt đã nộp của sinh viên trong một kỳ thi. */
function sv_so_luot_da_nop(int $kyThiId, int $svId): int
{
    return (int)fetch_val('SELECT COUNT(*) FROM luot_thi WHERE ky_thi_id = ? AND sinh_vien_id = ? AND nop_luc IS NOT NULL', [$kyThiId, $svId]);
}

/** Ghi nhận tín hiệu kết nối của máy sinh viên; nếu im lặng quá 60 giây thì cộng vào thời gian mất kết nối. */
function sv_ghi_nhan_ket_noi(array $luotThi): void
{
    $khoang = empty($luotThi['ket_noi_cuoi']) ? 0 : time() - strtotime((string)$luotThi['ket_noi_cuoi']);
    $them = $khoang > 60 ? (int)floor($khoang / 60) : 0;
    q('UPDATE luot_thi SET ket_noi_cuoi = NOW(), mat_ket_noi_phut = mat_ket_noi_phut + ? WHERE id = ?', [$them, (int)$luotThi['id']]);
}
