<?php
// Tạo dữ liệu mẫu để chạy thử.   Cách chạy (sau khi import schema.sql):   php database/seed_demo.php
// Chỉ chạy trên CSDL trống. Mật khẩu mặc định của mọi tài khoản (trừ Admin) = Tên + mã định danh, phải đổi ở lần đăng nhập đầu.
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') exit('Chạy bằng dòng lệnh.');
if ((int)fetch_val("SELECT COUNT(*) FROM users WHERE ma_dinh_danh <> 'AD0001'") > 0) exit("CSDL đã có dữ liệu mẫu/người dùng – dừng để tránh ghi đè. (Muốn tạo lại: DROP DATABASE thitracnghiem rồi import lại schema.sql.)\n");
mt_srand(42);                                      // dữ liệu ngẫu nhiên nhưng lần nào chạy cũng giống nhau

// ---------- Tài khoản ----------
$khoaCNTT = (int)fetch_val("SELECT id FROM khoa WHERE ten = 'Khoa Công nghệ thông tin'");
$khoaToan = (int)fetch_val("SELECT id FROM khoa WHERE ten = 'Khoa Toán và Thống kê'");
$hocKyNay = (int)fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1');
$hocKyCu  = (int)fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 0');

/** Tạo 1 tài khoản với mật khẩu mặc định (Tên + mã), buộc đổi mật khẩu lần đầu. Trả về id. */
function tao_user(string $ma, string $hoTen, string $vaiTro, ?int $khoa, string $email, ?string $lop = null, ?string $matKhau = null): int
{
    $mk = $matKhau ?? mat_khau_mac_dinh($hoTen, $ma);
    q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, phai_doi_mat_khau) VALUES (?,?,?,?,?,?,?,?,'hoat_dong',?)",
      [$ma, password_hash($mk, PASSWORD_DEFAULT), $hoTen, $email, $lop, $khoa, '09' . mt_rand(10000000, 99999999), $vaiTro, $matKhau === null ? 1 : 0]);
    return (int)db()->lastInsertId();
}

$admin = (int)fetch_val("SELECT id FROM users WHERE ma_dinh_danh = 'AD0001'");     // Admin do schema.sql tạo sẵn (Admin@123)
if (!$admin) $admin = tao_user('AD0001', 'Admin hệ thống', 'admin', $khoaCNTT, 'admin@qnu.edu.vn', null, 'Admin@123');
$gv1 = tao_user('GV0012', 'Trần Văn An',     'giang_vien',  $khoaCNTT, 'an.tv@qnu.edu.vn');
$gv2 = tao_user('GV0013', 'Lê Hoàng Nam',    'giang_vien',  $khoaCNTT, 'nam.lh@qnu.edu.vn');
$gv3 = tao_user('GV0020', 'Vũ Quang Huy',    'giang_vien',  $khoaToan, 'huy.vq@qnu.edu.vn');
$canBo = tao_user('CB0005', 'Lê Thu Hà',     'can_bo',      $khoaCNTT, 'ha.lt@qnu.edu.vn');
tao_user('TK0001', 'Nguyễn Minh Tâm', 'truong_khoa', $khoaCNTT, 'tam.nm@qnu.edu.vn');
tao_user('TK0002', 'Phạm Thị Lan',    'truong_khoa', $khoaToan, 'lan.pt@qnu.edu.vn');

$ho = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Võ', 'Hoàng'];
$dem = ['Văn', 'Thị', 'Quốc', 'Gia', 'Minh', 'Ngọc'];
$ten = ['Bảo', 'Cương', 'Lực', 'Phát', 'Vinh', 'Hà', 'Linh', 'Khánh', 'Nam', 'Trang', 'Tuấn', 'Yến'];
$sinhVien = [];
for ($i = 0; $i < 12; $i++) {
    $ma = '47510500' . (10 + $i);
    $sinhVien[] = tao_user($ma, $ho[$i % 6] . ' ' . $dem[($i + 1) % 6] . ' ' . $ten[$i], 'sinh_vien', $khoaCNTT, "sv$ma@student.qnu.edu.vn", 'CNTT47B');
}
tao_user('4751060001', 'Đỗ Thị Mai', 'sinh_vien', $khoaToan, 'sv4751060001@student.qnu.edu.vn', 'TOAN47A');

// ---------- Học phần, lớp học phần, phân công ----------
$hp = [];
foreach ([['CSDL01', 'Cơ sở dữ liệu', $khoaCNTT], ['JAVA01', 'Lập trình Java', $khoaCNTT], ['MMT01', 'Mạng máy tính', $khoaCNTT], ['TRR01', 'Toán rời rạc', $khoaToan]] as [$ma, $tenHP, $khoa]) {
    q('INSERT INTO hoc_phan (ma, ten, khoa_id) VALUES (?,?,?)', [$ma, $tenHP, $khoa]);
    $hp[$ma] = (int)db()->lastInsertId();
}
foreach ([[$gv1, 'CSDL01'], [$gv1, 'MMT01'], [$gv2, 'JAVA01'], [$gv3, 'TRR01']] as [$u, $h]) q('INSERT INTO phan_cong VALUES (?,?)', [$u, $hp[$h]]);
foreach ([$gv1, $gv2, $gv3] as $u) q('INSERT INTO nguoi_dung_quyen SELECT ?, id FROM quyen', [$u]);
q('INSERT INTO lop_hoc_phan (ma, ten, hoc_phan_id, giang_vien_id) VALUES (?,?,?,?), (?,?,?,?), (?,?,?,?), (?,?,?,?)', [
    'CSDL01-01', 'CSDL-01', $hp['CSDL01'], $gv1,
    'JAVA01-01', 'JAVA-01', $hp['JAVA01'], $gv2,
    'MMT01-01',  'MMT-01',  $hp['MMT01'],  $gv1,
    'TRR01-01',  'TRR-01',  $hp['TRR01'],  $gv3,
]);
$lhpIds = [];
foreach (fetch_all('SELECT id, ma FROM lop_hoc_phan') as $r) $lhpIds[$r['ma']] = (int)$r['id'];
foreach ($sinhVien as $svId) {
    foreach (['CSDL01-01', 'JAVA01-01', 'MMT01-01'] as $maLop) {
        q('INSERT IGNORE INTO lop_sinh_vien (lop_hoc_phan_id, sinh_vien_id) VALUES (?,?)', [$lhpIds[$maLop], $svId]);
    }
}

// ---------- Kỳ thi và ca thi ----------
function tao_ky_thi($ma, $ten, $mon, $gv, $hocKy, $nhom, $loai, $trangThai, $phut, $soCau, $lopId = null, $maPhong = null): int
{
    global $hp;
    q('INSERT INTO ky_thi (ma, ten, hoc_phan_id, lop_hoc_phan_id, giang_vien_id, hoc_ky_id, nhom, loai, trang_thai, thoi_luong, so_cau, ma_vao_phong) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
      [$ma, $ten, $hp[$mon], $lopId, $gv, $hocKy, $nhom, $loai, $trangThai, $phut, $soCau, $maPhong]);
    return (int)db()->lastInsertId();
}
function tao_ca_thi(int $kyThi, string $phong, string $ngay, string $gioMo, string $gioDong): int
{
    q('INSERT INTO ca_thi (ky_thi_id, phong, ngay, gio_mo, gio_dong) VALUES (?,?,?,?,?)', [$kyThi, $phong, $ngay, $gioMo, $gioDong]);
    return (int)db()->lastInsertId();
}
$ngay = fn(int $soNgay) => date('Y-m-d', strtotime("$soNgay day"));          // ngày cách hôm nay $soNgay ngày

$kt0 = tao_ky_thi('KT00', 'Cơ sở dữ liệu – Giữa kỳ (HK trước)', 'CSDL01', $gv1, $hocKyCu,  'giua_ky', 'quan_trong',   'da_duyet',  45, 40, $lhpIds['CSDL01-01'], 'CSDL00');
$kt1 = tao_ky_thi('KT01', 'Cơ sở dữ liệu – Giữa kỳ',            'CSDL01', $gv1, $hocKyNay, 'giua_ky', 'quan_trong',   'da_duyet',  45, 40, $lhpIds['CSDL01-01'], 'CSDL01');
$kt2 = tao_ky_thi('KT02', 'Cơ sở dữ liệu – Cuối kỳ',            'CSDL01', $gv1, $hocKyNay, 'cuoi_ky', 'quan_trong',   'cho_duyet', 60, 50, $lhpIds['CSDL01-01'], 'CSDL02');   // đang chờ Trưởng khoa duyệt
$kt3 = tao_ky_thi('KT03', 'Lập trình Java – Kiểm tra',          'JAVA01', $gv2, $hocKyNay, 'dinh_ky', 'thong_thuong', 'da_duyet',  30, 25, $lhpIds['JAVA01-01'], 'JAVA03');
$kt4 = tao_ky_thi('KT04', 'Mạng máy tính – Module 2',           'MMT01',  $gv1, $hocKyNay, 'dinh_ky', 'thong_thuong', 'da_duyet',  30, 20, $lhpIds['MMT01-01'],  'MMT004');
$kt5 = tao_ky_thi('KT05', 'Toán rời rạc – Giữa kỳ',             'TRR01',  $gv3, $hocKyNay, 'giua_ky', 'quan_trong',   'da_khoa',   45, 40, $lhpIds['TRR01-01'],  'TRR005');
$kt6 = tao_ky_thi('KT06', 'Lập trình Java – Cuối kỳ',           'JAVA01', $gv2, $hocKyNay, 'cuoi_ky', 'thong_thuong', 'da_duyet',  60, 50, $lhpIds['JAVA01-01'], 'JAVA06');
$kt7 = tao_ky_thi('KT07', 'Toán rời rạc – Cuối kỳ',             'TRR01',  $gv3, $hocKyNay, 'cuoi_ky', 'quan_trong',   'cho_duyet', 60, 50, $lhpIds['TRR01-01'],  'TRR007');   // chờ duyệt (khoa Toán)

$ca0  = tao_ca_thi($kt0, 'P01', $ngay(-60), '07:30', '09:00');
tao_ca_thi($kt1, 'P01', $ngay(3), '07:30', '09:00');
tao_ca_thi($kt1, 'P02', $ngay(3), '09:30', '11:00');
// Ca đang diễn ra: mở từ 1 giờ trước, đóng sau 2 giờ nữa (giới hạn trong ngày hôm nay)
$gioMo = date('H:i', max(strtotime('today 00:05'), time() - 3600));
$gioDong = date('H:i', min(strtotime('today 23:55'), time() + 7200));
$ca3  = tao_ca_thi($kt3, 'P03', $ngay(0), $gioMo, $gioDong);
$ca3b = tao_ca_thi($kt3, 'P03', $ngay(-7), '13:30', '15:00');
tao_ca_thi($kt4, 'P01', $ngay(5), '13:30', '15:00');
tao_ca_thi($kt5, 'P02', $ngay(8), '07:30', '09:00');
tao_ca_thi($kt6, 'P01', $ngay(12), '07:30', '09:00');

// ---------- Lượt thi (để có số liệu thống kê) ----------
for ($i = 0; $i < 12; $i++) {                                   // kỳ thi học kỳ trước: 12 bài đã nộp
    $luc = date('Y-m-d H:i:s', strtotime($ngay(-60 + mt_rand(0, 2)) . ' 08:00'));
    $soCauDung = mt_rand(8, 40);
    q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, nop_luc, so_cau_dung, diem) VALUES (?,?,?,?,?,?,?)', [$kt0, $ca0, $sinhVien[$i], $luc, $luc, $soCauDung, round($soCauDung / 4, 2)]);
}
foreach (array_slice($sinhVien, 0, 10) as $i => $sv) {          // kỳ thi Java tuần trước: 10 bài đã nộp
    $batDau = strtotime($ngay(-7) . ' 13:45') + $i * 60;
    $soCauDung = mt_rand(8, 25);
    q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, nop_luc, so_cau_dung, diem) VALUES (?,?,?,?,?,?,?)',
      [$kt3, $ca3b, $sv, date('Y-m-d H:i:s', $batDau), date('Y-m-d H:i:s', $batDau + 1500), $soCauDung, round($soCauDung * 10 / 25, 2)]);
}
foreach ([0, 1, 2] as $i) q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, ket_noi_cuoi, so_cau_da_luu) VALUES (?,?,?,NOW(),NOW(),8)', [$kt3, $ca3, $sinhVien[$i]]);   // 3 SV đang làm bài
q("INSERT IGNORE INTO du_thi (ky_thi_id, sinh_vien_id, lop_hoc_phan_id, ca_thi_id, du_dieu_kien, trang_thai, nguoi_duyet_id, duyet_luc)
   SELECT k.id, u.id, k.lop_hoc_phan_id, (SELECT MIN(c.id) FROM ca_thi c WHERE c.ky_thi_id = k.id), 1, 'da_duyet', ?, NOW()
   FROM ky_thi k JOIN users u ON u.vai_tro = 'sinh_vien' AND u.khoa_id = ? WHERE k.trang_thai = 'da_duyet'", [$canBo, $khoaCNTT]);
q('INSERT INTO su_co (ca_thi_id, sinh_vien_id, loai, ly_do, nguoi_xu_ly_id, thoi_diem) VALUES (?,?,?,?,?,NOW()), (?,?,?,?,?,DATE_SUB(NOW(), INTERVAL 3 DAY))',
  [$ca3, $sinhVien[1], 'Cho tiếp tục bài đã lưu', 'Mất kết nối mạng', $canBo, $ca3b, $sinhVien[4], 'Cộng thêm giờ (5 phút)', 'Lỗi thiết bị', $canBo]);

// ---------- Ngân hàng câu hỏi: [học phần, giảng viên, số câu Nhận biết, Thông hiểu, Vận dụng] ----------
$n = 0;
foreach ([['CSDL01', $gv1, 8, 6, 5], ['JAVA01', $gv2, 8, 6, 6], ['MMT01', $gv1, 7, 5, 5], ['TRR01', $gv3, 6, 5, 2]] as [$h, $gv, $soNB, $soTH, $soVD]) {
    foreach (['nhan_biet' => $soNB, 'thong_hieu' => $soTH, 'van_dung' => $soVD] as $mucDo => $soCau) {
        for ($i = 1; $i <= $soCau; $i++) {
            $n++;
            $tyLeDung = ($mucDo === 'nhan_biet' && $n % 9 === 0) ? mt_rand(10, 28) : mt_rand(40, 90);   // vài câu Nhận biết có tỷ lệ đúng thấp -> "cần rà soát"
            $soLuotTraLoi = mt_rand(12, 60);
            q('INSERT INTO cau_hoi (ma, hoc_phan_id, giang_vien_id, muc_do, noi_dung, giai_thich, trang_thai, so_lan_dung_trong_de, so_luot_tra_loi, so_luot_dung, sua_lan_cuoi) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
              [sprintf('CH%03d', $n), $hp[$h], $gv, $mucDo, "Câu hỏi mẫu số $n của học phần $h (" . MUC_DO[$mucDo] . '): đáp án nào sau đây đúng?', "Giải thích mẫu cho câu $n.",
               $n % 17 === 0 ? 'da_an' : 'dang_dung', mt_rand(0, 4), $soLuotTraLoi, (int)round($soLuotTraLoi * $tyLeDung / 100),
               $n % 5 === 0 ? date('Y-m-d H:i:s', strtotime('-' . mt_rand(1, 20) . ' day')) : null]);
            $idCau = (int)db()->lastInsertId();
            $dapAnDung = mt_rand(1, 4);
            for ($a = 1; $a <= 4; $a++) q('INSERT INTO dap_an (cau_hoi_id, thu_tu, noi_dung, dung) VALUES (?,?,?,?)', [$idCau, $a, "Phương án $a của câu $n", $a === $dapAnDung ? 1 : 0]);
        }
    }
}

// ---------- Đề thi - câu hỏi ----------
q("INSERT IGNORE INTO de_thi_cau_hoi (ky_thi_id, cau_hoi_id)
   SELECT k.id, c.id FROM ky_thi k JOIN cau_hoi c ON c.hoc_phan_id = k.hoc_phan_id WHERE c.trang_thai = 'dang_dung'");

// ---------- Thông báo + lịch sử ----------
foreach ([['Hướng dẫn quy chế phòng thi trực tuyến học kỳ 1', "Thí sinh đọc kỹ quy chế thi trực tuyến trước khi vào phòng thi.\nKhông chuyển tab hoặc mở ứng dụng khác trong lúc làm bài."],
          ['Quy định nộp lệ phí thi lại', 'Sinh viên thi lại nộp lệ phí tại Phòng Kế hoạch – Tài chính trước ngày thi ít nhất 3 ngày.'],
          ['Thông báo hoãn ca thi CA02 ngày 28/10', 'Ca thi CA02 được dời sang buổi chiều cùng ngày. Thời gian cụ thể xem tại trang Lịch thi.'],
          ['Cập nhật lịch thi cuối kỳ', 'Lịch thi cuối kỳ học kỳ 1 đã được cập nhật trên hệ thống.'],
          ['Bảo trì hệ thống cuối tuần', 'Hệ thống tạm ngưng từ 22h thứ Bảy đến 6h Chủ nhật để bảo trì.']] as $i => [$tieuDe, $noiDung]) {
    q('INSERT INTO thong_bao (tieu_de, noi_dung, created_at) VALUES (?,?,DATE_SUB(NOW(), INTERVAL ? DAY))', [$tieuDe, $noiDung, $i]);
}
q("INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua) VALUES (?, 'Sinh viên, Giảng viên & cán bộ', 158, 'thanh_cong')", [$admin]);
log_action('Khởi tạo dữ liệu mẫu', 'seed_demo.php', $admin);

echo "Đã tạo dữ liệu mẫu.\n";
echo "  Admin:        AD0001 / Admin@123\n";
echo "  Trưởng khoa:  TK0001 / TamTK0001  (khoa CNTT)      TK0002 / LanTK0002 (khoa Toán)\n";
echo "  Giảng viên:   GV0012 / AnGV0012\n";
echo "  Sinh viên:    4751050011 (Trần Quốc Cương) / Cuong4751050011   — mật khẩu mặc định = Tên + MSSV\n";
echo "  (mọi tài khoản trừ Admin phải đổi mật khẩu ở lần đăng nhập đầu)\n";
