<?php
// Thay đổi các giá trị bên dưới nếu MySQL của bạn có mật khẩu.
define('DUONG_DAN_GOC', '/web_trac_nghiem/');

$may_chu = 'localhost';
$ten_co_so_du_lieu = 'web_trac_nghiem';
$ten_tai_khoan_mysql = 'root';
$mat_khau_mysql = '';

date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

try {
    $ket_noi = new PDO(
        "mysql:host=$may_chu;dbname=$ten_co_so_du_lieu;charset=utf8mb4",
        $ten_tai_khoan_mysql,
        $mat_khau_mysql,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $loi) {
    die('Không kết nối được cơ sở dữ liệu: ' . $loi->getMessage());
}
