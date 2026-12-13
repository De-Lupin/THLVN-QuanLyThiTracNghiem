<?php
// Gửi email. Khi học (MAIL_MODE = 'log') chưa gửi thật mà ghi vào storage/logs/mail.log
// và hiện nội dung chính (mã xác nhận) ngay trên màn hình để bạn thử.

function send_mail(string $den, string $tieuDe, string $noiDung, ?string $hienThiDev = null): bool
{
    if (MAIL_MODE === 'mail') {
        $header = 'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
        return @mail($den, '=?UTF-8?B?' . base64_encode($tieuDe) . '?=', $noiDung, $header);
    }
    // Chế độ log
    $logDir = ROOT . '/storage/logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0775, true);
    $dong = '[' . date('Y-m-d H:i:s') . "] TỚI: $den | $tieuDe\n$noiDung\n" . str_repeat('-', 60) . "\n";
    @file_put_contents($logDir . '/mail.log', $dong, FILE_APPEND | LOCK_EX);
    if ($hienThiDev) $_SESSION['dev_mail'] = ['to' => $den, 'text' => $hienThiDev];
    return true;
}

/** Hộp thông báo "chế độ phát triển" kèm nội dung chính của thư (chỉ hiện 1 lần). */
function render_dev_mail(): string
{
    if (empty($_SESSION['dev_mail'])) return '';
    $thu = $_SESSION['dev_mail'];
    unset($_SESSION['dev_mail']);
    return '<div class="alert alert-info"><strong>Chế độ phát triển (MAIL_MODE = log):</strong> chưa gửi email thật tới ' . e($thu['to'])
         . '.<br>Nội dung chính của thư: <b>' . e($thu['text']) . '</b></div>';
}
