<?php
declare(strict_types=1);

/**
 * Code xử lý dùng chung cho khu vực Giảng viên (Ngân hàng câu hỏi, Thống kê, Phòng thi & Bảng điểm).
 * Nạp bootstrap chung của dự án (PDO, session, auth, CSRF, helpers).
 */
require_once __DIR__ . '/bootstrap.php';

function gv_db(): PDO { return db(); }

function gv_user_id(): int
{
    $u = current_user();
    return (int)($u['id'] ?? 0);
}

function gv_csrf_ok(): bool
{
    $token = $_POST['csrf'] ?? '';
    return !empty($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

function gv_csrf_field(): string { return csrf_field(); }

function gv_e(mixed $v): string { return e($v); }

function gv_ghi_nhat_ky(string $hanh_dong, string $mo_ta): void
{
    log_action($hanh_dong, $mo_ta, gv_user_id() ?: null);
}

/* ===================== HẰNG SỐ ===================== */

const GV_MUC_DO = [
    'nhan_biet'  => 'Nhận biết',
    'thong_hieu' => 'Thông hiểu',
    'van_dung'   => 'Vận dụng',
];
const GV_TRANG_THAI = [
    'dang_dung' => 'Đang hiện',
    'da_an'     => 'Đã ẩn',
    'da_xoa'    => 'Đã xóa',
];
const GV_TT_KY_THI = [
    'nhap'      => 'Bản nháp',
    'cho_duyet' => 'Chờ Trưởng khoa duyệt',
    'da_duyet'  => 'Đã duyệt',
    'tu_choi'   => 'Bị từ chối',
    'da_khoa'   => 'Đã khóa',
];
const GV_SO_DONG       = 10;
const GV_NGUONG_LUOT   = 3;
const GV_DUNG_THAP     = 30;
const GV_DUNG_CAO      = 95;
const GV_SO_DONG_TK    = 10;
const GV_THOI_LUONG_MIN = 5;
const GV_THOI_LUONG_MAX = 300;
const GV_LAN_THI_MAX    = 10;
const GV_SO_CAU_MAX     = 200;
const GV_THU_MUC_ANH    = ROOT . '/public/assets/img/cau-hoi';

function gv_url_anh(string $ten): string
{
    return url('assets/img/cau-hoi/' . ltrim($ten, '/'));
}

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

function gv_ve_ngan_hang(string $back): string
{
    return 'giang-vien.php?p=ngan-hang' . ($back !== '' ? '&' . ltrim($back, '?') : '');
}

/* ===================== NGÂN HÀNG CÂU HỎI ===================== */

/** Các học phần được phân công cho giảng viên đang đăng nhập. */
function gv_mon_phan_cong(): array
{
    $st = gv_db()->prepare(
        'SELECT hp.id, hp.ten AS ten_mon, hp.ma
           FROM hoc_phan hp
           JOIN phan_cong p ON p.hoc_phan_id = hp.id
          WHERE p.user_id = ?
          ORDER BY hp.ten'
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
    $where = ['c.hoc_phan_id IN (' . gv_marks($mon_ids) . ')',
              'NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'];
    $p = $mon_ids;

    if ($loc['mon'] > 0 && in_array($loc['mon'], $mon_ids, true)) {
        $where[] = 'c.hoc_phan_id = ?';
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
        $where[] = "(c.noi_dung LIKE ? ESCAPE '!' OR c.ma LIKE ? ESCAPE '!')";
        $kw = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $loc['q']) . '%';
        $p[] = $kw;
        $p[] = $kw;
    }
    $dk = implode(' AND ', $where);

    $st = gv_db()->prepare("SELECT COUNT(*) FROM cau_hoi c WHERE $dk");
    gv_bind($st, $p);
    $st->execute();
    $tong = (int)$st->fetchColumn();

    $p[] = GV_SO_DONG;
    $p[] = ($loc['trang'] - 1) * GV_SO_DONG;
    $st = gv_db()->prepare(
        "SELECT c.id, c.ma AS ma_cau, c.noi_dung, c.muc_do, c.trang_thai, c.created_at AS ngay_tao, hp.ten AS ten_mon
           FROM cau_hoi c
           JOIN hoc_phan hp ON hp.id = c.hoc_phan_id
          WHERE $dk
          ORDER BY c.id DESC
          LIMIT ? OFFSET ?"
    );
    gv_bind($st, $p);
    $st->execute();
    return [$st->fetchAll(PDO::FETCH_ASSOC), $tong];
}

/** Lấy một câu hỏi, chỉ khi thuộc học phần giảng viên phụ trách. */
function gv_lay_cau_hoi(int $id, array $mon_ids): ?array
{
    if ($id <= 0 || !$mon_ids) {
        return null;
    }
    $st = gv_db()->prepare(
        'SELECT c.*, c.ma AS ma_cau, c.hoc_phan_id AS mon_hoc_id, c.created_at AS ngay_tao, c.sua_lan_cuoi AS ngay_sua, hp.ten AS ten_mon
           FROM cau_hoi c
           JOIN hoc_phan hp ON hp.id = c.hoc_phan_id
          WHERE c.id = ? AND c.hoc_phan_id IN (' . gv_marks($mon_ids) . ')'
    );
    gv_bind($st, array_merge([$id], $mon_ids));
    $st->execute();
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function gv_dap_an(int $cau_hoi_id): array
{
    $st = gv_db()->prepare('SELECT noi_dung, dung AS la_dung FROM dap_an WHERE cau_hoi_id = ? ORDER BY thu_tu');
    gv_bind($st, [$cau_hoi_id]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function gv_da_bi_thay_the(int $id): bool
{
    $st = gv_db()->prepare('SELECT 1 FROM cau_hoi WHERE thay_the_cho = ? LIMIT 1');
    gv_bind($st, [$id]);
    $st->execute();
    return (bool)$st->fetchColumn();
}

/** Thống kê sử dụng: số đề dùng câu này, số bài làm, số bài làm đúng. */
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

    $st = gv_db()->prepare("SELECT id, so_lan_dung_trong_de, so_luot_tra_loi, so_luot_dung FROM cau_hoi WHERE id IN ($m)");
    gv_bind($st, $ids);
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $kq[(int)$r['id']] = [
            'so_de'  => (int)$r['so_lan_dung_trong_de'],
            'so_bai' => (int)$r['so_luot_tra_loi'],
            'so_dung' => (int)$r['so_luot_dung'],
        ];
    }

    $st = gv_db()->prepare("SELECT cau_hoi_id, COUNT(DISTINCT ky_thi_id) AS n FROM de_thi_cau_hoi WHERE cau_hoi_id IN ($m) GROUP BY cau_hoi_id");
    gv_bind($st, $ids);
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $kq[(int)$r['cau_hoi_id']]['so_de'] = max($kq[(int)$r['cau_hoi_id']]['so_de'], (int)$r['n']);
    }

    $st = gv_db()->prepare("SELECT cau_hoi_id, COUNT(*) AS n, COALESCE(SUM(dung), 0) AS d FROM bai_lam_chi_tiet WHERE cau_hoi_id IN ($m) GROUP BY cau_hoi_id");
    gv_bind($st, $ids);
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ((int)$r['n'] > $kq[(int)$r['cau_hoi_id']]['so_bai']) {
            $kq[(int)$r['cau_hoi_id']]['so_bai']  = (int)$r['n'];
            $kq[(int)$r['cau_hoi_id']]['so_dung'] = (int)$r['d'];
        }
    }
    return $kq;
}

function gv_da_dung(array $su_dung): bool
{
    return $su_dung['so_de'] > 0 || $su_dung['so_bai'] > 0;
}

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
            AND c.hoc_phan_id IN (' . gv_marks($mon_ids) . ')
            AND c.trang_thai IN (' . gv_marks($trang_thai_nguon) . ')
            AND NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'
    );
    gv_bind($st, array_merge($ids, $mon_ids, $trang_thai_nguon));
    $st->execute();
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function gv_doi_trang_thai(array $ids, string $dich, array $mon_ids): int
{
    $nguon = ['da_an' => ['dang_dung'], 'dang_dung' => ['da_an', 'da_xoa'], 'da_xoa' => ['dang_dung', 'da_an']][$dich] ?? null;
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

function gv_xoa_vinh_vien(array $ids, array $mon_ids): array
{
    $hop_le = gv_loc_id($ids, $mon_ids, ['dang_dung', 'da_an', 'da_xoa']);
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

function gv_luu_cau_hoi(array $d, ?string $anh_moi, bool $go_anh, ?int $id): array
{
    $db = gv_db();
    $db->beginTransaction();
    $anh_cu_xoa = null;
    try {
        $cu = null;
        $ban_moi = false;
        if ($id !== null) {
            $st = $db->prepare('SELECT * FROM cau_hoi WHERE id = ? FOR UPDATE');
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
                'UPDATE cau_hoi SET hoc_phan_id = ?, muc_do = ?, noi_dung = ?, hinh_anh = ?, giai_thich = ?, sua_lan_cuoi = CURRENT_TIMESTAMP WHERE id = ?'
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
            $phienBan = $cu ? (int)$cu['phien_ban'] + 1 : 1;
            $maTam = $cu
                ? substr((string)preg_replace('/-v\d+$/', '', (string)$cu['ma']), 0, 20) . '-v' . $phienBan
                : 'TMP-' . bin2hex(random_bytes(5));
            $st = $db->prepare(
                'INSERT INTO cau_hoi
                   (ma, hoc_phan_id, giang_vien_id, muc_do, noi_dung, hinh_anh, giai_thich, trang_thai, phien_ban, thay_the_cho, sua_lan_cuoi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            gv_bind($st, [
                $maTam, $d['mon_hoc_id'], $cu ? (int)$cu['giang_vien_id'] : gv_user_id(),
                $d['muc_do'], $d['noi_dung'], $hinh,
                $d['giai_thich'] ?: null, $cu['trang_thai'] ?? 'dang_dung',
                $phienBan, $cu ? $id : null,
                $cu ? date('Y-m-d H:i:s') : null,
            ]);
            $st->execute();
            $cid = (int)$db->lastInsertId();
            if ($cu === null) {
                $st = $db->prepare('UPDATE cau_hoi SET ma = ? WHERE id = ?');
                gv_bind($st, [sprintf('CH%05d', $cid), $cid]);
                $st->execute();
            } else {
                $st = $db->prepare("UPDATE cau_hoi SET trang_thai = 'da_an' WHERE id = ?");
                gv_bind($st, [$id]);
                $st->execute();
            }
        }

        $st = $db->prepare('INSERT INTO dap_an (cau_hoi_id, thu_tu, noi_dung, dung) VALUES (?, ?, ?, ?)');
        foreach ($d['dap_an'] as $i => $nd) {
            gv_bind($st, [$cid, $i + 1, $nd, $i === $d['dung'] ? 1 : 0]);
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
        "SELECT c.id, c.ma AS ma_cau, c.noi_dung FROM cau_hoi c
          WHERE c.hoc_phan_id = ? AND c.id <> ? AND c.trang_thai <> 'da_xoa'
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

/* ===================== THỐNG KÊ CÂU HỎI ===================== */

function gv_so_cau_kha_dung(int $mon_id): array
{
    $kq = array_fill_keys(array_keys(GV_MUC_DO), 0);
    $st = gv_db()->prepare(
        "SELECT c.muc_do, COUNT(*) AS n
           FROM cau_hoi c
          WHERE c.hoc_phan_id = ? AND c.trang_thai = 'dang_dung'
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

function gv_tk_co_cau(array $mon_ids): array
{
    $kq = [];
    foreach (array_keys(GV_MUC_DO) as $k) {
        $kq[$k] = ['dang_dung' => 0, 'da_an' => 0];
    }
    if (!$mon_ids) {
        return $kq;
    }
    $st = gv_db()->prepare(
        "SELECT c.muc_do, c.trang_thai, COUNT(*) AS n
           FROM cau_hoi c
          WHERE c.hoc_phan_id IN (" . gv_marks($mon_ids) . ")
            AND c.trang_thai IN ('dang_dung', 'da_an')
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
    $where = ['c.hoc_phan_id IN (' . gv_marks($mon_ids) . ')',
              "c.trang_thai IN ('dang_dung', 'da_an')",
              'NOT EXISTS (SELECT 1 FROM cau_hoi n WHERE n.thay_the_cho = c.id)'];
    $p = $mon_ids;
    $soBaiExpr = 'GREATEST(COALESCE(b.n, 0), c.so_luot_tra_loi)';
    $soDungExpr = 'CASE WHEN COALESCE(b.n, 0) >= c.so_luot_tra_loi THEN COALESCE(b.d, 0) ELSE c.so_luot_dung END';
    $soDeExpr = 'GREATEST(COALESCE(t.so_de, 0), c.so_lan_dung_trong_de)';

    if ($chi_ra_soat) {
        $where[] = "$soBaiExpr >= ? AND ($soDungExpr * 100 < ? * $soBaiExpr OR $soDungExpr * 100 > ? * $soBaiExpr)";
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
        "SELECT c.id, c.ma AS ma_cau, c.noi_dung, c.muc_do, c.trang_thai,
                $soBaiExpr AS so_bai, $soDungExpr AS so_dung, $soDeExpr AS so_de
           $tu
          WHERE $dk
          ORDER BY c.id DESC
          LIMIT ? OFFSET ?"
    );
    gv_bind($st, $p);
    $st->execute();
    return [$st->fetchAll(PDO::FETCH_ASSOC), $tong];
}

function gv_tk_ty_le(array $r): ?int
{
    return (int)$r['so_bai'] > 0 ? (int)round((int)$r['so_dung'] * 100 / (int)$r['so_bai']) : null;
}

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

function gv_tk_thieu_cau(array $mon_ids): array
{
    $kq = ['thieu' => [], 'chua_co_ky_thi' => [], 'du' => []];
    foreach ($mon_ids as $mon) {
        $st = gv_db()->prepare(
            'SELECT k.id, k.so_nhan_biet, k.so_thong_hieu, k.so_van_dung, hp.ten AS ten_mon
               FROM ky_thi k JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
              WHERE k.hoc_phan_id = ? AND k.giang_vien_id = ?
              ORDER BY k.id DESC LIMIT 1'
        );
        gv_bind($st, [$mon, gv_user_id()]);
        $st->execute();
        $kt = $st->fetch(PDO::FETCH_ASSOC);
        if (!$kt) {
            $st = gv_db()->prepare('SELECT ten FROM hoc_phan WHERE id = ?');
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

/* ===================== PHÒNG THI & BẢNG ĐIỂM ===================== */

function gv_lop_phan_cong(): array
{
    $st = gv_db()->prepare(
        'SELECT l.id, l.ma AS ma_lop, l.ten AS ten_lop, l.hoc_phan_id AS mon_hoc_id, hp.ten AS ten_mon
           FROM lop_hoc_phan l
           JOIN hoc_phan hp ON hp.id = l.hoc_phan_id
          WHERE l.giang_vien_id = ?
          ORDER BY l.ma'
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function gv_ky_thi_mac_dinh(): array
{
    return [
        'mon_hoc_id' => 0, 'lop_hoc_phan_id' => 0, 'thoi_luong' => '', 'so_lan_thi' => '',
        'xao_tron_cau_hoi' => 0, 'xao_tron_dap_an' => 0, 'xem_dap_an' => 0, 'quan_trong' => 0,
        'so' => ['nhan_biet' => '', 'thong_hieu' => '', 'van_dung' => ''],
    ];
}

function gv_ky_thi_thanh_form(array $kt): array
{
    $v = gv_ky_thi_mac_dinh();
    $v['mon_hoc_id']      = (int)$kt['hoc_phan_id'];
    $v['lop_hoc_phan_id'] = (int)($kt['lop_hoc_phan_id'] ?? 0);
    $v['thoi_luong']      = (int)$kt['thoi_luong'];
    $v['so_lan_thi']      = (int)$kt['so_lan_thi'];
    $v['xao_tron_cau_hoi'] = (int)$kt['xao_tron_cau_hoi'];
    $v['xao_tron_dap_an']  = (int)$kt['xao_tron_dap_an'];
    $v['xem_dap_an']       = (int)$kt['xem_dap_an'];
    $v['quan_trong']       = $kt['loai'] === 'quan_trong' ? 1 : 0;
    foreach (array_keys(GV_MUC_DO) as $k) {
        $v['so'][$k] = (string)(int)$kt['so_' . $k];
    }
    return $v;
}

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

function gv_tao_ma_phong(): string
{
    $ky_tu = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $ma = '';
    for ($i = 0; $i < 6; $i++) {
        $ma .= $ky_tu[random_int(0, strlen($ky_tu) - 1)];
    }
    return $ma;
}

function gv_luu_ky_thi(array $d, ?int $id, string $trang_thai): int
{
    $db = gv_db();
    $db->beginTransaction();
    try {
        $st = $db->prepare(
            'SELECT hp.ten AS ten_mon, l.ma AS ma_lop FROM lop_hoc_phan l JOIN hoc_phan hp ON hp.id = l.hoc_phan_id WHERE l.id = ?'
        );
        gv_bind($st, [$d['lop_hoc_phan_id']]);
        $st->execute();
        $ten_lop = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ten_lop) {
            throw new RuntimeException('Không tìm thấy lớp học phần.');
        }
        $ten = 'Kỳ thi ' . $ten_lop['ten_mon'] . ' – ' . $ten_lop['ma_lop'];
        $tongCau = $d['ma_tran']['nhan_biet'] + $d['ma_tran']['thong_hieu'] + $d['ma_tran']['van_dung'];
        $loai = $d['quan_trong'] ? 'quan_trong' : 'thong_thuong';
        $nhom = $d['quan_trong'] ? 'giua_ky' : 'dinh_ky';

        if ($id !== null) {
            $st = $db->prepare('SELECT trang_thai, giang_vien_id FROM ky_thi WHERE id = ? FOR UPDATE');
            gv_bind($st, [$id]);
            $st->execute();
            $cu = $st->fetch(PDO::FETCH_ASSOC);
            if (!$cu || (int)$cu['giang_vien_id'] !== gv_user_id() || !in_array($cu['trang_thai'], ['nhap', 'tu_choi'], true)) {
                throw new RuntimeException('Không sửa được kỳ thi này.');
            }
            $st = $db->prepare(
                'UPDATE ky_thi SET ten = ?, hoc_phan_id = ?, lop_hoc_phan_id = ?, nhom = ?, loai = ?,
                        thoi_luong = ?, so_cau = ?, so_lan_thi = ?,
                        xao_tron_cau_hoi = ?, xao_tron_dap_an = ?, xem_dap_an = ?,
                        so_nhan_biet = ?, so_thong_hieu = ?, so_van_dung = ?, trang_thai = ?, sua_lan_cuoi = CURRENT_TIMESTAMP
                  WHERE id = ?'
            );
            gv_bind($st, [
                $ten, $d['mon_hoc_id'], $d['lop_hoc_phan_id'], $nhom, $loai,
                $d['thoi_luong'], $tongCau, $d['so_lan_thi'],
                $d['xao_tron_cau_hoi'], $d['xao_tron_dap_an'], $d['xem_dap_an'],
                $d['ma_tran']['nhan_biet'], $d['ma_tran']['thong_hieu'], $d['ma_tran']['van_dung'], $trang_thai, $id,
            ]);
            $st->execute();
            $st = $db->prepare('DELETE FROM de_thi_cau_hoi WHERE ky_thi_id = ?');
            gv_bind($st, [$id]);
            $st->execute();
            $kid = $id;
        } else {
            $hocKyHienTai = fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1 LIMIT 1') ?: fetch_val('SELECT id FROM hoc_ky ORDER BY id DESC LIMIT 1');
            $maTam = 'TMP-' . bin2hex(random_bytes(4));
            $st = $db->prepare(
                'INSERT INTO ky_thi (ma, ten, hoc_phan_id, lop_hoc_phan_id, giang_vien_id, hoc_ky_id, nhom, loai, trang_thai,
                        thoi_luong, so_cau, so_lan_thi, xao_tron_cau_hoi, xao_tron_dap_an, xem_dap_an,
                        so_nhan_biet, so_thong_hieu, so_van_dung, ma_vao_phong)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            gv_bind($st, [
                $maTam, $ten, $d['mon_hoc_id'], $d['lop_hoc_phan_id'], gv_user_id(), $hocKyHienTai ? (int)$hocKyHienTai : null,
                $nhom, $loai, $trang_thai,
                $d['thoi_luong'], $tongCau, $d['so_lan_thi'], $d['xao_tron_cau_hoi'], $d['xao_tron_dap_an'], $d['xem_dap_an'],
                $d['ma_tran']['nhan_biet'], $d['ma_tran']['thong_hieu'], $d['ma_tran']['van_dung'], gv_tao_ma_phong(),
            ]);
            $st->execute();
            $kid = (int)$db->lastInsertId();
            $st = $db->prepare('UPDATE ky_thi SET ma = ? WHERE id = ?');
            gv_bind($st, [sprintf('KT%04d', $kid), $kid]);
            $st->execute();
        }

        $them = $db->prepare('INSERT INTO de_thi_cau_hoi (ky_thi_id, cau_hoi_id) VALUES (?, ?)');
        foreach (array_keys(GV_MUC_DO) as $k) {
            $can = (int)$d['ma_tran'][$k];
            if ($can <= 0) {
                continue;
            }
            $st = $db->prepare(
                "SELECT c.id FROM cau_hoi c
                  WHERE c.hoc_phan_id = ? AND c.muc_do = ? AND c.trang_thai = 'dang_dung'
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

function gv_lay_ky_thi(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $st = gv_db()->prepare('SELECT * FROM ky_thi WHERE id = ? AND giang_vien_id = ?');
    gv_bind($st, [$id, gv_user_id()]);
    $st->execute();
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function gv_ky_thi_sua_duoc(array $kt): bool
{
    return in_array($kt['trang_thai'], ['nhap', 'tu_choi'], true);
}

function gv_ds_ky_thi(): array
{
    $st = gv_db()->prepare(
        "SELECT k.id, k.ma, k.ten AS ten_ky_thi, k.lop_hoc_phan_id, k.thoi_luong, k.so_lan_thi, k.trang_thai,
                (k.loai = 'quan_trong') AS quan_trong, k.created_at AS ngay_tao, k.ma_vao_phong,
                COALESCE(NULLIF(k.so_nhan_biet + k.so_thong_hieu + k.so_van_dung, 0), k.so_cau) AS tong_cau,
                hp.ten AS ten_mon, COALESCE(l.ma, '—') AS ma_lop,
                (SELECT COUNT(*) FROM luot_thi b WHERE b.ky_thi_id = k.id) AS so_bai
           FROM ky_thi k
           JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
           LEFT JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id
          WHERE k.giang_vien_id = ?
          ORDER BY k.id DESC
          LIMIT 50"
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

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
          WHERE d.ky_thi_id = ? AND c.trang_thai = 'dang_dung'"
    );
    gv_bind($st, [$id]);
    $st->execute();
    if ((int)$st->fetchColumn() < $tong) {
        return [false, 'Có câu trong đề đã bị ẩn hoặc xóa. Hãy mở kỳ thi, bấm Lưu kỳ thi để chọn lại câu hỏi rồi gửi duyệt.'];
    }
    $st = gv_db()->prepare("UPDATE ky_thi SET trang_thai = 'cho_duyet', sua_lan_cuoi = CURRENT_TIMESTAMP WHERE id = ?");
    gv_bind($st, [$id]);
    $st->execute();
    return [true, 'Đã gửi Trưởng khoa duyệt.'];
}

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

function gv_ky_thi_da_duyet(): array
{
    $st = gv_db()->prepare(
        "SELECT id, ten AS ten_ky_thi, lop_hoc_phan_id, created_at AS ngay_tao FROM ky_thi
          WHERE giang_vien_id = ? AND trang_thai IN ('da_duyet', 'da_khoa') ORDER BY id DESC"
    );
    gv_bind($st, [gv_user_id()]);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function gv_bang_diem(int $lop_id, int $ky_thi_id): ?array
{
    $st = gv_db()->prepare(
        "SELECT k.id, k.ten AS ten_ky_thi, k.so_lan_thi, l.ma AS ma_lop
           FROM ky_thi k JOIN lop_hoc_phan l ON l.id = k.lop_hoc_phan_id
          WHERE k.id = ? AND k.lop_hoc_phan_id = ? AND k.giang_vien_id = ? AND l.giang_vien_id = ?
            AND k.trang_thai IN ('da_duyet', 'da_khoa')"
    );
    gv_bind($st, [$ky_thi_id, $lop_id, gv_user_id(), gv_user_id()]);
    $st->execute();
    $kt = $st->fetch(PDO::FETCH_ASSOC);
    if (!$kt) {
        return null;
    }

    $st = gv_db()->prepare(
        'SELECT s.id, s.ma_dinh_danh AS ma_sinh_vien, s.ho_ten,
                (SELECT MAX(b.diem) FROM luot_thi b WHERE b.ky_thi_id = ? AND b.sinh_vien_id = s.id AND b.nop_luc IS NOT NULL) AS diem,
                (SELECT COUNT(*) FROM luot_thi b WHERE b.ky_thi_id = ? AND b.sinh_vien_id = s.id AND b.nop_luc IS NOT NULL) AS so_lan
           FROM lop_sinh_vien x
           JOIN users s ON s.id = x.sinh_vien_id
          WHERE x.lop_hoc_phan_id = ?
          ORDER BY s.ma_dinh_danh'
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
        'ky_thi'     => $kt,
        'ds'         => $ds,
        'tong_sv'    => count($ds),
        'da_thi'     => count($diem),
        'trung_binh' => $diem ? array_sum($diem) / count($diem) : null,
        'cao_nhat'   => $diem ? max($diem) : null,
        'thap_nhat'  => $diem ? min($diem) : null,
    ];
}

function gv_dinh_dang_diem(?float $d): string
{
    return $d === null ? '—' : number_format($d, 2, ',', '.');
}
