<?php
// Sinh viên chỉ sửa email và số điện thoại; họ tên, MSSV, lớp, khoa do khoa quản lý.
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
$ho_so = sv_ho_so($sv_id);
$loi = [];

if (is_post()) {
    csrf_verify();
    $email = mb_strtolower(post('email'));
    $sdt = post('so_dien_thoai');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $loi['email'] = 'Email không hợp lệ.';
    elseif (fetch_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $sv_id])) $loi['email'] = 'Email này đã được sử dụng.';
    if ($sdt !== '' && !preg_match('/^(0\d{9}|\+84\d{9})$/', $sdt)) $loi['sdt'] = 'Số điện thoại không hợp lệ (gồm 10 chữ số, bắt đầu bằng 0 hoặc +84).';
    if (!$loi) {
        q('UPDATE users SET email = ?, so_dien_thoai = ? WHERE id = ?', [$email, $sdt ?: null, $sv_id]);
        log_action('Cập nhật hồ sơ', (string)$ho_so['ma_dinh_danh'], $sv_id);
        flash('ok', 'Đã cập nhật hồ sơ.');
        sv_chuyen_trang('trang_chu.php');
    }
}

$tieu_de_trang = 'Chỉnh sửa hồ sơ';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Chỉnh sửa hồ sơ</h2>
<p class="chu_phu">Họ tên: <b><?= e($ho_so['ho_ten']) ?></b> · MSSV: <b><?= e($ho_so['ma_dinh_danh']) ?></b> · Lớp: <?= e($ho_so['lop'] ?? '—') ?> · Khoa: <?= e($ho_so['ten_khoa'] ?? '—') ?> (liên hệ khoa nếu sai).</p>
<form method="post">
    <?= csrf_field() ?>
    Email (dùng để nhận mã khi quên mật khẩu):<br>
    <input type="text" name="email" maxlength="150" value="<?= isset($_POST['email']) ? old('email') : e($ho_so['email'] ?? '') ?>" required>
    <?php if (isset($loi['email'])): ?><div class="thong_bao_loi"><?= e($loi['email']) ?></div><?php endif; ?>
    Số điện thoại:<br>
    <input type="text" name="so_dien_thoai" value="<?= isset($_POST['so_dien_thoai']) ? old('so_dien_thoai') : e($ho_so['so_dien_thoai'] ?? '') ?>">
    <?php if (isset($loi['sdt'])): ?><div class="thong_bao_loi"><?= e($loi['sdt']) ?></div><?php endif; ?>
    <button class="nut nut_chinh">Lưu</button> <a href="trang_chu.php">Hủy</a>
</form>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
