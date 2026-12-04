<?php
// File này được gọi ở ĐẦU MỌI TRANG: nạp cấu hình, bật session, kết nối CSDL, nạp các hàm dùng chung.

define('ROOT', dirname(__DIR__));                 // đường dẫn tới thư mục gốc của dự án
require_once ROOT . '/config/config.php';

// Tự tìm đường dẫn web của thư mục public/ (so với thư mục gốc web server) nếu config không khai báo
if (!defined('BASE_PATH')) {
    $gocWebTho    = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');            // rỗng khi chạy bằng dòng lệnh (vd seed_demo.php); realpath('') lại trả về thư mục hiện tại
    $thuMucGocWeb = $gocWebTho !== '' ? str_replace('\\', '/', (string)realpath($gocWebTho)) : '';
    $thuMucPublic = str_replace('\\', '/', (string)realpath(ROOT . '/public'));
    $nam_trong_goc = $thuMucGocWeb !== '' && strncasecmp($thuMucPublic, $thuMucGocWeb, strlen($thuMucGocWeb)) === 0;
    define('BASE_PATH', $nam_trong_goc ? rtrim(substr($thuMucPublic, strlen($thuMucGocWeb)), '/') : '');
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
mb_internal_encoding('UTF-8');

// Hiện hay ẩn lỗi PHP
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(APP_DEBUG ? E_ALL : E_ALL & ~E_NOTICE & ~E_DEPRECATED);

// Bật session (lưu trạng thái đăng nhập). Cookie chỉ gửi qua HTTP, không cho JavaScript đọc.
if (PHP_SAPI !== 'cli') {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_name('TTN_SESSION');
    session_start();

    // Các header bảo mật: chống nhúng trang vào iframe, chống chạy script lạ
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; script-src 'self'; frame-ancestors 'none'");
}

// Nạp các file hàm dùng chung
require_once ROOT . '/app/db.php';       // kết nối CSDL
require_once ROOT . '/app/helpers.php';  // hàm tiện ích (escape, link, CSRF, thông báo...)
require_once ROOT . '/app/ui.php';       // phân trang, biểu đồ, xuất CSV
require_once ROOT . '/app/auth.php';     // đăng nhập, phân quyền
require_once ROOT . '/app/mailer.php';   // gửi email
