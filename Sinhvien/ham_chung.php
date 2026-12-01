<?php
require_once __DIR__ . '/../cau_hinh/ket_noi.php';

// ---------- Hiển thị ----------
function lam_sach($chuoi) {
    return htmlspecialchars((string)$chuoi, ENT_QUOTES, 'UTF-8');
}
function dinh_dang_thoi_gian($chuoi) { return date('H:i d/m/Y', strtotime($chuoi)); }
function dinh_dang_ngay($chuoi)      { return date('d/m/Y', strtotime($chuoi)); }
function dinh_dang_gio($chuoi)       { return date('H:i', strtotime($chuoi)); }

function khoang_gio_thi($ky_thi) {
    $gio_bat_dau = strtotime($ky_thi['gio_bat_dau']);
    return date('H:i', $gio_bat_dau) . '-' . date('H:i', $gio_bat_dau + $ky_thi['thoi_gian_phut'] * 60);
}

function ten_loai_ky_thi($loai) {
    $danh_sach = ['kiem_tra_dinh_ky' => 'Kiểm tra định kỳ', 'kiem_tra_giua_ky' => 'Kiểm tra giữa kỳ', 'thi_cuoi_ky' => 'Thi cuối kỳ'];
    return $danh_sach[$loai] ?? $loai;
}
function ten_don_vi_to_chuc($don_vi) {
    return $don_vi === 'nha_truong' ? 'Nhà trường tổ chức' : 'Giáo viên tổ chức';
}
function ten_vai_tro($vai_tro) {
    $danh_sach = ['sinh_vien' => 'Sinh viên', 'giao_vien' => 'Giáo viên', 'nha_truong' => 'Nhà trường'];
    return $danh_sach[$vai_tro] ?? '';
}

// ---------- Chuyển trang và đăng nhập ----------
function chuyen_trang($duong_dan) {
    header('Location: ' . DUONG_DAN_GOC . $duong_dan);
    exit;
}
function trang_chu_theo_vai_tro($vai_tro) {
    if ($vai_tro === 'giao_vien')  { return 'giao_vien/trang_chu.php'; }
    if ($vai_tro === 'nha_truong') { return 'nha_truong/trang_chu.php'; }
    return 'trang_chu.php';
}
function yeu_cau_dang_nhap($vai_tro) {
    if (empty($_SESSION['nguoi_dung']) || $_SESSION['nguoi_dung']['vai_tro'] !== $vai_tro) {
        chuyen_trang('dang_nhap.php');
    }
    return $_SESSION['nguoi_dung'];
}
// Giáo viên hoặc Nhà trường
function yeu_cau_quan_ly() {
    $nguoi_dung = $_SESSION['nguoi_dung'] ?? null;
    if (!$nguoi_dung || !in_array($nguoi_dung['vai_tro'], ['giao_vien', 'nha_truong'], true)) {
        chuyen_trang('dang_nhap.php');
    }
    return $nguoi_dung;
}
function thu_muc_quan_ly($nguoi_dung) {
    return $nguoi_dung['vai_tro'] === 'nha_truong' ? 'nha_truong/' : 'giao_vien/';
}

// ---------- Mã vào phòng thi ----------
// Mã gồm 6 ký tự chữ hoa và số, bỏ các ký tự dễ nhầm (O, 0, I, 1).
function tao_ma_vao_phong() {
    $ky_tu = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $ma = '';
    for ($vi_tri = 0; $vi_tri < 6; $vi_tri++) { $ma .= $ky_tu[random_int(0, strlen($ky_tu) - 1)]; }
    return $ma;
}

// ---------- Học kỳ ----------
function lay_hoc_ky_hien_tai($ket_noi) {
    return $ket_noi->query("SELECT * FROM hoc_ky WHERE dang_hoat_dong = 1 LIMIT 1")->fetch();
}

// ---------- Sinh viên ----------
function lay_tat_ca_ky_thi_cua_sinh_vien($ket_noi, $ma_sinh_vien) {
    $cau_lenh = $ket_noi->prepare(
        "SELECT ky_thi.*, lop_hoc_phan.ten_lop_hoc_phan, giao_vien.ho_ten AS ten_giao_vien,
                bai_lam.gio_bat_dau_lam, bai_lam.gio_nop_bai, bai_lam.diem,
                (SELECT COUNT(*) FROM cau_hoi WHERE cau_hoi.ma_ky_thi = ky_thi.ma) AS so_cau_hoi
         FROM ky_thi
         JOIN lop_hoc_phan ON lop_hoc_phan.ma = ky_thi.ma_lop_hoc_phan
         JOIN sinh_vien_lop_hoc_phan ON sinh_vien_lop_hoc_phan.ma_lop_hoc_phan = ky_thi.ma_lop_hoc_phan
              AND sinh_vien_lop_hoc_phan.ma_sinh_vien = ?
         JOIN nguoi_dung AS giao_vien ON giao_vien.ma = lop_hoc_phan.ma_giao_vien
         LEFT JOIN bai_lam ON bai_lam.ma_ky_thi = ky_thi.ma AND bai_lam.ma_sinh_vien = ?
         ORDER BY ky_thi.gio_bat_dau"
    );
    $cau_lenh->execute([$ma_sinh_vien, $ma_sinh_vien]);
    return $cau_lenh->fetchAll();
}

// Trả về: 'hoan_thanh', 'den_gio', 'sap_toi' hoặc 'da_ket_thuc'
function phan_loai_ky_thi_cua_sinh_vien($ky_thi) {
    if (!empty($ky_thi['gio_nop_bai'])) { return 'hoan_thanh'; }
    if (!empty($ky_thi['gio_bat_dau_lam'])) { return 'den_gio'; }   // đang làm dở
    if ($ky_thi['trang_thai'] === 'da_dong') { return 'da_ket_thuc'; }
    $gio_bat_dau = strtotime($ky_thi['gio_bat_dau']);
    if (time() < $gio_bat_dau) { return 'sap_toi'; }
    if (time() <= $gio_bat_dau + $ky_thi['thoi_gian_phut'] * 60) { return 'den_gio'; }
    return 'da_ket_thuc';
}

function lay_thong_bao_cua_sinh_vien($ket_noi, $ma_sinh_vien, $gioi_han = 0) {
    $cau_lenh_gioi_han = $gioi_han > 0 ? ' LIMIT ' . (int)$gioi_han : '';
    $cau_lenh = $ket_noi->prepare(
        "SELECT thong_bao.*, nguoi_dung.ho_ten AS ten_nguoi_gui,
                (SELECT COUNT(*) FROM thong_bao_da_doc
                 WHERE thong_bao_da_doc.ma_thong_bao = thong_bao.ma AND thong_bao_da_doc.ma_sinh_vien = ?) AS da_doc
         FROM thong_bao
         JOIN nguoi_dung ON nguoi_dung.ma = thong_bao.ma_nguoi_gui
         WHERE thong_bao.ma_lop_hoc_phan IS NULL
            OR thong_bao.ma_lop_hoc_phan IN (SELECT ma_lop_hoc_phan FROM sinh_vien_lop_hoc_phan WHERE ma_sinh_vien = ?)
         ORDER BY thong_bao.ngay_gui DESC" . $cau_lenh_gioi_han
    );
    $cau_lenh->execute([$ma_sinh_vien, $ma_sinh_vien]);
    return $cau_lenh->fetchAll();
}

function lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $ma_sinh_vien) {
    $cau_lenh = $ket_noi->prepare(
        "SELECT ky_thi.*, lop_hoc_phan.ten_lop_hoc_phan
         FROM ky_thi
         JOIN lop_hoc_phan ON lop_hoc_phan.ma = ky_thi.ma_lop_hoc_phan
         JOIN sinh_vien_lop_hoc_phan ON sinh_vien_lop_hoc_phan.ma_lop_hoc_phan = ky_thi.ma_lop_hoc_phan
         WHERE ky_thi.ma = ? AND sinh_vien_lop_hoc_phan.ma_sinh_vien = ?"
    );
    $cau_lenh->execute([$ma_ky_thi, $ma_sinh_vien]);
    return $cau_lenh->fetch();
}
function lay_bai_lam($ket_noi, $ma_ky_thi, $ma_sinh_vien) {
    $cau_lenh = $ket_noi->prepare("SELECT * FROM bai_lam WHERE ma_ky_thi = ? AND ma_sinh_vien = ?");
    $cau_lenh->execute([$ma_ky_thi, $ma_sinh_vien]);
    return $cau_lenh->fetch();
}
// Được vào thi khi kỳ thi chưa bị đóng. Người tổ chức không cần bấm cho phép,
// sinh viên chỉ cần nhập đúng mã vào phòng thi.
function duoc_phep_vao_thi($ky_thi) {
    return $ky_thi['trang_thai'] !== 'da_dong';
}
// Số giây còn phải chờ sau khi nhập đúng mã (đếm ngược trước khi làm bài)
function so_giay_con_lai_truoc_khi_lam_bai($ma_ky_thi) {
    $gio_nhap_dung_ma = $_SESSION['gio_xac_nhan_vao_thi'][$ma_ky_thi] ?? 0;
    return max(0, SO_GIAY_CHO_TRUOC_KHI_LAM_BAI - (time() - $gio_nhap_dung_ma));
}

// ---------- Giáo viên và Nhà trường ----------
// Giáo viên chỉ quản lý kỳ thi do giáo viên tổ chức của lớp mình phụ trách.
// Nhà trường chỉ quản lý kỳ thi do nhà trường tổ chức (thi cuối kỳ).
// Câu SQL dùng điều kiện này phải có JOIN lop_hoc_phan.
function dieu_kien_ky_thi_quan_ly($nguoi_dung) {
    if ($nguoi_dung['vai_tro'] === 'nha_truong') {
        return ["ky_thi.don_vi_to_chuc = 'nha_truong'", []];
    }
    return ["ky_thi.don_vi_to_chuc = 'giao_vien' AND lop_hoc_phan.ma_giao_vien = ?", [$nguoi_dung['ma']]];
}
function lay_ky_thi_duoc_quan_ly($ket_noi, $ma_ky_thi, $nguoi_dung) {
    list($dieu_kien, $tham_so) = dieu_kien_ky_thi_quan_ly($nguoi_dung);
    $cau_lenh = $ket_noi->prepare(
        "SELECT ky_thi.* FROM ky_thi JOIN lop_hoc_phan ON lop_hoc_phan.ma = ky_thi.ma_lop_hoc_phan
         WHERE ky_thi.ma = ? AND $dieu_kien"
    );
    $cau_lenh->execute(array_merge([$ma_ky_thi], $tham_so));
    return $cau_lenh->fetch();
}
function lay_lop_hoc_phan_duoc_quan_ly($ket_noi, $nguoi_dung) {
    if ($nguoi_dung['vai_tro'] === 'nha_truong') {
        return $ket_noi->query("SELECT * FROM lop_hoc_phan ORDER BY ten_lop_hoc_phan")->fetchAll();
    }
    $cau_lenh = $ket_noi->prepare("SELECT * FROM lop_hoc_phan WHERE ma_giao_vien = ? ORDER BY ten_lop_hoc_phan");
    $cau_lenh->execute([$nguoi_dung['ma']]);
    return $cau_lenh->fetchAll();
}
function cac_loai_ky_thi_duoc_tao($nguoi_dung) {
    return $nguoi_dung['vai_tro'] === 'nha_truong' ? ['thi_cuoi_ky'] : ['kiem_tra_dinh_ky', 'kiem_tra_giua_ky'];
}
