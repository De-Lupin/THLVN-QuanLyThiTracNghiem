<?php
declare(strict_types=1);

/**
 * GIẢNG VIÊN – cửa vào chung. Chỉ nhận tham số p rồi gọi đúng trang; nội dung từng chức năng nằm ở file riêng:
 *
 *   giang-vien.php?p=ngan-hang   -> trang_ngan_hang.php   Ngân hàng câu hỏi (mặc định)
 *   giang-vien.php?p=form        -> trang_them_sua.php    Thêm / sửa câu hỏi
 *   giang-vien.php?p=thong-ke    -> trang_thong_ke.php    Thống kê ngân hàng câu hỏi
 *   giang-vien.php?p=phong-thi   -> trang_phong_thi.php   Phòng thi và bảng điểm
 *
 * Xử lý dữ liệu: ham_ngan_hang.php, ham_thong_ke.php, ham_phong_thi.php.
 * Khung giao diện: dau_trang.php, chan_trang.php.
 */

require_once __DIR__ . '/ham_chung.php';
require_once __DIR__ . '/ham_ngan_hang.php';
require_once __DIR__ . '/ham_thong_ke.php';
require_once __DIR__ . '/ham_phong_thi.php';

require_role('giang_vien');

require_once __DIR__ . '/trang_ngan_hang.php';
require_once __DIR__ . '/trang_them_sua.php';
require_once __DIR__ . '/trang_thong_ke.php';
require_once __DIR__ . '/trang_phong_thi.php';

match ($_GET['p'] ?? 'ngan-hang') {
    'form'      => gv_trang_form(),
    'thong-ke'  => gv_trang_thong_ke(),
    'phong-thi' => gv_trang_phong_thi(),
    default     => gv_trang_ngan_hang(),
};
