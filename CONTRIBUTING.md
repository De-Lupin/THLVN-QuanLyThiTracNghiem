# Quy tắc làm việc nhóm

## 1. Nhánh (branch)
- `main`: bản ổn định, KHÔNG code trực tiếp.
- `develop`: nhánh tích hợp của cả nhóm.
- `feature/<ten-chuc-nang>`: mỗi chức năng một nhánh (vd `feature/dang-nhap`).
- `fix/<ten-loi>`: sửa lỗi.

Quy trình: tạo nhánh từ `develop` → code → push → Pull Request vào `develop` → 1 bạn khác review → merge.

## 2. Commit message
`<loại>: <mô tả ngắn>` – các loại: `feat`, `fix`, `docs`, `style`, `refactor`
Ví dụ: `feat: thêm màn hình đăng nhập`

## 3. Phân công theo module (sửa lại cho đúng nhóm)
| Thành viên | Mục báo cáo | Mã yêu cầu |
|---|---|---|
| Cương, Phát | 4.1 Trang chủ · 4.2 Đăng ký · 4.3 Đăng nhập · 4.4 Trang sinh viên · 4.12 Cấp quyền dự thi · 4.15–4.16 Giám sát và sự cố | SR-1.x, SR-2.x, SR-4.3, SR-4.6 |
| Lực, Vinh | 4.5 Làm bài thi · 4.6–4.9 Ngân hàng câu hỏi · 4.10–4.11 Kỳ thi, ca thi · 4.13 Kết quả · 4.14 Ca thi · 4.17 Biên bản | SR-3.x, SR-4.1, 4.2, 4.4, 4.5, 4.7, 4.8 |

## 4. Quy ước code
- Tên file controller: `QuestionController.php`, model: `Question.php`, view: `question/index.php`.
- Mọi truy vấn SQL dùng **prepared statement** (PDO), không nối chuỗi trực tiếp.
- Mật khẩu dùng `password_hash()` / `password_verify()`, không lưu văn bản thuần.
- Dữ liệu in ra HTML phải qua `htmlspecialchars()` để chống XSS.
- Mỗi trang phải gọi `requireRole()` để chặn sai vai trò (sinh viên không được xem điểm người khác).

## 5. Lưu ý
- Luôn `git pull` trước khi bắt đầu code.
- Không đẩy `config/config.php` (chứa mật khẩu CSDL).
- Mỗi công việc tạo 1 Issue, ghi mã yêu cầu SR-x.x và người phụ trách.
