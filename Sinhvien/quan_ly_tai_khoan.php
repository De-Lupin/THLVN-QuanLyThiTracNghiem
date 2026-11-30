<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$thong_bao_loi = '';
$thong_bao_tot = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mat_khau_cu = $_POST['mat_khau_cu'] ?? '';
    $mat_khau_moi = $_POST['mat_khau_moi'] ?? '';
    $nhap_lai_mat_khau_moi = $_POST['nhap_lai_mat_khau_moi'] ?? '';

    $cau_lenh = $ket_noi->prepare("SELECT mat_khau FROM nguoi_dung WHERE ma = ?");
    $cau_lenh->execute([$sinh_vien['ma']]);
    $mat_khau_da_bam = $cau_lenh->fetchColumn();

    if (!password_verify($mat_khau_cu, $mat_khau_da_bam)) {
        $thong_bao_loi = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($mat_khau_moi) < 6) {
        $thong_bao_loi = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($mat_khau_moi !== $nhap_lai_mat_khau_moi) {
        $thong_bao_loi = 'Hai lần nhập mật khẩu mới không giống nhau.';
    } else {
        $ket_noi->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE ma = ?")
                ->execute([password_hash($mat_khau_moi, PASSWORD_DEFAULT), $sinh_vien['ma']]);
        $thong_bao_tot = 'Đã đổi mật khẩu.';
    }
}

$tieu_de_trang = 'Quản lý tài khoản';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Quản lý tài khoản</h2>
<p>Mã đăng nhập: <b><?= lam_sach($sinh_vien['ma_dang_nhap']) ?></b></p>
<?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= lam_sach($thong_bao_loi) ?></div><?php endif; ?>
<?php if ($thong_bao_tot): ?><div class="thong_bao_tot"><?= lam_sach($thong_bao_tot) ?></div><?php endif; ?>
<form method="post">
<fieldset>
    <legend>Đổi mật khẩu</legend>
    Mật khẩu hiện tại:<br><input type="password" name="mat_khau_cu" required><br>
    Mật khẩu mới:<br><input type="password" name="mat_khau_moi" required><br>
    Nhập lại mật khẩu mới:<br><input type="password" name="nhap_lai_mat_khau_moi" required><br>
    <button class="nut nut_chinh" type="submit">Đổi mật khẩu</button>
</fieldset>
</form>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
