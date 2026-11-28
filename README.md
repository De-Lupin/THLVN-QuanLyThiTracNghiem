# Hệ thống quản lý thi trắc nghiệm trực tuyến – ĐH Quy Nhơn

Học phần: Thực hành làm việc nhóm (THLVN) – Nhóm 06 · GVHD: ThS. Đinh Thị Mỹ Cảnh
Công nghệ: **PHP thuần (PDO) + MySQL**, chạy bằng XAMPP. Phạm vi bản này: Trang chủ chung, Đăng ký / Đăng nhập / Quên mật khẩu và 7 màn hình Admin (SCR-001 → SCR-014).

## Thành viên
| Họ tên | MSSV |
|---|---|
| Võ Tiếc Cương | 4751050024 |
| Võ Trần Hoàng Phát | 4751050232 |
| Nguyễn Gia Lực | 4751050180 |
| Nguyễn Ngô Công Vinh | 4751050370 |

Trello: (dán link) · Figma: (dán link) · Testcase: (dán link)

## Cấu trúc thư mục
```
thitracnghiem/
├── public/            ← THƯ MỤC WEB (chỉ thư mục này mở ra trình duyệt)
│   ├── index.php, dang-nhap.php, dang-ky.php, ...   (các trang)
│   ├── admin/         ← các trang quản trị
│   └── assets/        ← css, js, img
├── app/               ← code xử lý, không mở trực tiếp
│   ├── bootstrap.php, db.php, auth.php, helpers.php, mailer.php
│   └── views/         ← header, footer, khung Admin
├── config/            ← config.php
├── database/          ← schema.sql, seed_demo.php
├── storage/           ← logs/, sync/ (file sinh ra khi chạy)
├── docs/              ← báo cáo, thiết kế giao diện, testcase
└── .github/           ← mẫu Issue, Pull Request
```

## 1. Cài đặt (XAMPP trên Windows)
1. Clone repo vào `htdocs` với tên thư mục `thitracnghiem`:
   `git clone <link repo> thitracnghiem`
2. Mở XAMPP, bấm **Start** cho **Apache** và **MySQL**.
3. Vào http://localhost/phpmyadmin → tab **Import** → chọn `database/schema.sql` → **Import**.
4. Tạo dữ liệu mẫu: mở CMD tại thư mục dự án và chạy
   `C:\xampp\php\php.exe database\seed_demo.php`
5. Mở http://localhost/thitracnghiem/public/ (hoặc http://localhost/thitracnghiem/, sẽ tự chuyển sang `public/`).

Nếu MySQL có mật khẩu hoặc thư mục dự án tên khác, đặt biến môi trường `DB_PASS`, `APP_BASE_PATH` hoặc sửa `config/config.php` (`BASE_PATH` phải trỏ tới thư mục `public`).

## 2. Tài khoản mẫu (sau bước 4)
| Vai trò | Mã đăng nhập | Mật khẩu |
|---|---|---|
| Admin | `AD0001` | `Admin@123` |
| Giảng viên | `GV0012`, `GV0013`, `GV0020` | `Demo@123` |
| Cán bộ coi thi | `CB0005` | `Demo@123` |
| Trưởng khoa | `TK0001` | `Demo@123` |
| Sinh viên | `4751050010` … `4751050021` | `Demo@123` |

Chỉ **Admin** có giao diện riêng trong bản này; các vai trò khác đăng nhập được nhưng chỉ thấy trang công khai.

## 3. Bản đồ màn hình → tệp
| Mã | Màn hình | Tệp |
|---|---|---|
| SCR-001 | Trang chủ | `public/index.php` (+ `lich-thi.php`, `ky-thi.php`, `thong-bao.php`, `huong-dan.php`, `vao-thi.php`) |
| SCR-002/003/004 | Đăng ký bước 1/2/3 | `public/dang-ky.php?buoc=1..3`, `public/xac-minh.php` |
| SCR-005 | Đăng nhập | `public/dang-nhap.php`, `public/dang-xuat.php` |
| SCR-006 / 007 | Quên / đặt lại mật khẩu | `public/quen-mat-khau.php`, `public/dat-lai-mat-khau.php` |
| SCR-008 | Admin – Dashboard | `public/admin/index.php` |
| SCR-009 | Người dùng & phân quyền | `public/admin/nguoi-dung.php`, `nguoi-dung-form.php` |
| SCR-010 | Quản lý kỳ thi | `public/admin/ky-thi.php`, `ky-thi-chi-tiet.php` |
| SCR-011 | Ngân hàng câu hỏi | `public/admin/ngan-hang.php`, `cau-hoi-chi-tiet.php` |
| SCR-012 | Thống kê & báo cáo | `public/admin/thong-ke.php` |
| SCR-013 | Đồng bộ dữ liệu | `public/admin/dong-bo.php` |
| SCR-014 | Nhật ký hoạt động | `public/admin/nhat-ky.php` |

Quy tắc làm việc nhóm: xem [CONTRIBUTING.md](CONTRIBUTING.md).
