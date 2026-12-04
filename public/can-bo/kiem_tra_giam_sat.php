<?php
require_once __DIR__ . '/../../app/can_bo.php';
require_role('can_bo');
header('Content-Type: application/json; charset=utf-8');

$ma_ca_thi = (int)get('ca');
if ($ma_ca_thi <= 0 || kiem_tra_thieu_csdl() !== null) {
    echo json_encode(['hop_le' => false]);
    exit;
}

$danh_sach_phong = lay_danh_sach_phong_thi($ma_ca_thi);
$thong_ke = ['duyet' => count($danh_sach_phong), 'chua_vao' => 0, 'dang_lam' => 0, 'da_nop' => 0, 'mat' => 0];
foreach ($danh_sach_phong as $dong) {
    if ($dong['trang_thai_thi'] === 'chua_vao') {
        $thong_ke['chua_vao']++;
    } elseif ($dong['trang_thai_thi'] === 'da_nop') {
        $thong_ke['da_nop']++;
    } else {
        $thong_ke['dang_lam']++;
    }
    if ($dong['dang_mat_ket_noi']) {
        $thong_ke['mat']++;
    }
}

echo json_encode([
    'hop_le'      => true,
    'gio_may_chu' => date('H:i:s'),
    'thong_ke'    => $thong_ke,
]);
