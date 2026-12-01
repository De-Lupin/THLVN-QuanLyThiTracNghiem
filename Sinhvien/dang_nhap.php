<?php
require_once __DIR__ . '/chung/ham_chung.php';
$thong_bao_loi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ma_dang_nhap = trim($_POST['ma_dang_nhap'] ?? '');
    $mat_khau = $_POST['mat_khau'] ?? '';
    $cau_lenh = $ket_noi->prepare("SELECT * FROM nguoi_dung WHERE ma_dang_nhap = ?");
    $cau_lenh->execute([$ma_dang_nhap]);
    $nguoi_dung = $cau_lenh->fetch();

    if ($nguoi_dung && password_verify($mat_khau, $nguoi_dung['mat_khau'])) {
        unset($nguoi_dung['mat_khau']);
        session_regenerate_id(true);
        $_SESSION['nguoi_dung'] = $nguoi_dung;
        chuyen_trang(trang_chu_theo_vai_tro($nguoi_dung['vai_tro']));
    }
    $thong_bao_loi = 'Mã đăng nhập hoặc mật khẩu không đúng.';
}

$tieu_de_trang = 'Đăng nhập';
require __DIR__ . '/chung/dau_trang.php';
?>
<div class="hop_giua">
    <fieldset>
        <legend>Đăng nhập</legend>
        <?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= lam_sach($thong_bao_loi) ?></div><?php endif; ?>
        <form method="post">
            Mã sinh viên / Mã giáo viên:<br>
            <input type="text" name="ma_dang_nhap" required autofocus><br>
            Mật khẩu:<br>
            <input type="password" name="mat_khau" required><br>
            <button class="nut nut_chinh" type="submit">Đăng nhập</button>
        </form>
    </fieldset>
</div>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
