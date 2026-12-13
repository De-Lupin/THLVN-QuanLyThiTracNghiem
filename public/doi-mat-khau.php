<?php
// SCR-003: Đổi mật khẩu. Bắt buộc ở lần đăng nhập đầu (khi còn dùng mật khẩu mặc định), cũng dùng để đổi mật khẩu bất kỳ lúc nào.
require __DIR__ . '/../app/bootstrap.php';
$u = require_login();
$batBuoc = (bool)$u['phai_doi_mat_khau'];
$loi = '';

if (is_post()) {
    csrf_verify();
    $cu  = $_POST['mat_khau_cu'] ?? '';
    $moi = $_POST['mat_khau'] ?? '';
    $moi2 = $_POST['mat_khau2'] ?? '';

    if (!password_verify($cu, $u['mat_khau_hash']))   $loi = 'Mật khẩu hiện tại không đúng.';
    elseif ($thongBao = valid_password($moi))         $loi = $thongBao;
    elseif ($moi === $cu)                             $loi = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
    elseif ($moi !== $moi2)                           $loi = 'Mật khẩu nhập lại không trùng khớp.';
    else {
        q('UPDATE users SET mat_khau_hash = ?, phai_doi_mat_khau = 0 WHERE id = ?', [password_hash($moi, PASSWORD_DEFAULT), $u['id']]);
        q('DELETE FROM remember_tokens WHERE user_id = ?', [$u['id']]);       // các thiết bị đã "ghi nhớ" phải đăng nhập lại
        session_regenerate_id(true);
        log_action('Đổi mật khẩu', '', (int)$u['id']);
        flash('ok', 'Đổi mật khẩu thành công.');
        redirect(home_for($u));
    }
}

$page_title = 'Đổi mật khẩu';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › Đổi mật khẩu</div>
<div class="narrow wide card">
  <h2>Đổi mật khẩu</h2>
  <?php if ($batBuoc): ?>
    <div class="alert alert-warn">Đây là lần đăng nhập đầu tiên (hoặc mật khẩu vừa được cấp lại). Bạn phải đổi mật khẩu mặc định để tiếp tục sử dụng hệ thống.</div>
  <?php endif; ?>
  <?= $loi ? '<div class="alert alert-err">' . e($loi) . '</div>' : '' ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Mật khẩu hiện tại *</label>
    <div class="pw"><input type="password" name="mat_khau_cu" required autofocus><button type="button" data-toggle-pw>Hiện</button></div>
    <label>Mật khẩu mới *</label>
    <div class="pw"><input type="password" name="mat_khau" required><button type="button" data-toggle-pw>Hiện</button></div>
    <label>Nhập lại mật khẩu mới *</label>
    <div class="pw"><input type="password" name="mat_khau2" required><button type="button" data-toggle-pw>Hiện</button></div>
    <div class="hint">Tối thiểu 8 ký tự, gồm cả chữ và số, khác mật khẩu hiện tại.</div>
    <p style="margin-top:18px"><button class="btn btn-primary">Đổi mật khẩu</button></p>
  </form>
  <?php if ($batBuoc): ?>
    <form method="post" action="<?= e(url('dang-xuat.php')) ?>" class="center"><?= csrf_field() ?><button class="link-btn">Đăng xuất</button></form>
  <?php else: ?>
    <p class="center small"><a href="<?= e(home_for($u)) ?>">‹ Quay lại</a></p>
  <?php endif; ?>
</div>
<?php require ROOT . '/app/views/footer.php';
