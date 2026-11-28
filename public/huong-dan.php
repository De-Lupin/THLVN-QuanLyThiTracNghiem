<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Hướng dẫn'; $nav = 'hd';
require ROOT . '/app/views/header.php'; ?>
<h1>Hướng dẫn sử dụng</h1>
<div class="grid g2">
<div class="card"><h3>Sinh viên</h3><ol><li>Chọn <b>Đăng ký</b>, tạo tài khoản bằng mã số sinh viên và mật khẩu.</li><li>Hoàn thiện hồ sơ (họ tên, email, lớp, khoa, số điện thoại).</li><li>Mở email và bấm liên kết xác minh để kích hoạt tài khoản.</li><li>Đăng nhập bằng MSSV để xem lịch thi và vào phòng thi.</li></ol></div>
<div class="card"><h3>Giảng viên, cán bộ coi thi, Trưởng khoa, Admin</h3><p>Dùng tài khoản nội bộ do trường cấp (mã cán bộ). Nếu chưa có mật khẩu hoặc quên mật khẩu, chọn <b>Quên mật khẩu</b> và nhập email của trường.</p></div>
<div class="card" id="quy-che"><h3>Quy chế thi</h3><ul><li>Chỉ vào phòng thi khi có tên trong danh sách đã duyệt và trong thời gian mở ca.</li><li>Không chuyển tab, không mở ứng dụng khác khi đang làm bài.</li><li>Khi mất kết nối, báo ngay cán bộ coi thi để được cho tiếp tục bài đã lưu.</li></ul></div>
<div class="card"><h3>Hỗ trợ</h3><p>Liên hệ Khoa Công nghệ thông tin – Trường Đại học Quy Nhơn hoặc quản trị viên hệ thống.</p></div>
</div>
<?php require ROOT . '/app/views/footer.php';
