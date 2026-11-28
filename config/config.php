<?php
// ====== CẤU HÌNH – sửa cho phù hợp máy của bạn ======
define('APP_DEBUG', true);                    // đưa vào chạy thật: đổi thành false
define('BASE_PATH', getenv('APP_BASE_PATH') !== false ? getenv('APP_BASE_PATH') : '/thitracnghiem/public');  // đường dẫn tới thư mục public trong htdocs

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'thitracnghiem');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('MAIL_MODE', 'log');                   // 'log' = ghi thư vào storage/logs/mail.log (dùng khi dev), 'mail' = gửi bằng hàm mail() của PHP
define('MAIL_FROM', 'no-reply@qnu.edu.vn');

define('MAX_LOGIN_FAILS', 5);                 // sai quá số lần này sẽ tạm khóa
define('LOCK_MINUTES', 5);
define('PER_PAGE', 10);
define('MIN_CAU_MUC_DO', 5);                  // dưới số câu này ở một mức độ thì cảnh báo thiếu câu
define('REVEAL_EMAIL_EXISTS', true);          // true: báo "Không tìm thấy tài khoản" ở trang quên mật khẩu (theo SR-2.3); false: luôn trả lời chung chung (an toàn hơn)
