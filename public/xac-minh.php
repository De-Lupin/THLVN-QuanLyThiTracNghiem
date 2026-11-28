<?php
require __DIR__ . '/../app/bootstrap.php';
$token = get('token'); $ok = false;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $r = fetch_one('SELECT * FROM email_verifications WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', [hash('sha256', $token)]);
    if ($r) {
        q('UPDATE email_verifications SET used_at = NOW() WHERE id = ?', [$r['id']]);
        q("UPDATE users SET trang_thai = 'hoat_dong', email_verified_at = NOW() WHERE id = ? AND trang_thai = 'cho_xac_minh'", [$r['user_id']]);
        log_action('Xác minh email', '', (int)$r['user_id']);
        unset($_SESSION['reg_uid']); $ok = true;
    }
}
$page_title = 'Xác minh email';
require ROOT . '/app/views/header.php'; ?>
<div class="narrow card center">
<?php if ($ok): ?><div style="font-size:44px;color:var(--green)">✔</div><h2>Xác minh thành công</h2><p>Tài khoản của bạn đã được kích hoạt. Bạn có thể đăng nhập bằng mã số sinh viên.</p><a class="btn btn-primary" href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a>
<?php else: ?><h2>Liên kết không hợp lệ</h2><p>Liên kết xác minh đã hết hạn, đã được sử dụng hoặc không đúng.</p><a class="btn" href="<?= e(url('dang-ky.php?buoc=3')) ?>">Gửi lại email xác minh</a> <a class="btn" href="<?= e(url('index.php')) ?>">Về trang chủ</a><?php endif; ?>
</div>
<?php require ROOT . '/app/views/footer.php';
