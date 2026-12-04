<?php
require_once __DIR__ . '/../../app/sinh_vien.php';
require_role('sinh_vien');
$tieu_de_trang = 'Hướng dẫn';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Hướng dẫn sử dụng</h2>
<ol>
    <li>Xem lịch thi ở mục <a href="lich_thi.php">Lịch thi</a>. Chỉ kỳ thi bạn có tên trong danh sách mới hiển thị.</li>
    <li>Khi gần đến giờ, bấm <b>Vào phòng thi</b>, đọc quy chế, nhập mã vào phòng (do giáo viên/cán bộ coi thi cung cấp) rồi vào phòng chờ.</li>
    <li>Phòng chờ tự chuyển sang phòng thi khi đến giờ và bạn đã được cán bộ coi thi duyệt.</li>
    <li>Đáp án được lưu tự động sau mỗi lần chọn. Hết giờ hệ thống tự nộp bài.</li>
    <li>Sau khi nộp, xem điểm tại trang kết quả khi kỳ thi được công bố.</li>
</ol>
<p><a href="trang_chu.php">‹ Quay lại trang chủ</a></p>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
