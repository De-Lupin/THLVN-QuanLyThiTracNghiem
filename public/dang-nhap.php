<?php
require __DIR__ . '/../app/bootstrap.php';
if ($cu = current_user()) redirect(home_for($cu));
$next = safe_next(get('next') ?: post('next'));
$err = '';
if (is_post()) {
    csrf_verify();
    [$ok, $err] = attempt_login(post('ma_dinh_danh'), $_POST['mat_khau'] ?? '', !empty($_POST['ghi_nho']));
    if ($ok) redirect($next !== '' ? $next : home_for(current_user()));
}
$page_title = 'Đăng nhập'; $nav = '';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › Đăng nhập</div>
<div class="auth">
  <aside class="side">
    <h2>Chào mừng bạn quay trở lại</h2>
    <p class="muted">Một cổng đăng nhập chung cho mọi vai trò. Hệ thống tự mở giao diện đúng chức năng sau khi đăng nhập.</p>
    <p style="margin-top:20px"><b style="color:var(--purple)">Tên đăng nhập theo vai trò:</b></p>
    <ul><li>Sinh viên: Mã số sinh viên (MSSV)</li><li>Giảng viên / Cán bộ / Trưởng khoa: Mã cán bộ</li><li>Admin: Tên đăng nhập quản trị do trường cấp</li></ul>
    <p class="muted small">Tài khoản chỉ đăng nhập được sau khi xác minh email thành công.</p>
  </aside>
  <section class="main">
    <h2>Đăng nhập</h2><p class="muted">Nhập mã định danh và mật khẩu để tiếp tục.</p>
    <?= $err ? '<div class="alert alert-err">' . e($err) . '</div>' : '' ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Mã định danh (MSSV / Mã cán bộ) *</label><input type="text" name="ma_dinh_danh" value="<?= old('ma_dinh_danh') ?>" placeholder="Nhập MSSV hoặc mã cán bộ" required autofocus>
      <label>Mật khẩu *</label><div class="pw"><input type="password" name="mat_khau" required><button type="button" data-toggle-pw>Hiện</button></div>
      <div class="bar" style="margin-top:6px"><label class="check"><input type="checkbox" name="ghi_nho" value="1"> Ghi nhớ đăng nhập <span class="muted small">(chỉ nên chọn trên thiết bị cá nhân)</span></label><a href="<?= e(url('quen-mat-khau.php')) ?>">Quên mật khẩu?</a></div>
      <p style="margin-top:14px"><button class="btn btn-primary btn-block">Đăng nhập</button></p>
      <p class="center small">Chưa có tài khoản sinh viên? <a href="<?= e(url('dang-ky.php')) ?>">Đăng ký tài khoản</a></p>
      <p class="center small"><a href="<?= e(url('index.php')) ?>">‹ Quay về trang chủ</a></p>
    </form>
  </section>
</div>
<?php require ROOT . '/app/views/footer.php';
