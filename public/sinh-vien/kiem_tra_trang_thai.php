<?php
// Phòng chờ gọi trang này (3 giây/lần): cho biết đã được vào phòng thi chưa và còn bao nhiêu giây.
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
header('Content-Type: application/json; charset=utf-8');
$kt = sv_lay_ky_thi((int)get('ma_ky_thi'), (int)$sinh_vien['id']);
echo json_encode([
    'duoc_phep_vao'   => $kt !== null && sv_duoc_phep_vao_thi($kt),
    'so_giay_con_lai' => $kt !== null ? sv_so_giay_con_lai_den_gio_thi($kt) : 0,
]);
