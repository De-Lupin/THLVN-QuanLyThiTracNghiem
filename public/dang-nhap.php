<?php
// SCR-002: Đăng nhập chung cho mọi vai trò. Tài khoản do khoa cấp (không có đăng ký tự do).
//   Sinh viên: tên đăng nhập = MSSV; mật khẩu mặc định = Tên + MSSV (vd: Cuong4751050024).
//   Lần đăng nhập đầu tiên bắt buộc đổi mật khẩu (xem doi-mat-khau.php).
require __DIR__ . '/../app/bootstrap.php';
if ($cu = current_user()) redirect(home_for($cu));

$next = safe_next(get('next') ?: post('next'));   // trang muốn quay lại sau khi đăng nhập
$loi = '';

if (is_post()) {
    csrf_verify();
    [$thanhCong, $loi] = attempt_login(post('ma_dinh_danh'), $_POST['mat_khau'] ?? '', !empty($_POST['ghi_nho']));
    if ($thanhCong) {
        $u = current_user();
        if ($u['phai_doi_mat_khau']) redirect('doi-mat-khau.php');          // lần đầu: phải đổi mật khẩu
        redirect($next !== '' ? $next : home_for($u));
    }
}

$page_title = 'Đăng nhập';
$nav = '';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › Đăng nhập</div>

<div class="auth">
  <aside class="side">
    <h2>Đăng nhập tài khoản</h2>
    <p class="muted">Tài khoản do Khoa cấp. Một cổng đăng nhập chung cho mọi vai trò; hệ thống tự mở giao diện đúng chức năng.</p>
    <ul>
      <li>Sinh viên: tên đăng nhập là <b>MSSV</b>, mật khẩu mặc định là <b>Tên + MSSV</b> (ví dụ <code>Cuong4751050024</code>).</li>
      <li>Giảng viên / Cán bộ / Trưởng khoa / Admin: <b>mã cán bộ</b> do trường cấp.</li>
    </ul>
    <p class="muted small">Lần đăng nhập đầu tiên bạn phải đổi mật khẩu mặc định.</p>
  </aside>

  <section class="main">
    <h2>Đăng nhập</h2>
    <?= $loi ? '<div class="alert alert-err">' . e($loi) . '</div>' : '' ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <label>Mã định danh (MSSV / Mã cán bộ) *</label>
      <input type="text" name="ma_dinh_danh" value="<?= old('ma_dinh_danh') ?>" placeholder="Nhập MSSV hoặc mã cán bộ" required autofocus>

      <label>Mật khẩu *</label>
      <div class="pw"><input type="password" name="mat_khau" required><button type="button" data-toggle-pw>Hiện</button></div>

      <div class="bar" style="margin-top:6px">
        <label class="check"><input type="checkbox" name="ghi_nho" value="1"> Ghi nhớ đăng nhập <span class="muted small">(chỉ nên chọn trên thiết bị cá nhân)</span></label>
        <a href="<?= e(url('quen-mat-khau.php')) ?>">Quên mật khẩu?</a>
      </div>

      <p style="margin-top:14px"><button class="btn btn-primary btn-block">Đăng nhập</button></p>
      <p class="center small"><a href="<?= e(url('index.php')) ?>">‹ Quay về trang chủ</a></p>
    </form>
  </section>
</div>
<?php require ROOT . '/app/views/footer.php';
