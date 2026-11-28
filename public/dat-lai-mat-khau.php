<?php
require __DIR__ . '/../app/bootstrap.php';
$token = get('token') ?: post('token');
$r = preg_match('/^[a-f0-9]{64}$/', $token) ? fetch_one('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)]) : null;
$err = '';
if ($r && is_post()) {
    csrf_verify();
    $p1 = $_POST['mat_khau'] ?? ''; $p2 = $_POST['mat_khau2'] ?? '';
    if ($m = valid_password($p1)) $err = $m;
    elseif ($p1 !== $p2) $err = 'Mật khẩu nhập lại không trùng khớp.';
    else {
        q('UPDATE users SET mat_khau_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($p1, PASSWORD_DEFAULT), $r['user_id']]);
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$r['user_id']]);
        q('DELETE FROM remember_tokens WHERE user_id = ?', [$r['user_id']]);      // buộc đăng nhập lại ở mọi thiết bị
        log_action('Đặt lại mật khẩu', '', (int)$r['user_id']);
        flash('ok', 'Đổi mật khẩu thành công. Hãy đăng nhập bằng mật khẩu mới.');
        redirect('dang-nhap.php');
    }
}
$page_title = 'Đặt lại mật khẩu';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › <a href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a> › Đặt lại mật khẩu</div>
<div class="narrow card">
  <h2>Đặt lại mật khẩu</h2>
<?php if (!$r): ?>
  <div class="alert alert-err">Liên kết đã hết hạn, đã được dùng hoặc không đúng.</div><p><a class="btn" href="<?= e(url('quen-mat-khau.php')) ?>">Yêu cầu liên kết mới</a></p>
<?php else: ?>
  <p class="muted">Tạo mật khẩu mới cho tài khoản (liên kết chỉ có hiệu lực trong thời gian giới hạn).</p>
  <?= $err ? '<div class="alert alert-err">' . e($err) . '</div>' : '' ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <label>Mật khẩu mới *</label><div class="pw"><input type="password" name="mat_khau" required><button type="button" data-toggle-pw>Hiện</button></div>
    <label>Nhập lại mật khẩu mới *</label><div class="pw"><input type="password" name="mat_khau2" required><button type="button" data-toggle-pw>Hiện</button></div>
    <div class="hint">Tối thiểu 8 ký tự, gồm cả chữ và số.</div>
    <p style="margin-top:18px"><button class="btn btn-primary btn-block">Cập nhật mật khẩu</button></p>
  </form>
<?php endif; ?>
</div>
<?php require ROOT . '/app/views/footer.php';
