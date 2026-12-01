<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$thong_bao_loi = '';
$thong_bao_tot = '';

$cau_lenh = $ket_noi->prepare("SELECT * FROM nguoi_dung WHERE ma = ?");
$cau_lenh->execute([$sinh_vien['ma']]);
$ho_so = $cau_lenh->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_moi = trim($_POST['email'] ?? '');
    if (!filter_var($email_moi, FILTER_VALIDATE_EMAIL)) {
        $thong_bao_loi = 'Email không hợp lệ.';
    } else {
        $ket_noi->prepare("UPDATE nguoi_dung SET email = ? WHERE ma = ?")->execute([$email_moi, $sinh_vien['ma']]);
        $ho_so['email'] = $email_moi;
        $thong_bao_tot = 'Đã cập nhật email.';
    }
}

$tieu_de_trang = 'Chỉnh sửa hồ sơ';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Chỉnh sửa hồ sơ</h2>
<?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= lam_sach($thong_bao_loi) ?></div><?php endif; ?>
<?php if ($thong_bao_tot): ?><div class="thong_bao_tot"><?= lam_sach($thong_bao_tot) ?></div><?php endif; ?>
<form method="post">
<fieldset>
    <legend>Thông tin cá nhân</legend>
    Họ và tên: <b><?= lam_sach($ho_so['ho_ten']) ?></b><br>
    Mã sinh viên: <b><?= lam_sach($ho_so['ma_dang_nhap']) ?></b><br>
    Lớp: <b><?= lam_sach($ho_so['lop']) ?></b><br>
    Khoa: <b><?= lam_sach($ho_so['khoa']) ?></b><br>
    <span class="chu_phu">Họ tên, mã sinh viên, lớp và khoa do nhà trường quản lý, không tự sửa được.</span><br><br>
    Email:<br>
    <input type="text" name="email" value="<?= lam_sach($ho_so['email']) ?>" required><br>
    <button class="nut nut_chinh" type="submit">Lưu thay đổi</button>
</fieldset>
</form>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
