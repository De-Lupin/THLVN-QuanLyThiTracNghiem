<?php
// Trang hướng dẫn sử dụng (nội dung tĩnh)
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Hướng dẫn';
$nav = 'hd';
require ROOT . '/app/views/header.php'; ?>
<h1>Hướng dẫn sử dụng</h1>
<div class="grid g2">
  <div class="card"><h3>Sinh viên</h3>
    <ol>
      <li>Tài khoản do Khoa cấp. Tên đăng nhập là <b>mã số sinh viên</b>.</li>
      <li>Mật khẩu mặc định là <b>Tên + MSSV</b> (ví dụ <code>Cuong4751050024</code>).</li>
      <li>Ở lần đăng nhập đầu tiên, hệ thống yêu cầu <b>đổi mật khẩu</b>.</li>
      <li>Sau đó xem lịch thi và vào phòng thi khi đến giờ.</li>
    </ol></div>
  <div class="card"><h3>Giảng viên, cán bộ coi thi, Trưởng khoa, Admin</h3>
    <p>Dùng tài khoản nội bộ do trường cấp (mã cán bộ). Quên mật khẩu: chọn <b>Quên mật khẩu</b>, nhập email hoặc mã đăng nhập, nhận mã xác nhận 6 số qua email rồi đặt mật khẩu mới.</p></div>
  <div class="card" id="quy-che"><h3>Quy chế thi</h3>
    <ul><li>Chỉ vào phòng thi khi có tên trong danh sách đã duyệt và trong thời gian mở ca.</li><li>Không chuyển tab, không mở ứng dụng khác khi đang làm bài.</li><li>Khi mất kết nối, báo ngay cán bộ coi thi để được cho tiếp tục bài đã lưu.</li></ul></div>
  <div class="card"><h3>Hỗ trợ</h3><p>Liên hệ Khoa Công nghệ thông tin – Trường Đại học Quy Nhơn hoặc quản trị viên hệ thống.</p></div>
</div>
<?php require ROOT . '/app/views/footer.php';
