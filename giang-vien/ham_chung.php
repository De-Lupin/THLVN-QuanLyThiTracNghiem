<?php
// Hàm dùng chung của khu vực giảng viên: session, kết nối CSDL, e(), CSRF.
// Nhóm đã có ham_chung.php chung (e(), csrf_field(), csrf_verify(), current_user(), require_role())
// thì dùng cái của nhóm, bỏ các hàm trùng tên ở đây.
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/ket_noi.php';

if (!function_exists('e')) {
    /** In dữ liệu ra HTML an toàn. */
    function e(mixed $s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    /** Ô ẩn chứa mã CSRF, đặt trong mọi form POST. */
    function csrf_field(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf']) . '">';
    }
}

if (!function_exists('csrf_verify')) {
    /** Kiểm tra mã CSRF của yêu cầu POST hiện tại. */
    function csrf_verify(): bool
    {
        return !empty($_SESSION['csrf']) && is_string($_POST['csrf_token'] ?? null)
            && hash_equals($_SESSION['csrf'], $_POST['csrf_token']);
    }
}

// CHẠY THỬ: đăng nhập giả + dữ liệu mẫu. Xóa tệp chay_thu.php (và khối dưới) khi dùng bản thật của nhóm.
if (is_file(__DIR__ . '/chay_thu.php')) {
    require_once __DIR__ . '/chay_thu.php';
    gv_demo_khoi_tao();
}
