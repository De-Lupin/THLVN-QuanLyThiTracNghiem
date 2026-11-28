<?php
require __DIR__ . '/../app/bootstrap.php';
if ($cu = current_user()) redirect(home_for($cu));
$err = ''; $done = false;
if (is_post()) {
    csrf_verify();
    $em = mb_strtolower(post('email'));
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Email không hợp lệ.';
    else {
        $u = fetch_one("SELECT * FROM users WHERE email = ? AND trang_thai <> 'bi_khoa'", [$em]);
        if (!$u) { if (REVEAL_EMAIL_EXISTS) $err = 'Không tìm thấy tài khoản với email này.'; else $done = true; }
        else {
            $last = fetch_val('SELECT MAX(created_at) FROM password_resets WHERE user_id = ?', [$u['id']]);
            if ($last && time() - strtotime($last) < 60) $err = 'Vui lòng đợi 1 phút trước khi yêu cầu lại.';
            else {
                q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$u['id']]);
                [$token, $hash] = new_token();
                q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))', [$u['id'], $hash]);
                $link = app_origin() . url('dat-lai-mat-khau.php?token=' . $token);
                send_mail($em, 'Khôi phục mật khẩu – Hệ thống thi trắc nghiệm ĐH Quy Nhơn', "Xin chào {$u['ho_ten']},\n\nBấm vào liên kết sau để đặt lại mật khẩu (hiệu lực 30 phút, dùng một lần):\n$link\n\nNếu bạn không yêu cầu, hãy bỏ qua thư này.", $link);
                log_action('Yêu cầu khôi phục mật khẩu', $u['ma_dinh_danh'], (int)$u['id']);
                $done = true;
            }
        }
    }
}
$page_title = 'Quên mật khẩu';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › <a href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a> › Quên mật khẩu</div>
<div class="narrow card">
  <h2>Quên mật khẩu</h2>
  <?php if ($done): ?>
    <div class="alert alert-ok">Nếu email hợp lệ, hệ thống đã gửi liên kết khôi phục mật khẩu về email đó. Liên kết có hiệu lực 30 phút.</div>
    <?= render_dev_mail() ?>
  <?php else: ?>
    <p class="muted">Nhập email đã đăng ký trong hồ sơ. Hệ thống sẽ gửi liên kết khôi phục.</p>
    <?= $err ? '<div class="alert alert-err">' . e($err) . '</div>' : '' ?>
    <form method="post"><?= csrf_field() ?><label>Email *</label><input type="email" name="email" value="<?= old('email') ?>" placeholder="Nhập email đã đăng ký" required>
    <p style="margin-top:18px"><button class="btn btn-primary btn-block">Gửi liên kết khôi phục</button></p></form>
  <?php endif; ?>
  <p class="center"><a href="<?= e(url('dang-nhap.php')) ?>">‹ Quay lại đăng nhập</a></p>
</div>
<?php require ROOT . '/app/views/footer.php';
