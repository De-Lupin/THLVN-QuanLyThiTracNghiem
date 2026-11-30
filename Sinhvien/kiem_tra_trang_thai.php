<?php
require_once __DIR__ . '/chung/ham_chung.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['nguoi_dung']) || $_SESSION['nguoi_dung']['vai_tro'] !== 'sinh_vien') {
    echo json_encode(['duoc_phep_vao' => false, 'so_giay_con_lai' => 0]);
    exit;
}
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, (int)($_GET['ma_ky_thi'] ?? 0), $_SESSION['nguoi_dung']['ma']);
if (!$ky_thi) {
    echo json_encode(['duoc_phep_vao' => false, 'so_giay_con_lai' => 0]);
    exit;
}
echo json_encode([
    'duoc_phep_vao' => duoc_phep_vao_thi($ky_thi),
    'so_giay_con_lai' => so_giay_con_lai_den_gio_thi($ky_thi)
]);
