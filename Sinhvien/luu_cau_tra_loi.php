<?php
require_once __DIR__ . '/chung/ham_chung.php';
header('Content-Type: application/json; charset=utf-8');

function tra_ve($thanh_cong, $thong_bao = '') {
    echo json_encode(['thanh_cong' => $thanh_cong, 'thong_bao' => $thong_bao]);
    exit;
}

if (empty($_SESSION['nguoi_dung']) || $_SESSION['nguoi_dung']['vai_tro'] !== 'sinh_vien') { tra_ve(false, 'Bạn chưa đăng nhập.'); }
$ma_sinh_vien = $_SESSION['nguoi_dung']['ma'];
$ma_ky_thi = (int)($_POST['ma_ky_thi'] ?? 0);
$ma_cau_hoi = (int)($_POST['ma_cau_hoi'] ?? 0);
$lua_chon = $_POST['lua_chon'] ?? '';
$danh_dau_xem_lai = (int)($_POST['danh_dau_xem_lai'] ?? 0) ? 1 : 0;

$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $ma_sinh_vien);
if (!$ky_thi) { tra_ve(false, 'Không tìm thấy kỳ thi.'); }
$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $ma_sinh_vien);
if (!$bai_lam || $bai_lam['gio_nop_bai']) { tra_ve(false, 'Bài thi đã được nộp.'); }

// Cho phép trễ tối đa 10 giây để đáp án cuối cùng kịp lưu
if (time() > strtotime($bai_lam['gio_bat_dau_lam']) + $ky_thi['thoi_gian_phut'] * 60 + 10) { tra_ve(false, 'Đã hết giờ làm bài.'); }

if (!in_array($lua_chon, ['', 'A', 'B', 'C', 'D'], true)) { tra_ve(false, 'Đáp án không hợp lệ.'); }

$cau_lenh = $ket_noi->prepare("SELECT COUNT(*) FROM cau_hoi WHERE ma = ? AND ma_ky_thi = ?");
$cau_lenh->execute([$ma_cau_hoi, $ma_ky_thi]);
if (!$cau_lenh->fetchColumn()) { tra_ve(false, 'Câu hỏi không thuộc kỳ thi này.'); }

$cau_lenh = $ket_noi->prepare(
    "INSERT INTO cau_tra_loi (ma_bai_lam, ma_cau_hoi, lua_chon, danh_dau_xem_lai) VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE lua_chon = VALUES(lua_chon), danh_dau_xem_lai = VALUES(danh_dau_xem_lai)"
);
$cau_lenh->execute([$bai_lam['ma'], $ma_cau_hoi, $lua_chon === '' ? null : $lua_chon, $danh_dau_xem_lai]);
tra_ve(true);
