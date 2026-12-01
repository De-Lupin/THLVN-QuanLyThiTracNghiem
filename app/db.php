<?php
// Kết nối MySQL bằng PDO. Luôn dùng câu lệnh có tham số (dấu ?) để chống SQL injection.

/** Trả về kết nối CSDL (chỉ tạo 1 lần cho mỗi lần tải trang). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // lỗi SQL sẽ báo ra
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // kết quả dạng mảng ['cột' => giá trị]
            PDO::ATTR_EMULATE_PREPARES   => false,                   // dùng prepared statement thật
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

/** Chạy một câu SQL. Ví dụ: q('UPDATE users SET ho_ten = ? WHERE id = ?', ['An', 5]); */
function q(string $sql, array $thamSo = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($thamSo);
    return $st;
}

/** Lấy TẤT CẢ dòng kết quả (mảng các dòng). */
function fetch_all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }

/** Lấy MỘT dòng đầu tiên (hoặc null nếu không có). */
function fetch_one(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }

/** Lấy MỘT giá trị (cột đầu tiên của dòng đầu tiên). Hay dùng cho COUNT(*). */
function fetch_val(string $sql, array $p = [])
{
    $dong = q($sql, $p)->fetch(PDO::FETCH_NUM);
    return $dong ? $dong[0] : null;
}
