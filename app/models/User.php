<?php
class User
{
    // Tìm người dùng theo tên đăng nhập (dùng chung cho mọi vai trò)
    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::connect()->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }
}
