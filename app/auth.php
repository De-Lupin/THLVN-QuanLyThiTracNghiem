<?php
function login_session(array $u): void {
    session_regenerate_id(true);                      // chống session fixation
    $_SESSION['uid'] = (int)$u['id'];
}
function current_user(): ?array {
    static $cache = [false]; static $sid = null;
    $key = $_SESSION['uid'] ?? 0;
    if ($cache[0] !== false && $sid === $key) return $cache[0];
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = fetch_one("SELECT * FROM users WHERE id = ? AND trang_thai = 'hoat_dong'", [$_SESSION['uid']]);
        if (!$u) unset($_SESSION['uid']);
    }
    if (!$u && !empty($_COOKIE['remember']) && is_string($_COOKIE['remember']) && str_contains($_COOKIE['remember'], ':')) {
        [$sel, $val] = explode(':', $_COOKIE['remember'], 2);
        $rt = fetch_one('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()', [$sel]);
        if ($rt && hash_equals($rt['token_hash'], hash('sha256', $val))) {
            $u = fetch_one("SELECT * FROM users WHERE id = ? AND trang_thai = 'hoat_dong'", [$rt['user_id']]);
            if ($u) login_session($u);
        }
    }
    $cache = [$u]; $sid = $_SESSION['uid'] ?? 0;
    return $u;
}
function set_remember_cookie(int $userId): void {
    $sel = bin2hex(random_bytes(12)); $val = bin2hex(random_bytes(32));
    q('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))', [$userId, $sel, hash('sha256', $val)]);
    setcookie('remember', "$sel:$val", ['expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
}
function forget_remember_cookie(): void {
    if (!empty($_COOKIE['remember']) && is_string($_COOKIE['remember'])) {
        [$sel] = explode(':', $_COOKIE['remember'] . ':', 2);
        q('DELETE FROM remember_tokens WHERE selector = ?', [$sel]);
    }
    setcookie('remember', '', ['expires' => time() - 3600, 'path' => '/']);
}
/** @return array{0:bool,1:string} */
function attempt_login(string $id, string $pw, bool $remember): array {
    $generic = 'Tên đăng nhập hoặc mật khẩu không đúng.';
    $u = fetch_one('SELECT * FROM users WHERE ma_dinh_danh = ?', [$id]);
    if (!$u) { password_verify($pw, '$2y$10$usesomesillystringforsaltuQ3x1B2Zp1lK5mQw9n3H4eN8cX6y7u'); return [false, $generic]; }
    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $min = max(1, (int)ceil((strtotime($u['locked_until']) - time()) / 60));
        return [false, "Tài khoản tạm khóa do nhập sai nhiều lần. Thử lại sau $min phút."];
    }
    if (!password_verify($pw, $u['mat_khau_hash'])) {
        $f = (int)$u['failed_attempts'] + 1;
        if ($f >= MAX_LOGIN_FAILS) { q('UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int)LOCK_MINUTES . ' MINUTE) WHERE id = ?', [$u['id']]); log_action('Khóa tạm do đăng nhập sai', $u['ma_dinh_danh'], (int)$u['id']); }
        else q('UPDATE users SET failed_attempts = ? WHERE id = ?', [$f, $u['id']]);
        return [false, $generic];
    }
    if ($u['trang_thai'] === 'cho_xac_minh') return [false, 'Tài khoản chưa được kích hoạt. Hãy mở email và bấm liên kết xác minh.'];
    if ($u['trang_thai'] === 'bi_khoa') return [false, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.'];
    q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?', [$u['id']]);
    login_session($u);
    if (password_needs_rehash($u['mat_khau_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET mat_khau_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    if ($remember) set_remember_cookie((int)$u['id']);
    log_action('Đăng nhập', $u['ma_dinh_danh'], (int)$u['id']);
    return [true, ''];
}
function logout(): void {
    $uid = $_SESSION['uid'] ?? null;
    if ($uid) log_action('Đăng xuất', '', (int)$uid);
    forget_remember_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']); }
    session_destroy();
}
function safe_next(string $n): string {
    if ($n === '' || $n[0] !== '/' || str_starts_with($n, '//') || str_contains($n, '\\')) return '';
    return $n;   // chỉ cho phép đường dẫn nội bộ (chống open redirect)
}
function home_for(array $u): string {
    if ($u['vai_tro'] === 'admin') return url('admin/index.php');
    if ($u['vai_tro'] === 'can_bo') return url('can-bo/ca-thi.php');
    return url('index.php'); }
function require_login(): array {
    $u = current_user();
    if (!$u) redirect('dang-nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    return $u;
}
function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['vai_tro'], $roles, true)) {
        http_response_code(403);
        exit('<!doctype html><meta charset="utf-8"><title>403</title><body style="font-family:sans-serif;padding:40px"><h2>403 – Bạn không có quyền truy cập trang này</h2><p><a href="' . e(url('index.php')) . '">Về trang chủ</a></p>');
    }
    return $u;
}
function new_token(): array { $t = bin2hex(random_bytes(32)); return [$t, hash('sha256', $t)]; }
