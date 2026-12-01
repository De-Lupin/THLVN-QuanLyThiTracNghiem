<?php
// Kết nối cơ sở dữ liệu cho khu vực giảng viên (hàm db() trả về PDO).
// Nhóm đã có ket_noi.php dùng chung thì dùng cái của nhóm, chỉ cần có hàm db() trả về PDO.
// Dùng MySQL: đổi DB_KIEU thành 'mysql' và sửa thông tin bên dưới (mật khẩu lấy từ biến môi trường DB_PASS).
const DB_KIEU = 'mysql';
const DB_HOST = '127.0.0.1';
const DB_TEN  = 'thi_trac_nghiem';
const DB_USER = 'root';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if (DB_KIEU === 'mysql') {
        $pass = getenv('DB_PASS') ?: '';
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_TEN . ';charset=utf8mb4', DB_USER, $pass, $opt);
    } else {
        $pdo = new PDO('sqlite:' . __DIR__ . '/du_lieu_chay_thu.sqlite', null, null, $opt);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}
