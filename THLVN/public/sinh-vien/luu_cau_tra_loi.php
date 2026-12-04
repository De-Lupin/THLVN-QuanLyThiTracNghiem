<?php
// Lưu đáp án từng câu (JS gọi mỗi khi chọn đáp án) và nhận tín hiệu kết nối (ping) định kỳ. Trả về JSON.
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
header('Content-Type: application/json; charset=utf-8');

function sv_tra_json(bool $ok, string $tb = ''): never
{
    echo json_encode(['thanh_cong' => $ok, 'thong_bao' => $tb], JSON_UNESCAPED_UNICODE);
    exit;
}

$token = $_POST['csrf'] ?? '';
if (!is_post() || !is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
    sv_tra_json(false, 'Phiên làm việc không hợp lệ. Hãy tải lại trang.');
}
$ma_ky_thi = (int)post('ma_ky_thi');
sv_nop_tu_dong_het_han($ma_ky_thi);
$luot = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
if (!$luot || $luot['nop_luc']) sv_tra_json(false, 'Bài thi đã được nộp hoặc đã hết giờ.');
if (!empty($luot['bi_khoa'])) sv_tra_json(false, 'Bài thi đang bị tạm khóa. Hãy báo cán bộ coi thi.');

if (post('ping') === '1') {
    sv_ghi_nhan_ket_noi($luot);
    sv_tra_json(true);
}

$ma_cau = (int)post('ma_cau_hoi');
$ma_da  = post('ma_dap_an');
$kt = fetch_one('SELECT id, hoc_phan_id FROM ky_thi WHERE id = ?', [$ma_ky_thi]);
$trong_de = (int)fetch_val('SELECT COUNT(*) FROM de_thi_cau_hoi WHERE ky_thi_id = ?', [$ma_ky_thi]) > 0
    ? fetch_val('SELECT 1 FROM de_thi_cau_hoi WHERE ky_thi_id = ? AND cau_hoi_id = ?', [$ma_ky_thi, $ma_cau])
    : fetch_val('SELECT 1 FROM cau_hoi WHERE id = ? AND hoc_phan_id = ?', [$ma_cau, (int)($kt['hoc_phan_id'] ?? 0)]);
if (!$trong_de) sv_tra_json(false, 'Câu hỏi không thuộc đề thi.');

$dap_an_id = null;
$dung = 0;
if ($ma_da !== '') {
    $da = fetch_one('SELECT id, dung FROM dap_an WHERE id = ? AND cau_hoi_id = ?', [(int)$ma_da, $ma_cau]);
    if (!$da) sv_tra_json(false, 'Đáp án không hợp lệ.');
    $dap_an_id = (int)$da['id'];
    $dung = (int)$da['dung'];
}
q('INSERT INTO bai_lam_chi_tiet (luot_thi_id, cau_hoi_id, dap_an_id, dung, danh_dau_xem_lai) VALUES (?,?,?,?,?)
   ON DUPLICATE KEY UPDATE dap_an_id = VALUES(dap_an_id), dung = VALUES(dung), danh_dau_xem_lai = VALUES(danh_dau_xem_lai)',
  [(int)$luot['id'], $ma_cau, $dap_an_id, $dung, post('danh_dau_xem_lai') === '1' ? 1 : 0]);
q('UPDATE luot_thi SET so_cau_da_luu = (SELECT COUNT(*) FROM bai_lam_chi_tiet WHERE luot_thi_id = ? AND dap_an_id IS NOT NULL) WHERE id = ?',
  [(int)$luot['id'], (int)$luot['id']]);
sv_ghi_nhan_ket_noi($luot);
sv_tra_json(true);
