<?php
// ===== CẤU HÌNH – chỉ cần sửa file này khi chuyển sang máy khác =====

define('APP_DEBUG', true);   // true: hiện lỗi chi tiết (khi học). Khi nộp/đưa lên chạy thật: false
// BASE_PATH (đường dẫn web tới thư mục public/) được TỰ NHẬN BIẾT, thường không cần khai báo:
//   - mở bằng http://localhost/thitracnghiem/public/  -> '/thitracnghiem/public'
//   - trỏ VirtualHost / php -S thẳng vào public/       -> ''
// Chỉ khi tự nhận sai mới bỏ dấu // ở dòng dưới và sửa lại:
// define('BASE_PATH', '/thitracnghiem/public');

// Kết nối MySQL (XAMPP mặc định: user root, không có mật khẩu)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'thitracnghiem');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Gửi email: 'log' = ghi vào storage/logs/mail.log (dùng khi học), 'mail' = gửi thật bằng hàm mail()
define('MAIL_MODE', 'log');
define('MAIL_FROM', 'no-reply@qnu.edu.vn');

define('MAX_LOGIN_FAILS', 5);   // sai mật khẩu quá số lần này thì khóa tạm
define('LOCK_MINUTES', 5);      // thời gian khóa tạm (phút)
define('PER_PAGE', 10);         // số dòng mỗi trang trong bảng
define('MIN_CAU_MUC_DO', 5);    // ngân hàng có ít hơn số câu này ở một mức độ thì cảnh báo "thiếu câu"
define('REVEAL_EMAIL_EXISTS', true); // true: báo "Không tìm thấy tài khoản" khi email sai (theo SR-2.3)
