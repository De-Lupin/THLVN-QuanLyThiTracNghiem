<?php
require_once __DIR__ . '/chung/ham_chung.php';
$tieu_de_trang = 'Hướng dẫn';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Hướng dẫn sử dụng cho sinh viên</h2>
<fieldset>
<legend>Các bước vào thi</legend>
<ol>
    <li>Đăng nhập bằng mã sinh viên và mật khẩu.</li>
    <li>Ở trang chủ, xem khung "Kỳ thi sắp tới" hoặc "Đã đến giờ thi".</li>
    <li>Bấm "Vào phòng thi" hoặc "Vào phòng chờ", đọc lưu ý quan trọng, tích đồng ý và nhập mã vào phòng thi do giáo viên hoặc nhà trường cung cấp.</li>
    <li>Ở phòng chờ, đồng hồ đếm ngược 10 giây rồi trang tự chuyển vào phòng thi, không cần chờ người tổ chức xác nhận.</li>
    <li>Làm bài, đáp án được lưu tự động. Bấm "Nộp bài thi" khi làm xong.</li>
    <li>Xem kết quả khi người tổ chức đã công bố điểm.</li>
</ol>
</fieldset>
<fieldset>
<legend>Các loại kỳ thi</legend>
<ul>
    <li><b>Kiểm tra định kỳ</b> và <b>Kiểm tra giữa kỳ</b>: do giáo viên của lớp học phần tổ chức.</li>
    <li><b>Thi cuối kỳ</b>: do nhà trường tổ chức.</li>
</ul>
</fieldset>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
