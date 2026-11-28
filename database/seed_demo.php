<?php
// Tạo dữ liệu mẫu để thử nghiệm.  Chạy:  php database/seed_demo.php
// Cảnh báo: chỉ chạy trên CSDL trống (vừa import schema.sql).
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') exit('Chạy bằng dòng lệnh.');
if ((int)fetch_val('SELECT COUNT(*) FROM users') > 0) exit("CSDL đã có người dùng – dừng để tránh ghi đè.\n");
mt_srand(42);
$ADMIN_PW = 'Admin@123'; $DEMO_PW = 'Demo@123';
$khoa = array_column(fetch_all('SELECT id, ten FROM khoa'), 'id', 'ten'); $cntt = $khoa['Khoa Công nghệ thông tin']; $toan = $khoa['Khoa Toán và Thống kê'];
$hkNow = (int)fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1'); $hkOld = (int)fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 0');

function mk_user($ma, $ten, $role, $pw, $khoaId, $email, $lop = null) {
    q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, email_verified_at) VALUES (?,?,?,?,?,?,?,?,'hoat_dong',NOW())",
      [$ma, password_hash($pw, PASSWORD_DEFAULT), $ten, $email, $lop, $khoaId, '09' . mt_rand(10000000, 99999999), $role]);
    return (int)db()->lastInsertId();
}
$admin = mk_user('AD0001', 'Admin hệ thống', 'admin', $ADMIN_PW, $cntt, 'admin@qnu.edu.vn');
$gv1 = mk_user('GV0012', 'Trần Văn An', 'giang_vien', $DEMO_PW, $cntt, 'an.tv@qnu.edu.vn');
$gv2 = mk_user('GV0013', 'Lê Hoàng Nam', 'giang_vien', $DEMO_PW, $cntt, 'nam.lh@qnu.edu.vn');
$gv3 = mk_user('GV0020', 'Vũ Quang Huy', 'giang_vien', $DEMO_PW, $toan, 'huy.vq@qnu.edu.vn');
$cb = mk_user('CB0005', 'Lê Thu Hà', 'can_bo', $DEMO_PW, $cntt, 'ha.lt@qnu.edu.vn');
mk_user('TK0001', 'Nguyễn Minh Tâm', 'truong_khoa', $DEMO_PW, $cntt, 'tam.nm@qnu.edu.vn');
$ho = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Võ', 'Hoàng']; $dem = ['Văn', 'Thị', 'Quốc', 'Gia', 'Minh', 'Ngọc']; $ten = ['Bảo', 'Cương', 'Lực', 'Phát', 'Vinh', 'Hà', 'Linh', 'Khánh', 'Nam', 'Trang', 'Tuấn', 'Yến'];
$sv = [];
for ($i = 0; $i < 12; $i++) $sv[] = mk_user('47510500' . str_pad((string)(10 + $i), 2, '0', STR_PAD_LEFT), $ho[$i % 6] . ' ' . $dem[($i + 1) % 6] . ' ' . $ten[$i], 'sinh_vien', $DEMO_PW, $cntt, "sv" . (10 + $i) . "@student.qnu.edu.vn", 'CNTT47B');
// 1 tài khoản chờ xác minh để thấy cảnh báo
q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, vai_tro, trang_thai) VALUES ('4751059999', ?, 'sinh_vien', 'cho_xac_minh')", [password_hash($DEMO_PW, PASSWORD_DEFAULT)]);

$hp = [];
foreach ([['CSDL01', 'Cơ sở dữ liệu', $cntt], ['JAVA01', 'Lập trình Java', $cntt], ['MMT01', 'Mạng máy tính', $cntt], ['TRR01', 'Toán rời rạc', $toan]] as [$ma, $t, $k]) { q('INSERT INTO hoc_phan (ma, ten, khoa_id) VALUES (?,?,?)', [$ma, $t, $k]); $hp[$ma] = (int)db()->lastInsertId(); }
foreach ([[$gv1, 'CSDL01'], [$gv1, 'MMT01'], [$gv2, 'JAVA01'], [$gv3, 'TRR01']] as [$u, $h]) q('INSERT INTO phan_cong VALUES (?,?)', [$u, $hp[$h]]);
foreach ([$gv1, $gv2, $gv3] as $u) q('INSERT INTO nguoi_dung_quyen SELECT ?, id FROM quyen', [$u]);
foreach ([['CSDL01-01', 'CSDL-01', 'CSDL01', $gv1], ['JAVA01-01', 'JAVA-01', 'JAVA01', $gv2]] as [$m, $t, $h, $g]) q('INSERT INTO lop_hoc_phan (ma, ten, hoc_phan_id, giang_vien_id) VALUES (?,?,?,?)', [$m, $t, $hp[$h], $g]);

// Kỳ thi
$d = fn(int $n) => date('Y-m-d', strtotime("$n day"));
function mk_ky($ma, $ten, $h, $gv, $hk, $nhom, $loai, $tt, $tl, $sc) { global $hp; q('INSERT INTO ky_thi (ma, ten, hoc_phan_id, giang_vien_id, hoc_ky_id, nhom, loai, trang_thai, thoi_luong, so_cau) VALUES (?,?,?,?,?,?,?,?,?,?)', [$ma, $ten, $hp[$h], $gv, $hk, $nhom, $loai, $tt, $tl, $sc]); return (int)db()->lastInsertId(); }
function mk_ca($ky, $phong, $ngay, $mo, $dong) { q('INSERT INTO ca_thi (ky_thi_id, phong, ngay, gio_mo, gio_dong) VALUES (?,?,?,?,?)', [$ky, $phong, $ngay, $mo, $dong]); return (int)db()->lastInsertId(); }
$k0 = mk_ky('KT00', 'Cơ sở dữ liệu – Giữa kỳ (HK trước)', 'CSDL01', $gv1, $hkOld, 'giua_ky', 'quan_trong', 'da_duyet', 45, 40);
$k1 = mk_ky('KT01', 'Cơ sở dữ liệu – Giữa kỳ', 'CSDL01', $gv1, $hkNow, 'giua_ky', 'quan_trong', 'da_duyet', 45, 40);
$k2 = mk_ky('KT02', 'Cơ sở dữ liệu – Cuối kỳ', 'CSDL01', $gv1, $hkNow, 'cuoi_ky', 'quan_trong', 'cho_duyet', 60, 50);
$k3 = mk_ky('KT03', 'Lập trình Java – Kiểm tra', 'JAVA01', $gv2, $hkNow, 'dinh_ky', 'thong_thuong', 'da_duyet', 30, 25);
$k4 = mk_ky('KT04', 'Mạng máy tính – Module 2', 'MMT01', $gv1, $hkNow, 'dinh_ky', 'thong_thuong', 'da_duyet', 30, 20);
$k5 = mk_ky('KT05', 'Toán rời rạc – Giữa kỳ', 'TRR01', $gv3, $hkNow, 'giua_ky', 'quan_trong', 'da_khoa', 45, 40);
$k6 = mk_ky('KT06', 'Lập trình Java – Cuối kỳ', 'JAVA01', $gv2, $hkNow, 'cuoi_ky', 'thong_thuong', 'da_duyet', 60, 50);
$ca0 = mk_ca($k0, 'P01', $d(-60), '07:30', '09:00');
$ca1 = mk_ca($k1, 'P01', $d(3), '07:30', '09:00'); mk_ca($k1, 'P02', $d(3), '09:30', '11:00');
$now = time(); $mo = date('H:i', max(strtotime('today 00:05'), $now - 3600)); $dong = date('H:i', min(strtotime('today 23:55'), $now + 7200));
$ca3 = mk_ca($k3, 'P03', $d(0), $mo, $dong); $ca3b = mk_ca($k3, 'P03', $d(-7), '13:30', '15:00');
mk_ca($k4, 'P01', $d(5), '13:30', '15:00'); mk_ca($k5, 'P02', $d(8), '07:30', '09:00'); mk_ca($k6, 'P01', $d(12), '07:30', '09:00');

// Lượt thi
for ($i = 0; $i < 12; $i++) { $t = date('Y-m-d H:i:s', strtotime(($d(-60 + mt_rand(0, 2))) . ' 08:00')); $dg = mt_rand(8, 40); q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, nop_luc, so_cau_dung, diem) VALUES (?,?,?,?,?,?,?)', [$k0, $ca0, $sv[$i], $t, $t, $dg, round($dg / 4, 2)]); }
foreach ($sv as $i => $s) { if ($i >= 10) continue; $ts = date('Y-m-d H:i:s', strtotime($d(-7) . ' 13:45') + $i * 60); $dg = mt_rand(8, 25); q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, nop_luc, so_cau_dung, diem) VALUES (?,?,?,?,?,?,?)', [$k3, $ca3b, $s, $ts, date('Y-m-d H:i:s', strtotime($ts) + 1500), $dg, round($dg * 10 / 25, 2)]); }
foreach ([0, 1, 2] as $i) q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau) VALUES (?,?,?,NOW())', [$k3, $ca3, $sv[$i]]);
q('INSERT INTO su_co (ca_thi_id, sinh_vien_id, loai, ly_do, nguoi_xu_ly_id, thoi_diem) VALUES (?,?,?,?,?,NOW()), (?,?,?,?,?,DATE_SUB(NOW(), INTERVAL 3 DAY))',
  [$ca3, $sv[1], 'Cho tiếp tục bài đã lưu', 'Mất kết nối mạng', $cb, $ca3b, $sv[4], 'Cộng thêm giờ (5 phút)', 'Lỗi thiết bị', $cb]);

// Câu hỏi: [học phần, số NB, số TH, số VD]
$n = 0;
foreach ([['CSDL01', $gv1, 8, 6, 5], ['JAVA01', $gv2, 8, 6, 6], ['MMT01', $gv1, 7, 5, 5], ['TRR01', $gv3, 6, 5, 2]] as [$h, $g, $nb, $th, $vd]) {
    foreach (['nhan_biet' => $nb, 'thong_hieu' => $th, 'van_dung' => $vd] as $md => $cnt) for ($i = 1; $i <= $cnt; $i++) {
        $n++; $tl = $md === 'nhan_biet' && $n % 9 === 0 ? mt_rand(10, 28) : mt_rand(40, 90); $tong = mt_rand(12, 60);
        q('INSERT INTO cau_hoi (ma, hoc_phan_id, giang_vien_id, muc_do, noi_dung, giai_thich, trang_thai, so_lan_dung_trong_de, so_luot_tra_loi, so_luot_dung, sua_lan_cuoi) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
          [sprintf('CH%03d', $n), $hp[$h], $g, $md, "Câu hỏi mẫu số $n của học phần " . $h . " (" . MUC_DO[$md] . "): đáp án nào sau đây đúng?", 'Giải thích mẫu cho câu ' . $n . '.', $n % 17 === 0 ? 'da_an' : 'dang_dung', mt_rand(0, 4), $tong, (int)round($tong * $tl / 100), $n % 5 === 0 ? date('Y-m-d H:i:s', strtotime('-' . mt_rand(1, 20) . ' day')) : null]);
        $cid = (int)db()->lastInsertId(); $dung = mt_rand(1, 4);
        for ($a = 1; $a <= 4; $a++) q('INSERT INTO dap_an (cau_hoi_id, thu_tu, noi_dung, dung) VALUES (?,?,?,?)', [$cid, $a, "Phương án $a của câu $n", $a === $dung ? 1 : 0]);
    }
}
foreach ([['Hướng dẫn quy chế phòng thi trực tuyến học kỳ 1', "Thí sinh đọc kỹ quy chế thi trực tuyến trước khi vào phòng thi.\nKhông chuyển tab hoặc mở ứng dụng khác trong lúc làm bài."], ['Quy định nộp lệ phí thi lại', 'Sinh viên thi lại nộp lệ phí tại Phòng Kế hoạch – Tài chính trước ngày thi ít nhất 3 ngày.'],
          ['Thông báo hoãn ca thi CA02 ngày 28/10', 'Ca thi CA02 được dời sang buổi chiều cùng ngày. Thời gian cụ thể xem tại trang Lịch thi.'], ['Cập nhật lịch thi cuối kỳ', 'Lịch thi cuối kỳ học kỳ 1 đã được cập nhật trên hệ thống.'], ['Bảo trì hệ thống cuối tuần', 'Hệ thống tạm ngưng từ 22h thứ Bảy đến 6h Chủ nhật để bảo trì.']] as $i => [$t, $c])
    q('INSERT INTO thong_bao (tieu_de, noi_dung, created_at) VALUES (?,?,DATE_SUB(NOW(), INTERVAL ? DAY))', [$t, $c, $i]);
q("INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua) VALUES (?, 'Sinh viên, Giảng viên & cán bộ', 158, 'thanh_cong')", [$admin]);
log_action('Khởi tạo dữ liệu mẫu', 'seed_demo.php', $admin);
echo "Đã tạo dữ liệu mẫu.\n  Admin: AD0001 / $ADMIN_PW\n  Giảng viên: GV0012 / $DEMO_PW   Cán bộ: CB0005 / $DEMO_PW   Sinh viên: 4751050010 / $DEMO_PW\n";
