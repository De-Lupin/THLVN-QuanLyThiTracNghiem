# Hệ thống quản lý thi trắc nghiệm trực tuyến – Trường ĐH Quy Nhơn

Học phần: Thực hành làm việc nhóm (THLVN) – Nhóm 06 · GVHD: ThS. Đinh Thị Mỹ Cảnh
Công nghệ: **PHP (PDO) + MySQL + HTML/CSS/JS**

## Thành viên
| Họ tên | MSSV |
|---|---|
| Võ Tiếc Cương | 4751050024 |
| Võ Trần Hoàng Phát | 4751050232 |
| Nguyễn Gia Lực | 4751050180 |
| Nguyễn Ngô Công Vinh | 4751050370 |

## Liên kết
Trello: (dán link) · Figma: (dán link) · Testcase: (dán link)

## Cấu trúc thư mục
| Thư mục | Nội dung |
|---|---|
| `public/` | Thư mục web duy nhất mở ra ngoài: `index.php`, CSS, JS, ảnh |
| `app/controllers/<vai-tro>/` | Xử lý logic, chia theo vai trò |
| `app/views/<vai-tro>/` | Giao diện (HTML + PHP), chia theo vai trò |
| `app/models/` | Làm việc với CSDL (User, Question, Exam...) |
| `app/core/` | Router, Controller gốc, kết nối CSDL |
| `config/` | Cấu hình (`config.example.php` là mẫu) |
| `database/` | `schema.sql` (tạo bảng), `seed.sql` (dữ liệu mẫu) |
| `docs/` | Báo cáo, thiết kế giao diện, testcase |
| `tests/` | Kiểm thử |

Vai trò: `student` · `lecturer` · `proctor` (cán bộ coi thi) · `head` (trưởng khoa) · `admin`

## Cài đặt trên máy
1. Cài **XAMPP** (Apache + MySQL + PHP 8).
2. Clone repo vào `C:\xampp\htdocs\`:
   `git clone <link repo> THLVN-PHP`
3. Mở phpMyAdmin, tạo CSDL `thi_trac_nghiem`, rồi **Import** `database/schema.sql` và `database/seed.sql`.
4. Copy `config/config.example.php` thành `config/config.php`, sửa thông tin kết nối.
5. Mở trình duyệt: `http://localhost/THLVN-PHP/public/`

Quy tắc làm việc nhóm: xem [CONTRIBUTING.md](CONTRIBUTING.md).
