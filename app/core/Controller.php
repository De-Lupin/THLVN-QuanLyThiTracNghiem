<?php
class Controller
{
    // Nạp view: $this->view('student/dashboard', ['user' => $user]);
    protected function view(string $path, array $data = []): void
    {
        extract($data);
        require ROOT . "/app/views/$path.php";
    }

    // Chỉ cho phép vai trò được liệt kê, ngược lại đưa về trang đăng nhập
    protected function requireRole(array $roles): void
    {
        if (empty($_SESSION['user']) || !in_array($_SESSION['user']['role'], $roles, true)) {
            header('Location: /auth/login');
            exit;
        }
    }
}
