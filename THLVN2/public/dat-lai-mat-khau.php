<?php
// SCR-005: Đặt lại mật khẩu — chỉ vào được sau khi nhập đúng mã xác nhận ở trang quên mật khẩu (trong 10 phút)
require __DIR__ . '/../app/bootstrap.php';

$userId = (int)($_SESSION['dat_lai_uid'] ?? 0);
if (!$userId || ($_SESSION['dat_lai_het_han'] ?? 0) < time()) {
    unset($_SESSION['dat_lai_uid'], $_SESSION['dat_lai_het_han']);
    flash('err', 'Phiên đặt lại mật khẩu đã hết hạn. Hãy yêu cầu mã xác nhận mới.');
    redirect('quen-mat-khau.php');
}
$loi = '';

if (is_post()) {
    csrf_verify();
    $mk  = $_POST['mat_khau'] ?? '';
    $mk2 = $_POST['mat_khau2'] ?? '';

    if ($thongBao = valid_password($mk)) {
        $loi = $thongBao;
    } elseif ($mk !== $mk2) {
        $loi = 'Mật khẩu nhập lại không trùng khớp.';
    } else {
        // Đặt mật khẩu mới, mở khóa tạm (nếu có), bỏ cờ "phải đổi mật khẩu", đăng xuất mọi thiết bị đã ghi nhớ
        q('UPDATE users SET mat_khau_hash = ?, phai_doi_mat_khau = 0, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($mk, PASSWORD_DEFAULT), $userId]);
        q('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
        unset($_SESSION['dat_lai_uid'], $_SESSION['dat_lai_het_han']);
        log_action('Đặt lại mật khẩu', '', $userId);
        flash('ok', 'Đổi mật khẩu thành công. Hãy đăng nhập bằng mật khẩu mới.');
        redirect('dang-nhap.php');
    }
}

$page_title = 'Đặt lại mật khẩu';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › <a href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a> › Quên mật khẩu</div>
<div class="narrow card">
  <h2>Quên mật khẩu</h2>
  <p class="muted">Mã xác nhận đúng. Hãy tạo mật khẩu mới cho tài khoản.</p>
  <?= $loi ? '<div class="alert alert-err">' . e($loi) . '</div>' : '' ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Mật khẩu mới *</label>
    <div class="pw"><input type="password" name="mat_khau" required autofocus><button type="button" data-toggle-pw>Hiện</button></div>
    <label>Nhập lại mật khẩu mới *</label>
    <div class="pw"><input type="password" name="mat_khau2" required><button type="button" data-toggle-pw>Hiện</button></div>
    <div class="hint">Tối thiểu 8 ký tự, gồm cả chữ và số.</div>
    <p style="margin-top:18px"><button class="btn btn-primary">Đổi mật khẩu</button></p>
  </form>
  <p class="center"><a href="<?= e(url('dang-nhap.php')) ?>">‹ Quay lại đăng nhập</a></p>
</div>
<?php require ROOT . '/app/views/footer.php';
