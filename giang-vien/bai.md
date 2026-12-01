# Giảng viên – Ngân hàng câu hỏi, Thống kê câu hỏi, Phòng thi & bảng điểm

Người làm: Vinh Nguyễn · Vai trò: Giảng viên · Bám theo 4 màn phác thảo: "Ngân hàng câu hỏi", "Thêm / sửa câu hỏi", "Thống kê ngân hàng câu hỏi", "Phòng thi & bảng điểm".

## Cách chạy thử

Mở Terminal ở thư mục `Giangvien` (hoặc thư mục cha của nó) rồi gõ:

```
php -S localhost:8000
```

- Chạy trong thư mục `Giangvien`: mở `http://localhost:8000/index.php`
- Chạy ở thư mục cha: mở `http://localhost:8000/Giangvien/index.php`

Mặc định dùng SQLite nên không cần cài MySQL. Bảng và dữ liệu mẫu tự được tạo ở lần chạy đầu (3 môn, 14 câu hỏi, 3 lớp học phần, 6 sinh viên, 2 kỳ thi mẫu, 4 bài làm). Nếu đã có tệp `du_lieu_chay_thu.sqlite` từ bản trước thì cứ chạy tiếp, hệ thống tự thêm phần mới. Muốn làm lại dữ liệu mẫu thì xóa tệp `du_lieu_chay_thu.sqlite`. Muốn dùng MySQL thì đổi `DB_KIEU` thành `'mysql'` trong `ket_noi.php` và chạy `cau_hoi.sql`, `phong_thi.sql`.

## Các tệp trong thư mục

| Tệp | Việc làm |
|---|---|
| `index.php` | Trang vào, chuyển tới Ngân hàng câu hỏi |
| `giang-vien.php` | Cửa vào chung, chỉ nhận tham số `p` rồi gọi đúng trang (`ngan-hang`, `form`, `thong-ke`, `phong-thi`) |
| `trang_ngan_hang.php` | Ngân hàng câu hỏi: danh sách, lọc, chi tiết, ẩn / xóa / bật lại, xóa vĩnh viễn hai bước |
| `trang_them_sua.php` | Thêm / sửa câu hỏi, tải hình, kiểm tra trùng |
| `trang_thong_ke.php` | Cơ cấu câu hỏi theo mức độ, chất lượng câu hỏi, cảnh báo thiếu câu |
| `trang_phong_thi.php` | Tạo / sửa kỳ thi, ma trận theo mức độ, danh sách kỳ thi, xem bảng điểm |
| `ham_ngan_hang.php` | Xử lý dữ liệu của ngân hàng câu hỏi (PDO) |
| `ham_thong_ke.php` | Xử lý dữ liệu của thống kê câu hỏi |
| `ham_phong_thi.php` | Xử lý dữ liệu của phòng thi và bảng điểm |
| `dau_trang.php`, `chan_trang.php` | Khung giao diện giảng viên |
| `giao_dien.css` | Giao diện |
| `ngan_hang_cau_hoi.js` | Chọn tất cả, xác nhận hai bước, xem trước hình, kiểm tra trùng |
| `phong_thi.js` | Lọc lớp theo môn, kiểm tra số câu theo ma trận, lọc kỳ thi theo lớp |
| `cau_hoi.sql` | Bảng `cau_hoi`, `dap_an`, `phan_cong_mon` cho MySQL của nhóm |
| `phong_thi.sql` | Bảng `lop_hoc_phan`, `sinh_vien`, `lop_sinh_vien`, `ky_thi`, `de_thi_cau_hoi`, `bai_lam`, `bai_lam_chi_tiet` |
| `ket_noi.php` | Hàm `db()` trả về PDO |
| `ham_chung.php` | Session, `e()`, `csrf_field()`, `csrf_verify()` |
| `chay_thu.php` | **Chỉ để chạy thử**: đăng nhập giả làm giảng viên, tạo bảng, dữ liệu mẫu |

## Khi ghép vào dự án thật của nhóm

- Xóa `chay_thu.php`. `ham_chung.php` tự bỏ qua đoạn chạy thử khi không còn tệp này.
- Nếu nhóm đã có `ket_noi.php` và `ham_chung.php` dùng chung thì dùng của nhóm, chỉ cần có các hàm: `db()` trả về PDO, `e()`, `csrf_field()`, `csrf_verify()`, `current_user()` (trả về mảng có khóa `id`), `require_role('giang_vien')`. Tên khác thì chỉ sửa trong 6 hàm đầu `ham_ngan_hang.php` (`gv_db`, `gv_user_id`, `gv_csrf_ok`, `gv_csrf_field`, `gv_e`, `gv_ghi_nhat_ky`).
- Tên bảng và cột là giả định, cần đối chiếu với `schema.sql` của nhóm: `mon_hoc(id, ten_mon)`, `phan_cong_mon`, `lop_hoc_phan(id, ma_lop, ten_lop, mon_hoc_id, giang_vien_id)`, `sinh_vien(id, ma_sinh_vien, ho_ten)`, `lop_sinh_vien`, `ky_thi`, `de_thi_cau_hoi`, `bai_lam(ky_thi_id, sinh_vien_id, lan_thi, diem)`, `bai_lam_chi_tiet(bai_lam_id, cau_hoi_id, dung)`. Nếu phần làm bài của sinh viên đã có bảng riêng thì sửa tên bảng trong `ham_thong_ke.php` và `ham_phong_thi.php` cho khớp.
- Tên vai trò giảng viên trong CSDL có thể khác `giang_vien`.
- Thêm vào `.gitignore`: `Giangvien/anh_cau_hoi/` (hình tải lên, tự tạo khi chạy) và `Giangvien/du_lieu_chay_thu.sqlite`.

## Cách hiểu các nút trên phác thảo

**Ngân hàng câu hỏi**
- **Ẩn**: câu hỏi không xuất hiện khi tạo đề, vẫn giữ trong ngân hàng. **Bật lại**: đưa về trạng thái hiện.
- **Xóa / Xóa đã chọn**: xóa mềm, chuyển vào mục "Đã xóa", bật lại được.
- **Xóa vĩnh viễn**: hai bước (bấm "Xác nhận xóa" rồi gõ chữ XÓA). Câu đã dùng trong đề thi bị bỏ qua, chỉ ẩn được.
- **Sửa câu đã có bài làm**: bắt buộc tích xác nhận; hệ thống tạo phiên bản mới cho các đề sau và giữ nguyên bản cũ, nên bài thi và kết quả cũ không đổi.
- Mỗi giảng viên chỉ thấy và sửa câu hỏi của môn được phân công. Mỗi câu có 4 đáp án, đúng một đáp án đúng.

**Thống kê câu hỏi**
- Chưa chọn môn thì số liệu tính chung cho các môn phụ trách. Số lượng chỉ đếm câu đang hiện (câu ẩn ghi chú riêng).
- **Câu cần rà soát**: có từ 3 lượt làm trở lên và tỉ lệ làm đúng dưới 30% hoặc trên 95%. Ngưỡng nằm ở đầu `ham_thong_ke.php`, nhóm muốn đổi thì sửa ở đó.
- **Cảnh báo thiếu câu**: so ngân hàng với ma trận của kỳ thi gần nhất của từng môn.

**Phòng thi và bảng điểm**
- **Lưu kỳ thi**: lưu bản nháp, đồng thời chọn ngẫu nhiên câu hỏi cho đề theo ma trận. Chỉ lấy câu đang hiện của môn, không chia chương.
- **Thiếu câu ở bất kỳ mức độ nào thì chặn lưu**, không bù từ mức độ khác (đúng ghi chú trên phác thảo).
- **Gửi Trưởng khoa duyệt**: chuyển sang "Chờ duyệt", sau đó giảng viên không sửa hay xóa được. Việc Trưởng khoa duyệt hoặc từ chối nằm ở màn hình khác (chưa thuộc phần giảng viên). Chỉ sửa được bản nháp hoặc kỳ thi bị từ chối.
- Trước khi gửi duyệt, hệ thống kiểm tra các câu trong đề còn đang hiện; nếu có câu bị ẩn hoặc xóa thì yêu cầu lưu lại để chọn câu mới.
- **Bảng điểm**: chỉ xem được kỳ thi đã duyệt của lớp mình phụ trách. Liệt kê mọi sinh viên trong lớp (chưa thi ghi "Chưa thi"). Sinh viên thi nhiều lần thì lấy điểm cao nhất. Điểm tổng hợp tính trên sinh viên đã thi.
- Tên kỳ thi tự đặt theo môn và mã lớp ("Kỳ thi Lập trình Web – LHP-WEB01").

## Quy tắc nhóm đã tuân thủ

SQL dùng PDO prepared statement; in ra HTML qua `e()`; mọi form POST có CSRF; trang gọi `require_role()` ở đầu tệp; mỗi trang một tệp. Tệp hình kiểm tra bằng loại MIME thật, tối đa 2 MB, đổi tên ngẫu nhiên.

Đã chạy thử trên PHP 8.3 với SQLite: đủ luồng của cả 3 chức năng, kể cả quyền theo môn và theo lớp, các trường hợp bị chặn, và thử bằng trình duyệt thật (không lỗi JavaScript). **Chưa chạy với MySQL thật.**
