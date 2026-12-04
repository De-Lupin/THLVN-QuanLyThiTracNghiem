<?php
// Các hàm tiện ích dùng ở mọi trang.

/* ===== Cơ bản ===== */

/** Escape dữ liệu trước khi in ra HTML (chống XSS). LUÔN dùng khi in dữ liệu người dùng. */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Tạo link trong dự án. Ví dụ: url('admin/ky-thi.php') */
function url(string $duongDan = ''): string { return BASE_PATH . '/' . ltrim($duongDan, '/'); }

/** Chuyển sang trang khác rồi dừng chương trình. */
function redirect(string $duongDan): never
{
    $laLinkDayDu = str_starts_with($duongDan, 'http') || str_starts_with($duongDan, '/');
    header('Location: ' . ($laLinkDayDu ? $duongDan : url($duongDan)));
    exit;
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

/** Lấy giá trị từ form (POST) đã cắt khoảng trắng; không có thì trả về $macDinh. */
function post(string $ten, string $macDinh = ''): string
{
    return isset($_POST[$ten]) && is_string($_POST[$ten]) ? trim($_POST[$ten]) : $macDinh;
}

/** Lấy giá trị từ đường dẫn (GET), ví dụ ?q=abc */
function get(string $ten, string $macDinh = ''): string
{
    return isset($_GET[$ten]) && is_string($_GET[$ten]) ? trim($_GET[$ten]) : $macDinh;
}

/** Giữ lại giá trị người dùng đã nhập để điền lại vào form khi có lỗi. */
function old(string $ten, string $macDinh = ''): string
{
    $v = $_POST[$ten] ?? $_GET[$ten] ?? $macDinh;
    return e(is_scalar($v) ? $v : $macDinh);      // tham số dạng mảng (?q[]=x) -> dùng giá trị mặc định, tránh lỗi "Array to string"
}

function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }

/** Định dạng ngày giờ từ CSDL: fmt_dt('2026-11-30 08:15:00') => 30/11/2026 08:15 */
function fmt_dt(?string $s, string $dinhDang = 'd/m/Y H:i'): string { return $s ? date($dinhDang, strtotime($s)) : ''; }

/** Địa chỉ gốc của website, ví dụ http://localhost (dùng để tạo link trong email). */
function app_origin(): string
{
    $giaoThuc = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $giaoThuc . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/* ===== CSRF: chống kẻ xấu giả mạo form của người dùng ===== */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
/** In vào trong mọi <form method="post"> */
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }

/** Gọi ở đầu mỗi xử lý POST: token không khớp thì dừng. */
function csrf_verify(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Phiên làm việc không hợp lệ (CSRF). Hãy tải lại trang và thử lại.');
    }
}

/* ===== Thông báo ngắn hiện 1 lần sau khi chuyển trang (flash) ===== */

/** $loai: 'ok' (xanh), 'err' (đỏ), 'warn' (cam), 'info' (xanh dương) */
function flash(string $loai, string $noiDung): void { $_SESSION['flash'][] = [$loai, $noiDung]; }

function render_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as [$loai, $noiDung]) {
        $html .= '<div class="alert alert-' . e($loai) . '">' . e($noiDung) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/** In dòng lỗi nhỏ dưới ô nhập nếu trường đó có lỗi. */
function hien_loi(array $loi, string $truong): string
{
    return isset($loi[$truong]) ? '<div class="err">' . e($loi[$truong]) . '</div>' : '';
}

/* ===== Nhãn tiếng Việt cho các giá trị lưu trong CSDL ===== */
const VAI_TRO         = ['sinh_vien' => 'Sinh viên', 'giang_vien' => 'Giảng viên', 'can_bo' => 'Cán bộ coi thi', 'truong_khoa' => 'Trưởng khoa', 'admin' => 'Admin'];
const TRANG_THAI_USER = ['hoat_dong' => 'Hoạt động', 'bi_khoa' => 'Bị khóa'];
const MUC_DO          = ['nhan_biet' => 'Nhận biết', 'thong_hieu' => 'Thông hiểu', 'van_dung' => 'Vận dụng'];
const NHOM_KY_THI     = ['giua_ky' => 'Giữa kỳ', 'cuoi_ky' => 'Cuối kỳ', 'dinh_ky' => 'Định kỳ bộ môn'];
const LOAI_KY_THI     = ['thong_thuong' => 'Thông thường', 'quan_trong' => 'Quan trọng'];

/** Nhãn nhỏ có màu: badge('Đang dùng', 'green') */
function badge(string $chu, string $mau = 'gray'): string { return '<span class="badge badge-' . e($mau) . '">' . e($chu) . '</span>'; }

/* ===== Ô chọn (select) ===== */

/** Tạo <select>. $luaChon dạng [giá_trị => nhãn]; $nhanTatCa là dòng đầu (vd: 'Tất cả khoa'). */
function select_html(string $ten, array $luaChon, $daChon = '', string $nhanTatCa = ''): string
{
    $html = '<select name="' . e($ten) . '">';
    if ($nhanTatCa !== '') $html .= '<option value="">' . e($nhanTatCa) . '</option>';
    foreach ($luaChon as $giaTri => $nhan) {
        $chon = ((string)$daChon === (string)$giaTri && $daChon !== '') ? ' selected' : '';
        $html .= '<option value="' . e($giaTri) . '"' . $chon . '>' . e($nhan) . '</option>';
    }
    return $html . '</select>';
}
/** Đổi danh sách dòng CSDL thành [id => ten] để đưa vào select_html. */
function opts_from_rows(array $dong, string $cotKhoa = 'id', string $cotGiaTri = 'ten'): array
{
    $kq = [];
    foreach ($dong as $d) $kq[$d[$cotKhoa]] = $d[$cotGiaTri];
    return $kq;
}
function khoa_options(): array   { return fetch_all('SELECT id, ten FROM khoa ORDER BY ten'); }
function hoc_ky_options(): array { return fetch_all('SELECT id, ten FROM hoc_ky ORDER BY hien_tai DESC, id DESC'); }

/* ===== Bộ lọc cho các bảng danh sách ===== */

/** Chuỗi dùng với LIKE; escape % và _ để người dùng không phá câu lệnh. */
function like(string $tuKhoa): string { return '%' . addcslashes($tuKhoa, '%_\\') . '%'; }

/** Giữ các tham số ?... hiện tại khi tạo link mới (dùng cho phân trang, xuất file). */
function qs(array $thayDoi = []): string { return '?' . http_build_query(array_merge($_GET, $thayDoi)); }

/**
 * Gom các điều kiện lọc cho câu SQL.
 *   $loc = new BoLoc();
 *   $loc->them('u.vai_tro = ?', get('vai_tro'));    // chỉ thêm khi người dùng có chọn/nhập
 *   $loc->timKiem('(u.ho_ten LIKE ? OR u.email LIKE ?)', get('q'), 2);
 *   fetch_all("SELECT ... FROM users u " . $loc->where(), $loc->thamSo);
 */
class BoLoc
{
    public array $dieuKien = [];
    public array $thamSo = [];

    /** Thêm điều kiện có 1 dấu ? — bỏ qua nếu giá trị rỗng. */
    public function them(string $dieuKien, string $giaTri): void
    {
        if ($giaTri === '') return;
        $this->dieuKien[] = $dieuKien;
        $this->thamSo[] = $giaTri;
    }
    /** Thêm điều kiện tìm kiếm LIKE; $soCot = số dấu ? trong điều kiện. */
    public function timKiem(string $dieuKien, string $tuKhoa, int $soCot): void
    {
        if ($tuKhoa === '') return;
        $this->dieuKien[] = $dieuKien;
        for ($i = 0; $i < $soCot; $i++) $this->thamSo[] = like($tuKhoa);
    }
    /** Thêm điều kiện cố định, không có tham số. */
    public function themCoDinh(string $dieuKien): void { $this->dieuKien[] = $dieuKien; }

    public function where(): string { return $this->dieuKien ? 'WHERE ' . implode(' AND ', $this->dieuKien) : ''; }
}

/* ===== Nhật ký hoạt động ===== */

/** Ghi một dòng vào bảng nhat_ky. Gọi sau mỗi thao tác quan trọng. */
function log_action(string $hanhDong, string $doiTuong = '', ?int $userId = null): void
{
    $userId ??= $_SESSION['uid'] ?? null;   // mặc định: người đang đăng nhập
    q('INSERT INTO nhat_ky (user_id, hanh_dong, doi_tuong, ip) VALUES (?,?,?,?)',
      [$userId, $hanhDong, mb_substr($doiTuong, 0, 160), client_ip()]);
}

/* ===== Kiểm tra dữ liệu nhập ===== */

/** Trả về câu báo lỗi nếu mật khẩu yếu, ngược lại trả về null. */
function valid_password(string $mk): ?string
{
    if (mb_strlen($mk) < 8) return 'Mật khẩu phải có ít nhất 8 ký tự.';
    if (!preg_match('/[A-Za-z]/', $mk) || !preg_match('/\d/', $mk)) return 'Mật khẩu phải gồm cả chữ và số.';
    return null;
}

/** Bỏ dấu tiếng Việt: "Cương" -> "Cuong". */
function bo_dau(string $chu): string
{
    static $bang = null;
    if ($bang === null) {
        $nhom = ['a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ', 'o' => 'òóọỏõôồốộổỗơờớợởỡ',
                 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ'];
        foreach ($nhom as $khongDau => $cacKyTu) {
            foreach (mb_str_split($cacKyTu) as $kt) {
                $bang[$kt] = $khongDau;
                $bang[mb_strtoupper($kt)] = strtoupper($khongDau);
            }
        }
    }
    return strtr($chu, $bang);
}

/**
 * Mật khẩu mặc định khi khoa cấp tài khoản = TÊN (từ cuối của họ tên, bỏ dấu, viết hoa chữ đầu) + MÃ ĐỊNH DANH.
 * Ví dụ: "Võ Tiếc Cương" + "4751050024" -> "Cuong4751050024". Người dùng bắt buộc đổi ở lần đăng nhập đầu.
 */
function mat_khau_mac_dinh(string $hoTen, string $maDinhDanh): string
{
    $cacTu = preg_split('/\s+/', trim($hoTen));
    $ten = preg_replace('/[^A-Za-z]/', '', bo_dau(end($cacTu) ?: ''));
    return ucfirst(strtolower($ten ?: 'Mk')) . $maDinhDanh;
}

/* ===== Kỳ thi (dùng ở cả trang chủ và trang admin) ===== */

/** Câu SELECT lấy kỳ thi kèm môn, khoa, giảng viên, học kỳ, thời điểm bắt đầu/kết thúc. Nối thêm WHERE phía sau. */
function ky_thi_sql(): string
{
    return "SELECT k.*, hp.ten AS mon, hp.khoa_id, kh.ten AS khoa, gv.ho_ten AS giang_vien, hk.ten AS hoc_ky,
              (SELECT MIN(TIMESTAMP(c.ngay, c.gio_mo))   FROM ca_thi c WHERE c.ky_thi_id = k.id) AS bat_dau,
              (SELECT MAX(TIMESTAMP(c.ngay, c.gio_dong)) FROM ca_thi c WHERE c.ky_thi_id = k.id) AS ket_thuc,
              (SELECT COUNT(*)                           FROM ca_thi c WHERE c.ky_thi_id = k.id) AS so_ca
            FROM ky_thi k
            LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
            LEFT JOIN khoa kh     ON kh.id = hp.khoa_id
            LEFT JOIN users gv    ON gv.id = k.giang_vien_id
            LEFT JOIN hoc_ky hk   ON hk.id = k.hoc_ky_id";
}

/** Trạng thái hiển thị của kỳ thi: trả về [nhãn, màu]. */
function ky_thi_status(array $k): array
{
    if ($k['trang_thai'] === 'da_khoa')   return ['Đã khóa', 'red'];
    if ($k['trang_thai'] === 'tu_choi')   return ['Bị từ chối', 'red'];
    if ($k['trang_thai'] === 'nhap')      return ['Bản nháp', 'gray'];
    if ($k['trang_thai'] === 'cho_duyet') return ['Chờ duyệt', 'orange'];
    if (empty($k['bat_dau']))             return ['Chưa có ca thi', 'gray'];

    $bayGio = time();
    if ($bayGio < strtotime($k['bat_dau']))   return ['Sắp diễn ra', 'blue'];
    if ($bayGio <= strtotime($k['ket_thuc'])) return ['Đang diễn ra', 'green'];
    return ['Đã kết thúc', 'gray'];
}
