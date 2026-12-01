<?php
declare(strict_types=1);

/**
 * Chức năng giảng viên – Ngân hàng câu hỏi (xử lý dữ liệu).
 * Mọi SQL dùng prepared statement (PDO).
 *
 * ===== CHỖ CẦN KHỚP VỚI CODE CHUNG CỦA NHÓM (chỉ sửa ở 6 hàm ngay bên dưới) =====
 */

/** Trả về đối tượng PDO của dự án. */
function gv_db(): PDO
{
    return db();
}

/** Mã người dùng đang đăng nhập. */
function gv_user_id(): int
{
    $u = current_user();
    return (int)($u['id'] ?? 0);
}

/** Kiểm tra mã CSRF của yêu cầu POST hiện tại. */
function gv_csrf_ok(): bool
{
    return csrf_verify();
}

/** Lấy HTML của csrf_field(), dùng được dù hàm gốc `echo` hay `return`. */
function gv_csrf_field(): string
{
    ob_start();
    $r = csrf_field();
    $o = (string)ob_get_clean();
    return $o . (is_string($r) ? $r : '');
}

/** In ra HTML an toàn qua e() của dự án. */
function gv_e(mixed $v): string
{
    return e((string)$v);
}

/** Ghi nhật ký hoạt động (SCR-014). Bỏ qua nếu dự án chưa có hàm này. */
function gv_ghi_nhat_ky(string $hanh_dong, string $mo_ta): void
{
    if (function_exists('ghi_nhat_ky')) {
        ghi_nhat_ky($hanh_dong, $mo_ta);
    }
}

/* ===================== HẰNG SỐ ===================== */

const GV_MUC_DO = [
    'nhan_biet'  => 'Nhận biết',
    'thong_hieu' => 'Thông hiểu',
    'van_dung'   => 'Vận dụng',
];
const GV_TRANG_THAI = [
    'hien'   => 'Đang hiện',
    'an'     => 'Đã ẩn',
    'da_xoa' => 'Đã xóa',
];
const GV_SO_DONG = 10;
const GV_THU_MUC_ANH = __DIR__ . '/anh_cau_hoi';
const GV_URL_ANH = 'anh_cau_hoi/'; // hình minh họa tải lên

/* ===================== TIỆN ÍCH ===================== */

function gv_flash(string $loai, string $nd): void
{
    $_SESSION['gv_flash'][] = ['loai' => $loai, 'nd' => $nd];
}

function gv_flash_lay(): array
{
    $r = $_SESSION['gv_flash'] ?? [];
    unset($_SESSION['gv_flash']);
    return $r;
}

function gv_chuyen_huong(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function gv_marks(array $mang): string
{
    return implode(',', array_fill(0, count($mang), '?'));
}

function gv_bind(PDOStatement $st, array $tham_so): void
{
    foreach (array_values($tham_so) as $i => $v) {
        $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }
}

/** Giữ lại các tham số lọc hợp lệ từ chuỗi query. */
function gv_giu_query(string $qs): string
{
    parse_str($qs, $a);
    $ok = [];
    foreach (['mon', 'muc_do', 'trang_thai', 'q', 'trang', 'xem'] as $k) {
        if (isset($a[$k]) && is_string($a[$k]) && $a[$k] !== '') {
            $ok[$k] = $a[$k];
        }
    }
    return $ok ? '?' . http_build_query($ok) : '';
}

/** Chuẩn hóa tham số lọc từ $_GET. */
function gv_doc_loc(array $src): array
{
    $muc = (string)($src['muc_do'] ?? '');
    $tt  = (string)($src['trang_thai'] ?? '');
    return [
        'mon'        => (int)($src['mon'] ?? 0),
        'muc_do'     => isset(GV_MUC_DO[$muc]) ? $muc : '',
        'trang_thai' => isset(GV_TRANG_THAI[$tt]) ? $tt : '',
        'q'          => mb_substr(trim((string)($src['q'] ?? '')), 0, 100),
        'trang'      => max(1, (int)($src['trang'] ?? 1)),
    ];
}

function gv_url(array $loc, array $them = []): string
{
    $q = array_merge([
        'mon'        => $loc['mon'] ?: '',
        'muc_do'     => $loc['muc_do'],
        'trang_thai' => $loc['trang_thai'],
        'q'          => $loc['q'],
        'trang'      => $loc['trang'] > 1 ? $loc['trang'] : '',
    ], $them);
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== null);
    return 'giang-vien.php?' . http_build_query(['p' => 'ngan-hang'] + $q);
}

/* ===================== TRUY VẤN ===================== */

/** Các môn được phân công cho giảng viên đang đăng nhập. */
function gv_mon_phan_cong(): array
{
    $st = gv_db()->prepare(
        'SELECT m.id, m.ten_mon
           FROM mon_hoc m
           JOIN phan_cong_mon p ON p.mon_hoc_id = m.id
          WHERE p.giang_vien_id = ?
          ORDER BY m.ten_mon'
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Danh sách câu hỏi theo bộ lọc, có phân trang. Trả về [dòng, tổng]. */
function gv_danh_sach(array $loc, array $mon_ids): array
{
    if (!$mon_ids) {
        return [[], 0];
    }
    $where = ['c.mon_hoc_id IN (' . gv_marks($mon_ids) . ')',
              'NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'];
    $p = $mon_ids;

    if ($loc['mon'] > 0 && in_array($loc['mon'], $mon_ids, true)) {
        $where[] = 'c.mon_hoc_id = ?';
        $p[] = $loc['mon'];
    }
    if ($loc['muc_do'] !== '') {
        $where[] = 'c.muc_do = ?';
        $p[] = $loc['muc_do'];
    }
    if ($loc['trang_thai'] !== '') {
        $where[] = 'c.trang_thai = ?';
        $p[] = $loc['trang_thai'];
    } else {
        $where[] = "c.trang_thai <> 'da_xoa'";
    }
    if ($loc['q'] !== '') {
        $where[] = "c.noi_dung LIKE ? ESCAPE '!'";
        $p[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $loc['q']) . '%';
    }
    $dk = implode(' AND ', $where);

    $st = gv_db()->prepare("SELECT COUNT(*) FROM cau_hoi c WHERE $dk");
    gv_bind($st, $p);
    $st->execute();
    $tong = (int)$st->fetchColumn();

    $p[] = GV_SO_DONG;
    $p[] = ($loc['trang'] - 1) * GV_SO_DONG;
    $st = gv_db()->prepare(
        "SELECT c.id, c.ma_cau, c.noi_dung, c.muc_do, c.trang_thai, c.ngay_tao, m.ten_mon
           FROM cau_hoi c
           JOIN mon_hoc m ON m.id = c.mon_hoc_id
          WHERE $dk
          ORDER BY c.id DESC
          LIMIT ? OFFSET ?"
    );
    gv_bind($st, $p);
    $st->execute();
    return [$st->fetchAll(PDO::FETCH_ASSOC), $tong];
}

/** Lấy một câu hỏi, chỉ khi thuộc môn giảng viên phụ trách. */
function gv_lay_cau_hoi(int $id, array $mon_ids): ?array
{
    if ($id <= 0 || !$mon_ids) {
        return null;
    }
    $st = gv_db()->prepare(
        'SELECT c.*, m.ten_mon
           FROM cau_hoi c
           JOIN mon_hoc m ON m.id = c.mon_hoc_id
          WHERE c.id = ? AND c.mon_hoc_id IN (' . gv_marks($mon_ids) . ')'
    );
    gv_bind($st, array_merge([$id], $mon_ids));
    $st->execute();
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function gv_dap_an(int $cau_hoi_id): array
{
    $st = gv_db()->prepare('SELECT noi_dung, la_dung FROM dap_an WHERE cau_hoi_id = ? ORDER BY thu_tu');
    gv_bind($st, [$cau_hoi_id]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Câu hỏi đã có bản mới thay thế (bản cũ giữ lại cho bài thi cũ). */
function gv_da_bi_thay_the(int $id): bool
{
    $st = gv_db()->prepare('SELECT 1 FROM cau_hoi WHERE thay_the_cho = ? LIMIT 1');
    gv_bind($st, [$id]);
    $st->execute();
    return (bool)$st->fetchColumn();
}

/**
 * Thống kê sử dụng: số đề dùng câu này, số bài làm, số bài làm đúng.
 * Đọc từ bảng của chức năng Phòng thi; nếu bảng chưa có thì coi như 0.
 */
function gv_su_dung(array $ids): array
{
    $kq = [];
    foreach ($ids as $i) {
        $kq[(int)$i] = ['so_de' => 0, 'so_bai' => 0, 'so_dung' => 0];
    }
    if (!$ids) {
        return $kq;
    }
    $ids = array_map('intval', array_values($ids));
    $m = gv_marks($ids);
    try {
        $st = gv_db()->prepare(
            "SELECT cau_hoi_id, COUNT(DISTINCT ky_thi_id) AS n
               FROM de_thi_cau_hoi WHERE cau_hoi_id IN ($m) GROUP BY cau_hoi_id"
        );
        gv_bind($st, $ids);
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $kq[(int)$r['cau_hoi_id']]['so_de'] = (int)$r['n'];
        }
    } catch (PDOException) {
        // bảng de_thi_cau_hoi chưa có
    }
    try {
        $st = gv_db()->prepare(
            "SELECT cau_hoi_id, COUNT(*) AS n, COALESCE(SUM(dung), 0) AS d
               FROM bai_lam_chi_tiet WHERE cau_hoi_id IN ($m) GROUP BY cau_hoi_id"
        );
        gv_bind($st, $ids);
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $kq[(int)$r['cau_hoi_id']]['so_bai']  = (int)$r['n'];
            $kq[(int)$r['cau_hoi_id']]['so_dung'] = (int)$r['d'];
        }
    } catch (PDOException) {
        // bảng bai_lam_chi_tiet chưa có
    }
    return $kq;
}

function gv_da_dung(array $su_dung): bool
{
    return $su_dung['so_de'] > 0 || $su_dung['so_bai'] > 0;
}

/** Lọc ra các mã hợp lệ: thuộc môn phụ trách, đúng trạng thái nguồn, không phải bản cũ đã bị thay. */
function gv_loc_id(array $ids, array $mon_ids, array $trang_thai_nguon): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
    $ids = array_slice($ids, 0, 200);
    if (!$ids || !$mon_ids || !$trang_thai_nguon) {
        return [];
    }
    $st = gv_db()->prepare(
        'SELECT c.id FROM cau_hoi c
          WHERE c.id IN (' . gv_marks($ids) . ')
            AND c.mon_hoc_id IN (' . gv_marks($mon_ids) . ')
            AND c.trang_thai IN (' . gv_marks($trang_thai_nguon) . ')
            AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'
    );
    gv_bind($st, array_merge($ids, $mon_ids, $trang_thai_nguon));
    $st->execute();
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/* ===================== THAO TÁC ===================== */

/** Ẩn / bật lại / xóa (xóa mềm, bật lại được). Trả về số câu đã đổi. */
function gv_doi_trang_thai(array $ids, string $dich, array $mon_ids): int
{
    $nguon = ['an' => ['hien'], 'hien' => ['an', 'da_xoa'], 'da_xoa' => ['hien', 'an']][$dich] ?? null;
    if ($nguon === null) {
        return 0;
    }
    $hop_le = gv_loc_id($ids, $mon_ids, $nguon);
    if (!$hop_le) {
        return 0;
    }
    $st = gv_db()->prepare('UPDATE cau_hoi SET trang_thai = ? WHERE id IN (' . gv_marks($hop_le) . ')');
    gv_bind($st, array_merge([$dich], $hop_le));
    $st->execute();
    return $st->rowCount();
}

/** Xóa vĩnh viễn câu chưa dùng. Trả về [số đã xóa, số bị bỏ qua vì đã dùng]. */
function gv_xoa_vinh_vien(array $ids, array $mon_ids): array
{
    $hop_le = gv_loc_id($ids, $mon_ids, ['hien', 'an', 'da_xoa']);
    if (!$hop_le) {
        return [0, 0];
    }
    $su_dung = gv_su_dung($hop_le);
    $xoa = [];
    foreach ($hop_le as $id) {
        if (!gv_da_dung($su_dung[$id])) {
            $xoa[] = $id;
        }
    }
    $bo_qua = count($hop_le) - count($xoa);
    if (!$xoa) {
        return [0, $bo_qua];
    }

    $db = gv_db();
    $m = gv_marks($xoa);
    $st = $db->prepare("SELECT DISTINCT hinh_anh FROM cau_hoi WHERE id IN ($m) AND hinh_anh IS NOT NULL");
    gv_bind($st, $xoa);
    $st->execute();
    $anh = $st->fetchAll(PDO::FETCH_COLUMN);

    $db->beginTransaction();
    try {
        $st = $db->prepare("DELETE FROM dap_an WHERE cau_hoi_id IN ($m)");
        gv_bind($st, $xoa);
        $st->execute();
        $st = $db->prepare("DELETE FROM cau_hoi WHERE id IN ($m)");
        gv_bind($st, $xoa);
        $st->execute();
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    foreach ($anh as $ten) {
        gv_xoa_file_anh((string)$ten);
    }
    return [count($xoa), $bo_qua];
}

/** Kiểm tra dữ liệu form. Trả về [lỗi, dữ liệu sạch]. */
function gv_kiem_tra(array $in, array $mon_ids): array
{
    $loi = [];

    $mon = (int)($in['mon_hoc_id'] ?? 0);
    if (!in_array($mon, $mon_ids, true)) {
        $loi['mon_hoc_id'] = 'Hãy chọn môn học được phân công.';
    }
    $muc = (string)($in['muc_do'] ?? '');
    if (!isset(GV_MUC_DO[$muc])) {
        $loi['muc_do'] = 'Hãy chọn mức độ.';
    }
    $nd = trim((string)($in['noi_dung'] ?? ''));
    if ($nd === '' || mb_strlen($nd) < 5) {
        $loi['noi_dung'] = 'Nội dung câu hỏi không được để trống (tối thiểu 5 ký tự).';
    } elseif (mb_strlen($nd) > 5000) {
        $loi['noi_dung'] = 'Nội dung câu hỏi tối đa 5000 ký tự.';
    }

    $tho = is_array($in['dap_an'] ?? null) ? $in['dap_an'] : [];
    $da = [];
    for ($i = 0; $i < 4; $i++) {
        $da[] = trim((string)($tho[$i] ?? ''));
    }
    if (in_array('', $da, true)) {
        $loi['dap_an'] = 'Nội dung các đáp án không được để trống.';
    } elseif (max(array_map('mb_strlen', $da)) > 500) {
        $loi['dap_an'] = 'Mỗi đáp án tối đa 500 ký tự.';
    } elseif (count(array_unique(array_map('mb_strtolower', $da))) < 4) {
        $loi['dap_an'] = 'Các đáp án không được trùng nhau.';
    }

    $dung = (isset($in['dung']) && ctype_digit((string)$in['dung'])) ? (int)$in['dung'] : -1;
    if ($dung < 0 || $dung > 3) {
        $loi['dung'] = 'Hãy chọn đúng một đáp án đúng.';
    }

    $gt = trim((string)($in['giai_thich'] ?? ''));
    if (mb_strlen($gt) > 2000) {
        $loi['giai_thich'] = 'Phần giải thích tối đa 2000 ký tự.';
    }

    return [$loi, [
        'mon_hoc_id' => $mon, 'muc_do' => $muc, 'noi_dung' => $nd,
        'dap_an' => $da, 'dung' => $dung, 'giai_thich' => $gt,
    ]];
}

/** Nhận hình minh họa tải lên. Trả về tên tệp mới, hoặc null (không có / lỗi, lỗi ghi vào $loi). */
function gv_nhan_anh(?array $f, ?string &$loi): ?string
{
    if ($f === null || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $loi = 'Tải hình lên không thành công, hãy thử lại.';
        return null;
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        $loi = 'Hình minh họa tối đa 2 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $duoi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($duoi === null || @getimagesize($f['tmp_name']) === false) {
        $loi = 'Hình minh họa phải là tệp JPG, PNG hoặc WEBP.';
        return null;
    }
    if (!is_dir(GV_THU_MUC_ANH) && !mkdir(GV_THU_MUC_ANH, 0775, true)) {
        $loi = 'Không tạo được thư mục lưu hình.';
        return null;
    }
    $ten = bin2hex(random_bytes(12)) . '.' . $duoi;
    if (!move_uploaded_file($f['tmp_name'], GV_THU_MUC_ANH . '/' . $ten)) {
        $loi = 'Không lưu được hình minh họa.';
        return null;
    }
    return $ten;
}

/** Xóa tệp hình nếu không còn câu hỏi nào dùng. */
function gv_xoa_file_anh(string $ten): void
{
    if (!preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $ten)) {
        return;
    }
    $st = gv_db()->prepare('SELECT COUNT(*) FROM cau_hoi WHERE hinh_anh = ?');
    gv_bind($st, [$ten]);
    $st->execute();
    if ((int)$st->fetchColumn() === 0) {
        @unlink(GV_THU_MUC_ANH . '/' . $ten);
    }
}

/**
 * Lưu câu hỏi (thêm mới hoặc sửa).
 * Nếu câu hỏi đã có bài làm: tạo phiên bản mới, giữ nguyên bản cũ cho bài thi và kết quả cũ.
 * Trả về [mã câu hỏi hiện hành, có tạo phiên bản mới không].
 */
function gv_luu_cau_hoi(array $d, ?string $anh_moi, bool $go_anh, ?int $id): array
{
    $db = gv_db();
    $khoa_dong = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    $db->beginTransaction();
    $anh_cu_xoa = null;
    try {
        $cu = null;
        $ban_moi = false;
        if ($id !== null) {
            $st = $db->prepare('SELECT * FROM cau_hoi WHERE id = ?' . $khoa_dong);
            gv_bind($st, [$id]);
            $st->execute();
            $cu = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($cu === null) {
                throw new RuntimeException('Không tìm thấy câu hỏi.');
            }
            $ban_moi = gv_su_dung([$id])[$id]['so_bai'] > 0;
        }
        $hinh = $anh_moi ?? ($go_anh ? null : ($cu['hinh_anh'] ?? null));

        if ($cu !== null && !$ban_moi) {
            $st = $db->prepare(
                'UPDATE cau_hoi SET mon_hoc_id = ?, muc_do = ?, noi_dung = ?, hinh_anh = ?, giai_thich = ?, ngay_sua = CURRENT_TIMESTAMP WHERE id = ?'
            );
            gv_bind($st, [$d['mon_hoc_id'], $d['muc_do'], $d['noi_dung'], $hinh, $d['giai_thich'] ?: null, $id]);
            $st->execute();
            $st = $db->prepare('DELETE FROM dap_an WHERE cau_hoi_id = ?');
            gv_bind($st, [$id]);
            $st->execute();
            $cid = $id;
            if ($hinh !== $cu['hinh_anh'] && $cu['hinh_anh'] !== null) {
                $anh_cu_xoa = (string)$cu['hinh_anh'];
            }
        } else {
            $st = $db->prepare(
                'INSERT INTO cau_hoi
                   (ma_cau, mon_hoc_id, muc_do, noi_dung, hinh_anh, giai_thich, trang_thai, phien_ban, thay_the_cho, nguoi_tao_id, ngay_sua)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            gv_bind($st, [
                $cu['ma_cau'] ?? '', $d['mon_hoc_id'], $d['muc_do'], $d['noi_dung'], $hinh,
                $d['giai_thich'] ?: null, $cu['trang_thai'] ?? 'hien',
                $cu ? (int)$cu['phien_ban'] + 1 : 1, $cu ? $id : null,
                $cu ? (int)$cu['nguoi_tao_id'] : gv_user_id(),
                $cu ? date('Y-m-d H:i:s') : null,
            ]);
            $st->execute();
            $cid = (int)$db->lastInsertId();
            if ($cu === null) {
                $st = $db->prepare('UPDATE cau_hoi SET ma_cau = ? WHERE id = ?');
                gv_bind($st, [sprintf('CH%05d', $cid), $cid]);
                $st->execute();
            } else {
                $st = $db->prepare("UPDATE cau_hoi SET trang_thai = 'an' WHERE id = ?");
                gv_bind($st, [$id]);
                $st->execute();
            }
        }

        $st = $db->prepare('INSERT INTO dap_an (cau_hoi_id, noi_dung, la_dung, thu_tu) VALUES (?, ?, ?, ?)');
        foreach ($d['dap_an'] as $i => $nd) {
            gv_bind($st, [$cid, $nd, $i === $d['dung'] ? 1 : 0, $i + 1]);
            $st->execute();
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    if ($anh_cu_xoa !== null) {
        gv_xoa_file_anh($anh_cu_xoa);
    }
    return [$cid, $ban_moi];
}

/** Tìm câu hỏi trùng / gần giống trong cùng môn. */
function gv_tim_gan_giong(int $mon_id, string $noi_dung, int $loai_tru_id, array $mon_ids): array
{
    if (!in_array($mon_id, $mon_ids, true)) {
        return [];
    }
    $chuan = static fn(string $s): string =>
        mb_substr(preg_replace('/\s+/u', ' ', mb_strtolower(trim($s))) ?? '', 0, 300);
    $goc = $chuan($noi_dung);
    if ($goc === '') {
        return [];
    }
    $st = gv_db()->prepare(
        "SELECT c.id, c.ma_cau, c.noi_dung FROM cau_hoi c
          WHERE c.mon_hoc_id = ? AND c.id <> ? AND c.trang_thai <> 'da_xoa'
            AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)
          ORDER BY c.id DESC LIMIT 300"
    );
    gv_bind($st, [$mon_id, $loai_tru_id]);
    $st->execute();
    $kq = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        similar_text($goc, $chuan((string)$r['noi_dung']), $ty_le);
        if ($ty_le >= 70) {
            $kq[] = [
                'ma_cau'   => $r['ma_cau'],
                'noi_dung' => mb_strimwidth((string)$r['noi_dung'], 0, 90, '…'),
                'ty_le'    => (int)round($ty_le),
            ];
        }
    }
    usort($kq, static fn($a, $b) => $b['ty_le'] <=> $a['ty_le']);
    return array_slice($kq, 0, 5);
}

/** Đường dẫn về trang danh sách ngân hàng câu hỏi, giữ bộ lọc ($back là chuỗi dạng "?mon=1&q=abc" hoặc rỗng). */
function gv_ve_ngan_hang(string $back): string
{
    return 'giang-vien.php?p=ngan-hang' . ($back !== '' ? '&' . ltrim($back, '?') : '');
}
