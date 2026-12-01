## Thay đổi gì?
<!-- Tóm tắt ngắn gọn -->

## Liên quan đến issue / yêu cầu nào?
Closes #

## Đã kiểm tra chưa?
- [ ] Chạy thử trên máy (XAMPP hoặc `php -S localhost:8000 -t public`)
- [ ] Chạy bộ kiểm thử trong `docs/testcase/` (nếu có sửa chức năng)
- [ ] Không còn cảnh báo/lỗi PHP khi mở các trang bị ảnh hưởng

## Kiểm tra bảo mật (đánh dấu nếu có liên quan)
- [ ] Truy vấn SQL dùng tham số `?` (không ghép chuỗi từ dữ liệu người dùng)
- [ ] Dữ liệu in ra HTML đã qua `e()`
- [ ] Form POST có `csrf_field()` và `csrf_verify()`
- [ ] Trang quản trị đã kiểm tra quyền (`quan_tri()` / `require_role()`)
- [ ] Không commit mật khẩu, khóa bí mật hoặc dữ liệu thật

## Ảnh chụp màn hình (nếu thay đổi giao diện)
