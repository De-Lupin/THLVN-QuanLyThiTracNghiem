<?php
// Cấp tài khoản mới (khoa cấp) hoặc sửa thông tin một tài khoản.
// Tài khoản mới có mật khẩu mặc định = Tên + Mã định danh (vd: Cuong4751050024) và PHẢI đổi mật khẩu ở lần đăng nhập đầu.
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();
$vaiTroDuocGan = $laAdmin ? VAI_TRO : array_intersect_key(VAI_TRO, array_flip(VAI_TRO_TK_QUAN_LY));

$id = (int)get('id');                                   // có id = đang SỬA, không có = đang CẤP MỚI
$user = $id ? fetch_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && (!$user || !duoc_quan_ly_tai_khoan($user, $laAdmin, $khoaTK))) {
    flash('err', 'Không tìm thấy tài khoản hoặc bạn không có quyền sửa tài khoản này.');
    redirect('admin/nguoi-dung.php');
}
$loi = [];

if (is_post()) {
    csrf_verify();
    $f = ['ho_ten' => post('ho_ten'), 'email' => mb_strtolower(post('email')), 'so_dien_thoai' => post('so_dien_thoai'), 'lop' => post('lop')];
    $khoaId = $khoaTK !== null ? ($khoaTK ?: null) : ((int)post('khoa_id') ?: null);   // Trưởng khoa: luôn là khoa của mình
    if ($khoaId && !fetch_val('SELECT 1 FROM khoa WHERE id = ?', [$khoaId])) $khoaId = null;

    // ----- Kiểm tra các trường chung -----
    if (mb_strlen($f['ho_ten']) < 2 || mb_strlen($f['ho_ten']) > 120) $loi['ho_ten'] = 'Họ tên phải từ 2 đến 120 ký tự.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL))               $loi['email'] = 'Email không hợp lệ.';
    elseif (mb_strlen($f['email']) > 150)                              $loi['email'] = 'Email tối đa 150 ký tự.';
    elseif (fetch_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$f['email'], $user['id'] ?? 0])) $loi['email'] = 'Email này đã được sử dụng.';
    if ($f['so_dien_thoai'] !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $f['so_dien_thoai'])) $loi['so_dien_thoai'] = 'Số điện thoại không hợp lệ.';
    if ($f['lop'] !== '' && mb_strlen($f['lop']) > 40)                 $loi['lop'] = 'Tên lớp tối đa 40 ký tự.';

    if (!$user) {
        // ===== CẤP TÀI KHOẢN MỚI =====
        $ma = post('ma_dinh_danh');
        $vaiTro = post('vai_tro');
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $ma))                    $loi['ma_dinh_danh'] = 'Mã gồm 3–30 ký tự chữ, số, . _ -';
        elseif (fetch_val('SELECT 1 FROM users WHERE ma_dinh_danh = ?', [$ma])) $loi['ma_dinh_danh'] = 'Mã định danh đã tồn tại.';
        if (!isset($vaiTroDuocGan[$vaiTro]))                                 $loi['vai_tro'] = 'Vai trò không hợp lệ.';

        if (!$loi) {
            $matKhau = mat_khau_mac_dinh($f['ho_ten'], $ma);
            q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, phai_doi_mat_khau)
               VALUES (?,?,?,?,?,?,?,?,'hoat_dong',1)",
              [$ma, password_hash($matKhau, PASSWORD_DEFAULT), $f['ho_ten'], $f['email'], $f['lop'] ?: null, $khoaId, $f['so_dien_thoai'] ?: null, $vaiTro]);
            log_action('Cấp tài khoản', "$ma (" . VAI_TRO[$vaiTro] . ')');
            flash('ok', "Đã cấp tài khoản $ma. Mật khẩu mặc định: $matKhau (Tên + mã). Người dùng phải đổi mật khẩu ở lần đăng nhập đầu tiên.");
            redirect('admin/nguoi-dung.php');
        }
    } elseif (!$loi) {
        // ===== SỬA =====
        q('UPDATE users SET ho_ten = ?, email = ?, lop = ?, khoa_id = ?, so_dien_thoai = ? WHERE id = ?',
          [$f['ho_ten'], $f['email'], $f['lop'] ?: null, $khoaId, $f['so_dien_thoai'] ?: null, $user['id']]);
        $thongBao = 'Đã cập nhật tài khoản ' . $user['ma_dinh_danh'] . '.';

        if (!empty($_POST['dat_lai_mk'])) {             // tick ô "Cấp lại mật khẩu mặc định"
            $matKhau = mat_khau_mac_dinh($f['ho_ten'], $user['ma_dinh_danh']);
            q('UPDATE users SET mat_khau_hash = ?, phai_doi_mat_khau = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($matKhau, PASSWORD_DEFAULT), $user['id']]);
            q('DELETE FROM remember_tokens WHERE user_id = ?', [$user['id']]);
            log_action('Cấp lại mật khẩu mặc định', $user['ma_dinh_danh']);
            $thongBao .= " Mật khẩu mặc định mới: $matKhau (người dùng phải đổi ở lần đăng nhập tới).";
        }
        log_action('Sửa tài khoản', $user['ma_dinh_danh']);
        flash('ok', $thongBao);
        redirect('admin/nguoi-dung.php');
    }
}

/** Giá trị hiển thị trong ô: ưu tiên dữ liệu vừa nhập, sau đó đến dữ liệu trong CSDL. */
$gia = fn($ten) => isset($_POST[$ten]) ? e($_POST[$ten]) : e($user[$ten] ?? '');

$apage = 'users';
$atitle = $user ? 'Sửa tài khoản' : 'Cấp tài khoản';
$asub = $user ? $user['ma_dinh_danh'] : 'Cấp tài khoản cho sinh viên, giảng viên, cán bộ coi thi' . ($laAdmin ? ', Trưởng khoa hoặc Admin' : '');
require ROOT . '/app/views/admin_top.php'; ?>
<div class="panel" style="max-width:760px">
<form method="post">
  <?= csrf_field() ?>
  <div class="row2">
    <div>
      <label>Mã định danh (tên đăng nhập) *</label>
      <input type="text" name="ma_dinh_danh" maxlength="30" value="<?= $gia('ma_dinh_danh') ?>" <?= $user ? 'readonly' : 'required' ?> placeholder="MSSV hoặc mã cán bộ">
      <?= hien_loi($loi, 'ma_dinh_danh') ?>
    </div>
    <div>
      <label>Vai trò *</label>
      <?php if ($user): ?>
        <input type="text" value="<?= e(VAI_TRO[$user['vai_tro']]) ?>" readonly><div class="hint">Đổi vai trò ở mục “Phân quyền”.</div>
      <?php else: ?>
        <?= select_html('vai_tro', $vaiTroDuocGan, $_POST['vai_tro'] ?? 'sinh_vien') ?><?= hien_loi($loi, 'vai_tro') ?>
      <?php endif; ?>
    </div>
    <div><label>Họ và tên *</label><input type="text" name="ho_ten" maxlength="120" value="<?= $gia('ho_ten') ?>" required><?= hien_loi($loi, 'ho_ten') ?></div>
    <div><label>Email *</label><input type="email" name="email" maxlength="150" value="<?= $gia('email') ?>" required><?= hien_loi($loi, 'email') ?><div class="hint">Dùng để nhận mã xác nhận khi quên mật khẩu.</div></div>
    <div>
      <label>Khoa / Đơn vị</label>
      <?php if ($khoaTK !== null): ?>
        <input type="text" value="<?= e(fetch_val('SELECT ten FROM khoa WHERE id = ?', [$khoaTK])) ?>" readonly><div class="hint">Trưởng khoa chỉ cấp tài khoản cho khoa của mình.</div>
      <?php else: ?>
        <?= select_html('khoa_id', opts_from_rows(khoa_options()), $_POST['khoa_id'] ?? ($user['khoa_id'] ?? ''), '— Chọn —') ?>
      <?php endif; ?>
    </div>
    <div><label>Số điện thoại</label><input type="text" name="so_dien_thoai" maxlength="15" value="<?= $gia('so_dien_thoai') ?>"><?= hien_loi($loi, 'so_dien_thoai') ?></div>
    <div><label>Lớp (sinh viên)</label><input type="text" name="lop" maxlength="40" value="<?= $gia('lop') ?>"><?= hien_loi($loi, 'lop') ?></div>
  </div>

  <?php if ($user): ?>
    <label class="check"><input type="checkbox" name="dat_lai_mk" value="1"> Cấp lại mật khẩu mặc định (Tên + mã định danh) — người dùng phải đổi ở lần đăng nhập tới</label>
  <?php else: ?>
    <p class="hint">Mật khẩu mặc định = <b>Tên + mã định danh</b> (ví dụ <code>Cuong4751050024</code>). Người dùng phải đổi mật khẩu ở lần đăng nhập đầu tiên.</p>
  <?php endif; ?>

  <div style="margin-top:18px"><a class="btn" href="<?= e(url('admin/nguoi-dung.php')) ?>">Hủy</a> <button class="btn btn-primary">Lưu</button></div>
</form>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';
