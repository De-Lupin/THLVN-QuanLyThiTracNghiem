# Hệ thống quản lý thi trắc nghiệm trực tuyến – ĐH Quy Nhơn

PHP thuần (PDO) + MySQL, chạy bằng XAMPP. Mã nguồn viết đơn giản, mỗi đoạn có chú thích tiếng Việt.

## Cấu trúc thư mục
```
thitracnghiem/
├── public/            ← THƯ MỤC WEB (chỉ thư mục này mở ra trình duyệt)
│   ├── index.php, dang-nhap.php, doi-mat-khau.php, quen-mat-khau.php, ...   (các trang)
│   ├── admin/         ← các trang quản trị (Admin và Trưởng khoa)
│   └── assets/        ← css, js
├── app/               ← code xử lý, không mở trực tiếp
│   ├── bootstrap.php, db.php, auth.php, helpers.php, mailer.php, ui.php, dong_bo.php
│   └── views/         ← header, footer, khung Admin
├── config/            ← config.php
├── database/          ← schema.sql, seed_demo.php
├── storage/           ← logs/ (mail.log), sync/ (tệp CSV tạm khi đồng bộ)
├── docs/              ← báo cáo, thiết kế giao diện, testcase
└── .github/           ← mẫu Issue, Pull Request
```
(Không còn `dang-ky.php`: phần mềm **không có đăng ký**, tài khoản do khoa cấp.)

## Quy trình tài khoản
- Tài khoản do **Admin hoặc Trưởng khoa cấp** (mục *Người dùng & phân quyền*) hoặc đồng bộ từ tệp CSV.
- **Mật khẩu mặc định = Tên + mã định danh.** Tên = từ cuối của họ tên, bỏ dấu, viết hoa chữ đầu. Ví dụ *Võ Tiếc **Cương***, MSSV 4751050024 → `Cuong4751050024`.
- **Lần đăng nhập đầu tiên bắt buộc đổi mật khẩu.**
- **Quên mật khẩu:** nhập Email hoặc MSSV → “Gửi mã xác nhận” (mã 6 số qua email, hiệu lực 10 phút) → nhập mã → “Xác nhận” → đặt mật khẩu mới.

## Yêu cầu hệ thống
- **PHP 8.1 trở lên** (mã dùng `match`, `str_starts_with`, kiểu trả về `never`) với 2 extension `pdo_mysql` và `mbstring` — bản XAMPP mới đã bật sẵn. Bộ kiểm thử gốc chạy trên PHP 8.3 + MariaDB 10.11.
- **MySQL / MariaDB** (XAMPP đi kèm MariaDB). Thư mục `storage/logs` và `storage/sync` phải ghi được.

## Cài đặt với XAMPP (Windows)
1. Chép thư mục `thitracnghiem` vào `C:\xampp\htdocs\`.
2. Mở XAMPP Control Panel, **Start** Apache và MySQL.
3. Vào http://localhost/phpmyadmin → **Import** → chọn `database/schema.sql` (tạo bảng, danh mục khoa/học kỳ/quyền và tài khoản Admin `AD0001` / `Admin@123`). Import lại nhiều lần vẫn an toàn. Nếu trước đây đã import bản schema cũ có dữ liệu mẫu hỏng: **DROP DATABASE thitracnghiem** rồi import lại.
4. (Nên làm) Tạo dữ liệu mẫu (chỉ chạy được khi chưa có người dùng nào ngoài Admin): mở CMD tại thư mục dự án, chạy `C:\xampp\php\php.exe database\seed_demo.php`.
5. Mở **http://localhost/thitracnghiem/public/**

Đường dẫn web được tự nhận biết; MySQL có mật khẩu thì sửa `config/config.php`.

### Cách an toàn hơn: trỏ thẳng vào `public/`
Để chỉ `public/` được phép mở ra web, các thư mục khác hoàn toàn nằm ngoài tầm với của trình duyệt, tạo VirtualHost trong `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    ServerName thitracnghiem.local
    DocumentRoot "C:/xampp/htdocs/thitracnghiem/public"
    <Directory "C:/xampp/htdocs/thitracnghiem/public">
        Require all granted
    </Directory>
</VirtualHost>
```
rồi thêm dòng `127.0.0.1 thitracnghiem.local` vào `C:\Windows\System32\drivers\etc\hosts`, khởi động lại Apache và mở http://thitracnghiem.local/.  
Nếu **không** làm vậy, các thư mục `app/`, `config/`, `database/`, `storage/`, `docs/` vẫn được chặn bằng tệp `.htaccess` (có hiệu lực với Apache của XAMPP, **không** có hiệu lực với `php -S`).

### Chạy nhanh không cần Apache (để học / thử)
```
php -S localhost:8000 -t public
```

## Tài khoản mẫu (sau bước 4)
| Vai trò | Đăng nhập | Mật khẩu lần đầu | Ghi chú |
|---|---|---|---|
| Admin | `AD0001` | `Admin@123` | không bắt đổi (để demo) |
| Trưởng khoa CNTT | `TK0001` | `TamTK0001` | phải đổi mật khẩu |
| Trưởng khoa Toán | `TK0002` | `LanTK0002` | phải đổi mật khẩu |
| Giảng viên | `GV0012` | `AnGV0012` | |
| Cán Bộ |'CB0005' | 'HaCB0005'|| phải đổi mật khẩu |
| Sinh viên | `4751050011` | `Cuong4751050011` | “Trần Quốc Cương” |

Chỉ **Admin** và **Trưởng khoa** có giao diện riêng (khu quản trị); các vai trò khác đăng nhập được nhưng chỉ thấy trang công khai.

## Admin và Trưởng khoa: cùng một giao diện, Trưởng khoa bị ẩn bớt
| Chức năng | Admin | Trưởng khoa |
|---|---|---|
| Dashboard | Toàn trường + hoạt động gần đây | Chỉ khoa mình + kỳ thi chờ duyệt |
| Người dùng & phân quyền | Tất cả tài khoản, mọi vai trò | Chỉ sinh viên / giảng viên / cán bộ **của khoa mình** |
| Cấp tài khoản mới | Mọi vai trò, mọi khoa | Chỉ 3 vai trò trên, khoa cố định là khoa mình |
| Quản lý kỳ thi | Tất cả; duyệt, **khóa / mở khóa** | Chỉ khoa mình; **duyệt** kỳ thi quan trọng |
| Ngân hàng câu hỏi | Tất cả; **ẩn / bật lại** | Chỉ khoa mình; chỉ xem |
| Thống kê & báo cáo | Chọn khoa tùy ý | Cố định khoa mình |
| Đồng bộ dữ liệu, Nhật ký hoạt động | Có | **Ẩn** (403) |

## Đọc code từ đâu?
`app/bootstrap.php` (chạy đầu mọi trang) → `app/helpers.php` → `app/auth.php` → một trang đơn giản như `public/dang-nhap.php` → các trang admin (`public/admin/nguoi-dung.php` là ví dụ đầy đủ nhất). Mỗi trang theo thứ tự: **kiểm tra quyền → xử lý nút bấm (POST) → lấy dữ liệu → hiển thị HTML**. Bản đồ màn hình ↔ tệp: `docs/thiet-ke-giao-dien/README.md`.

## Kiểm thử
Bộ kiểm thử tự động (132 ca) và kết quả nằm trong `docs/testcase/`. Cách chạy ghi ở đầu `chay_kiem_thu.py`.

## Bảo mật đã áp dụng
- Prepared statements (chống SQL injection); `e()` cho mọi dữ liệu in ra (chống XSS); CSRF token cho mọi form POST.
- Mật khẩu băm `password_hash`; mã khôi phục chỉ lưu bản băm, dùng một lần, hết hạn 10 phút, sai 5 lần thì khóa mã.
- Đăng nhập sai 5 lần → khóa tạm 5 phút; lỗi chung; đổi mã phiên khi đăng nhập; chặn open redirect.
- Phân quyền kiểm tra ở **máy chủ** cho từng thao tác; mọi thao tác quan trọng ghi **Nhật ký hoạt động**.
- **Lưu ý:** mật khẩu mặc định “Tên + mã” dễ đoán, chỉ an toàn vì buộc đổi ngay lần đầu; chỉ cấp tài khoản ngay trước khi phát cho sinh viên.

## Giới hạn của bản này
- Khu sinh viên: đã có phòng thi làm bài, lưu đáp án tự động, nộp bài và xem kết quả. Khi Trưởng khoa duyệt kỳ thi, danh sách dự thi được lập từ lớp học phần; cán bộ coi thi xếp ca và duyệt sinh viên trước khi vào thi.
- **Email chưa gửi thật:** `MAIL_MODE = 'log'` ghi thư vào `storage/logs/mail.log` và **hiện mã xác nhận trên màn hình** để thử. Chạy thật: đổi sang `'mail'` (SMTP) hoặc PHPMailer.
- Đồng bộ nhập từ tệp CSV; lịch tự động chỉ lưu cấu hình. Xuất PDF dùng chức năng in của trình duyệt.
- Chạy thật: `APP_DEBUG = false`, đặt mật khẩu MySQL, dùng HTTPS, đổi mật khẩu Admin mẫu.

## Đưa lên GitHub
```bash
cd thitracnghiem
git init
git add .
git commit -m "Khởi tạo dự án thi trắc nghiệm"
git branch -M main
git remote add origin https://github.com/<tên-bạn>/<tên-repo>.git
git push -u origin main
```
Tạo repo trống trên GitHub trước (không tick “Add a README”). **Đừng commit mật khẩu thật** vào `config/config.php`; `.gitignore` đã loại `storage/logs`, `storage/sync` và `.env`.
