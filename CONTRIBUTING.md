# Quy tắc làm việc nhóm

## 1. Nhánh
- `main`: bản ổn định, KHÔNG code trực tiếp · `develop`: nhánh tích hợp
- `feature/<ten-chuc-nang>` (vd `feature/dang-nhap`) · `fix/<ten-loi>`
- Quy trình: tạo nhánh từ `develop` → code → push → Pull Request vào `develop` → bạn khác review → merge.

## 2. Commit message
`<loại>: <mô tả>` với loại = `feat`, `fix`, `docs`, `style`, `refactor`. Ví dụ: `feat: thêm trang quên mật khẩu`.

## 3. Code để ở đâu
| Loại code | Thư mục |
|---|---|
| Trang người dùng truy cập (mỗi trang một file) | `public/` (trang Admin: `public/admin/`) |
| CSS, JS, ảnh | `public/assets/css`, `js`, `img` |
| Hàm dùng chung (đăng nhập, CSDL, gửi thư, hàm tiện ích) | `app/` |
| Khung giao diện (header, footer, khung Admin) | `app/views/` |
| Cấu hình | `config/` |
| Tạo bảng, dữ liệu mẫu | `database/` |
| Log, file đồng bộ sinh ra khi chạy | `storage/` (không đẩy lên Git) |

Quy tắc: **chỉ `public/` được mở ra web**; code logic nằm ngoài `public/`.

## 4. Quy ước code
- Mọi SQL dùng prepared statement (PDO), không nối chuỗi.
- In dữ liệu ra HTML phải qua `e()`; form POST phải có `csrf_field()`.
- Mật khẩu dùng `password_hash()` / `password_verify()`.
- Trang cần quyền gọi `require_role(...)` hoặc `require_login()` ở đầu file.

## 5. Lưu ý
- `git pull` trước khi bắt đầu code. Không ghi mật khẩu CSDL thật vào `config/config.php`; dùng biến môi trường `DB_PASS`.
- Mỗi công việc tạo 1 Issue, ghi mã yêu cầu SR-x.x và người phụ trách.
