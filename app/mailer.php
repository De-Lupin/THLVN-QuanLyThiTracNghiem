<?php
/** Gửi thư. MAIL_MODE = 'log': ghi vào storage/logs/mail.log và hiện liên kết trên màn hình (dùng khi phát triển). */
function send_mail(string $to, string $subject, string $body, ?string $devLink = null): bool {
    if (MAIL_MODE === 'mail') {
        $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
    $line = '[' . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\n$body\n" . str_repeat('-', 60) . "\n";
    @file_put_contents(ROOT . '/storage/logs/mail.log', $line, FILE_APPEND | LOCK_EX);
    if ($devLink) $_SESSION['dev_mail'] = ['to' => $to, 'link' => $devLink];
    return true;
}
function render_dev_mail(): string {
    if (empty($_SESSION['dev_mail'])) return '';
    $m = $_SESSION['dev_mail']; unset($_SESSION['dev_mail']);
    return '<div class="alert alert-info"><strong>Chế độ phát triển (MAIL_MODE = log):</strong> chưa gửi email thật tới ' . e($m['to']) . '.<br>Liên kết trong thư: <a href="' . e($m['link']) . '">' . e($m['link']) . '</a></div>';
}
