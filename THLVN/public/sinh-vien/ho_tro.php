<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
require_role('sinh_vien');
$tieu_de_trang = 'Hỗ trợ';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Hỗ trợ</h2>
<ul>
    <li>Sự cố khi đang thi (mất mạng, lỗi thiết bị): báo ngay <b>cán bộ coi thi</b> tại phòng thi.</li>
    <li>Sai thông tin cá nhân, chưa được xếp lớp học phần: liên hệ <b>Khoa Công nghệ thông tin – ĐH Quy Nhơn</b>.</li>
    <li>Quên mật khẩu: dùng chức năng “Quên mật khẩu” ở trang đăng nhập.</li>
    <li>Thắc mắc về đề thi: <a href="gui_phan_hoi.php">gửi phản hồi</a>.</li>
</ul>
<p><a href="trang_chu.php">‹ Quay lại trang chủ</a></p>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
