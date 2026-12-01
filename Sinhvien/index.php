<?php
require_once __DIR__ . '/chung/ham_chung.php';
if (!empty($_SESSION['nguoi_dung'])) {
    chuyen_trang(trang_chu_theo_vai_tro($_SESSION['nguoi_dung']['vai_tro']));
}
chuyen_trang('dang_nhap.php');
