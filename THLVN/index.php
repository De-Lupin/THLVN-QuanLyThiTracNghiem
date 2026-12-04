<?php
// Dự phòng khi chạy bằng XAMPP: ai mở nhầm thư mục gốc sẽ được chuyển sang public/
header('Location: public/');
exit;
