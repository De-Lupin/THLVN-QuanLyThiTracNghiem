<?php
// Đăng xuất (chỉ nhận POST + CSRF để người khác không thể ép bạn đăng xuất bằng một đường link)
require __DIR__ . '/../app/bootstrap.php';
if (!is_post()) redirect('index.php');
csrf_verify();
logout();
redirect('index.php');
