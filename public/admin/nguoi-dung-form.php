<?php
require_once __DIR__ . '/../../app/bootstrap.php'; $me = require_role('admin');
$id = (int)get('id'); $u = $id ? fetch_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id && !$u) { flash('err', 'Không tìm thấy tài khoản.'); redirect('admin/nguoi-dung.php'); }
$errors = [];
if (is_post()) {
    csrf_verify();
    $ho = post('ho_ten'); $em = mb_strtolower(post('email')); $khoa = (int)post('khoa_id') ?: null; $sdt = post('so_dien_thoai'); $lop = post('lop');
    if (mb_strlen($ho) < 2 || mb_strlen($ho) > 120) $errors['ho_ten'] = 'Vui lòng nhập họ tên.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email không hợp lệ.';
    elseif (fetch_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$em, $u['id'] ?? 0])) $errors['email'] = 'Email này đã được sử dụng.';
    if ($sdt !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $sdt)) $errors['so_dien_thoai'] = 'Số điện thoại không hợp lệ.';
    if ($khoa && !fetch_val('SELECT 1 FROM khoa WHERE id = ?', [$khoa])) $khoa = null;
    if (!$u) {
        $ma = post('ma_dinh_danh'); $role = post('vai_tro');
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $ma)) $errors['ma_dinh_danh'] = 'Mã gồm 3–30 ký tự chữ, số, . _ -';
        elseif (fetch_val('SELECT 1 FROM users WHERE ma_dinh_danh = ?', [$ma])) $errors['ma_dinh_danh'] = 'Mã định danh đã tồn tại.';
        if (!isset(VAI_TRO[$role])) $errors['vai_tro'] = 'Vai trò không hợp lệ.';
        if (!$errors) {
            $tmp = random_password();
            q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, email_verified_at) VALUES (?,?,?,?,?,?,?,?,'hoat_dong',NOW())",
              [$ma, password_hash($tmp, PASSWORD_DEFAULT), $ho, $em, $lop ?: null, $khoa, $sdt ?: null, $role]);
            log_action('Tạo tài khoản nội bộ', "$ma (" . VAI_TRO[$role] . ')');
            flash('ok', "Đã tạo tài khoản $ma. Mật khẩu tạm: $tmp (chỉ hiển thị một lần – hãy gửi cho người dùng và yêu cầu đổi mật khẩu).");
            redirect('admin/nguoi-dung.php');
        }
    } elseif (!$errors) {
        q('UPDATE users SET ho_ten=?, email=?, lop=?, khoa_id=?, so_dien_thoai=? WHERE id=?', [$ho, $em, $lop ?: null, $khoa, $sdt ?: null, $u['id']]);
        $msg = 'Đã cập nhật tài khoản ' . $u['ma_dinh_danh'] . '.';
        if (!empty($_POST['dat_lai_mk'])) {
            $tmp = random_password(); q('UPDATE users SET mat_khau_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($tmp, PASSWORD_DEFAULT), $u['id']]);
            q('DELETE FROM remember_tokens WHERE user_id = ?', [$u['id']]); log_action('Đặt lại mật khẩu tạm', $u['ma_dinh_danh']);
            $msg .= " Mật khẩu tạm mới: $tmp (chỉ hiển thị một lần).";
        }
        log_action('Sửa tài khoản', $u['ma_dinh_danh']); flash('ok', $msg); redirect('admin/nguoi-dung.php');
    }
}
$v = fn($k, $d = '') => isset($_POST[$k]) ? e($_POST[$k]) : e($u[$k] ?? $d);
$f = fn($k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
$apage = 'users'; $atitle = $u ? 'Sửa tài khoản' : 'Thêm tài khoản nội bộ'; $asub = $u ? $u['ma_dinh_danh'] : 'Tạo tài khoản cho giảng viên, cán bộ coi thi, Trưởng khoa hoặc Admin';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="panel" style="max-width:760px"><form method="post"><?= csrf_field() ?>
<div class="row2">
  <div><label>Mã định danh (tên đăng nhập) *</label><input type="text" name="ma_dinh_danh" value="<?= $v('ma_dinh_danh') ?>" <?= $u ? 'readonly' : 'required' ?>><?= $f('ma_dinh_danh') ?></div>
  <div><label>Vai trò *</label><?php if ($u): ?><input type="text" value="<?= e(VAI_TRO[$u['vai_tro']]) ?>" readonly><div class="hint">Đổi vai trò ở mục “Phân quyền”.</div><?php else: ?><?= select_html('vai_tro', VAI_TRO, $_POST['vai_tro'] ?? 'giang_vien') ?><?= $f('vai_tro') ?><?php endif; ?></div>
  <div><label>Họ và tên *</label><input type="text" name="ho_ten" value="<?= $v('ho_ten') ?>" required><?= $f('ho_ten') ?></div>
  <div><label>Email *</label><input type="email" name="email" value="<?= $v('email') ?>" required><?= $f('email') ?><div class="hint">Dùng để khôi phục mật khẩu.</div></div>
  <div><label>Khoa / Đơn vị</label><?= select_html('khoa_id', opts_from_rows(khoa_options()), $_POST['khoa_id'] ?? ($u['khoa_id'] ?? ''), '— Chọn —') ?></div>
  <div><label>Số điện thoại</label><input type="text" name="so_dien_thoai" value="<?= $v('so_dien_thoai') ?>"><?= $f('so_dien_thoai') ?></div>
  <div><label>Lớp (sinh viên)</label><input type="text" name="lop" value="<?= $v('lop') ?>"></div>
</div>
<?php if ($u): ?><label class="check"><input type="checkbox" name="dat_lai_mk" value="1"> Đặt lại mật khẩu tạm (hiển thị một lần sau khi lưu)</label>
<?php else: ?><p class="hint">Hệ thống tạo mật khẩu tạm ngẫu nhiên và hiển thị một lần sau khi lưu.</p><?php endif; ?>
<div style="margin-top:18px"><a class="btn" href="<?= e(url('admin/nguoi-dung.php')) ?>">Hủy</a> <button class="btn btn-primary">Lưu</button></div>
</form></div>
<?php require ROOT . '/app/views/admin/_bottom.php';
