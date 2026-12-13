<?php
// Đăng nhập, đăng xuất, phân quyền.

/** Ghi nhận người dùng đã đăng nhập vào session. */
function login_session(array $user): void
{
    session_regenerate_id(true);       // đổi mã phiên để chống session fixation
    $_SESSION['uid'] = (int)$user['id'];
}

/** Trả về người dùng đang đăng nhập (mảng dòng trong bảng users) hoặc null. */
function current_user(): ?array
{
    // Cách 1: đã đăng nhập trong phiên hiện tại
    if (!empty($_SESSION['uid'])) {
        $u = fetch_one("SELECT * FROM users WHERE id = ? AND trang_thai = 'hoat_dong'", [$_SESSION['uid']]);
        if ($u) return $u;
        unset($_SESSION['uid']);       // tài khoản đã bị khóa/xóa
    }
    // Cách 2: không có phiên nhưng có cookie "ghi nhớ đăng nhập"
    return user_from_remember_cookie();
}

/* ----- Ghi nhớ đăng nhập (cookie lưu 30 ngày) ----- */

/** Cookie có dạng "selector:giá_trị". Trong CSDL chỉ lưu bản băm của giá_trị. */
function user_from_remember_cookie(): ?array
{
    $cookie = $_COOKIE['remember'] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, ':')) return null;

    [$selector, $giaTri] = explode(':', $cookie, 2);
    $the = fetch_one('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()', [$selector]);
    if (!$the || !hash_equals($the['token_hash'], hash('sha256', $giaTri))) return null;

    $u = fetch_one("SELECT * FROM users WHERE id = ? AND trang_thai = 'hoat_dong'", [$the['user_id']]);
    if ($u) login_session($u);
    return $u;
}

function set_remember_cookie(int $userId): void
{
    $selector = bin2hex(random_bytes(12));
    $giaTri = bin2hex(random_bytes(32));
    q('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))',
      [$userId, $selector, hash('sha256', $giaTri)]);
    setcookie('remember', "$selector:$giaTri", ['expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function forget_remember_cookie(): void
{
    $cookie = $_COOKIE['remember'] ?? '';
    if (is_string($cookie) && str_contains($cookie, ':')) {
        q('DELETE FROM remember_tokens WHERE selector = ?', [explode(':', $cookie)[0]]);
    }
    setcookie('remember', '', ['expires' => time() - 3600, 'path' => '/']);
}

/* ----- Đăng nhập / đăng xuất ----- */

/** Thử đăng nhập. Trả về [thành công?, câu báo lỗi]. */
function attempt_login(string $maDinhDanh, string $matKhau, bool $ghiNho): array
{
    $loiChung = 'Tên đăng nhập hoặc mật khẩu không đúng.';   // không cho biết sai tên hay sai mật khẩu
    $u = fetch_one('SELECT * FROM users WHERE ma_dinh_danh = ?', [$maDinhDanh]);

    // 1) Không có tài khoản
    if (!$u) return [false, $loiChung];

    // 2) Đang bị khóa tạm do nhập sai nhiều lần
    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $phut = max(1, (int)ceil((strtotime($u['locked_until']) - time()) / 60));
        return [false, "Tài khoản tạm khóa do nhập sai nhiều lần. Thử lại sau $phut phút."];
    }

    // 3) Sai mật khẩu -> đếm số lần sai, đủ số lần thì khóa tạm
    if (!password_verify($matKhau, $u['mat_khau_hash'])) {
        $soLanSai = (int)$u['failed_attempts'] + 1;
        if ($soLanSai >= MAX_LOGIN_FAILS) {
            q('UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int)LOCK_MINUTES . ' MINUTE) WHERE id = ?', [$u['id']]);
            log_action('Khóa tạm do đăng nhập sai', $u['ma_dinh_danh'], (int)$u['id']);
        } else {
            q('UPDATE users SET failed_attempts = ? WHERE id = ?', [$soLanSai, $u['id']]);
        }
        return [false, $loiChung];
    }

    // 4) Mật khẩu đúng nhưng tài khoản đang bị khóa
    if ($u['trang_thai'] === 'bi_khoa') return [false, 'Tài khoản đã bị khóa. Vui lòng liên hệ khoa hoặc quản trị viên.'];

    // 5) Thành công
    q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?', [$u['id']]);
    login_session($u);
    if ($ghiNho) set_remember_cookie((int)$u['id']);
    log_action('Đăng nhập', $u['ma_dinh_danh'], (int)$u['id']);
    return [true, ''];
}

function logout(): void
{
    if (!empty($_SESSION['uid'])) log_action('Đăng xuất', '', (int)$_SESSION['uid']);
    forget_remember_cookie();
    $_SESSION = [];
    session_destroy();
}

/* ----- Phân quyền ----- */

/** Chỉ cho phép đường dẫn nội bộ (bắt đầu bằng 1 dấu /) — chống chuyển hướng sang web lạ. */
function safe_next(string $duongDan): string
{
    if ($duongDan === '' || $duongDan[0] !== '/' || str_starts_with($duongDan, '//') || str_contains($duongDan, '\\')) return '';
    return $duongDan;
}

/** Trang chủ theo vai trò: mở đúng không gian làm việc của từng vai trò. */
function home_for(array $u): string
{
    return match ($u['vai_tro']) {
        'admin', 'truong_khoa' => url('admin/index.php'),
        'can_bo'               => url('can-bo/ca_thi.php'),
        'giang_vien'           => url('giang-vien/giang-vien.php'),
        'sinh_vien'            => url('sinh-vien/index.php'),
        default                => url('index.php'),
    };
}

/**
 * Tài khoản vừa được cấp (hoặc vừa được cấp lại mật khẩu mặc định) phải đổi mật khẩu trước khi làm gì khác.
 * Gọi ở mọi trang: nếu còn cờ phai_doi_mat_khau thì chuyển sang trang đổi mật khẩu.
 */
function bat_buoc_doi_mat_khau(?array $u): void
{
    $trangDuocPhep = ['doi-mat-khau.php', 'dang-xuat.php'];
    if ($u && $u['phai_doi_mat_khau'] && !in_array(basename($_SERVER['SCRIPT_NAME']), $trangDuocPhep, true)) {
        redirect('doi-mat-khau.php');
    }
}

/** Bắt buộc đã đăng nhập; chưa thì chuyển về trang đăng nhập. */
function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('dang-nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    bat_buoc_doi_mat_khau($u);
    return $u;
}

/** Bắt buộc đúng vai trò; sai thì báo 403. Ví dụ: require_role('admin') */
function require_role(string ...$vaiTro): array
{
    $u = require_login();
    if (!in_array($u['vai_tro'], $vaiTro, true)) {
        http_response_code(403);
        exit('<!doctype html><meta charset="utf-8"><title>403</title><body style="font-family:sans-serif;padding:40px"><h2>403 – Bạn không có quyền truy cập trang này</h2><p><a href="' . e(url('index.php')) . '">Về trang chủ</a></p>');
    }
    return $u;
}

/**
 * Đầu mọi trang khu quản trị. Admin và Trưởng khoa cùng dùng giao diện này; Trưởng khoa bị ẩn bớt chức năng
 * và chỉ thấy dữ liệu của khoa mình. $chiAdmin = true: trang chỉ dành cho Admin.
 * Trả về [người dùng, có phải Admin?, khoa bị giới hạn (null = xem tất cả các khoa)].
 */
function quan_tri(bool $chiAdmin = false): array
{
    $u = require_role(...($chiAdmin ? ['admin'] : ['admin', 'truong_khoa']));
    $laAdmin = $u['vai_tro'] === 'admin';
    return [$u, $laAdmin, $laAdmin ? null : (int)$u['khoa_id']];
}

/** Các vai trò Trưởng khoa được phép tạo / quản lý (không được đụng tới Admin hay Trưởng khoa khác). */
const VAI_TRO_TK_QUAN_LY = ['sinh_vien', 'giang_vien', 'can_bo'];

/** Tài khoản $dich có nằm trong phạm vi quản lý của người đang dùng khu quản trị không? */
function duoc_quan_ly_tai_khoan(array $dich, bool $laAdmin, ?int $khoaTK): bool
{
    return $laAdmin || ((int)$dich['khoa_id'] === $khoaTK && in_array($dich['vai_tro'], VAI_TRO_TK_QUAN_LY, true));
}
