<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }

$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if ($bai_lam && !$bai_lam['gio_nop_bai']) {
    $cau_lenh = $ket_noi->prepare("SELECT COUNT(*) FROM cau_hoi WHERE ma_ky_thi = ?");
    $cau_lenh->execute([$ma_ky_thi]);
    $tong_so_cau = (int)$cau_lenh->fetchColumn();

    $cau_lenh = $ket_noi->prepare(
        "SELECT COUNT(*) FROM cau_tra_loi
         JOIN cau_hoi ON cau_hoi.ma = cau_tra_loi.ma_cau_hoi
         WHERE cau_tra_loi.ma_bai_lam = ? AND cau_tra_loi.lua_chon = cau_hoi.dap_an_dung"
    );
    $cau_lenh->execute([$bai_lam['ma']]);
    $so_cau_dung = (int)$cau_lenh->fetchColumn();

    $diem = $tong_so_cau > 0 ? round($so_cau_dung / $tong_so_cau * 10, 2) : 0;
    $cau_lenh = $ket_noi->prepare("UPDATE bai_lam SET gio_nop_bai = ?, so_cau_dung = ?, diem = ? WHERE ma = ?");
    $cau_lenh->execute([date('Y-m-d H:i:s'), $so_cau_dung, $diem, $bai_lam['ma']]);
}
chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi);
