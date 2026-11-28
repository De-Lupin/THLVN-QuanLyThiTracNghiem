<?php
require __DIR__ . '/../app/bootstrap.php';
if ($cu = current_user()) redirect(home_for($cu));

function send_verification_mail(array $u): void {
    q('UPDATE email_verifications SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$u['id']]);
    [$token, $hash] = new_token();
    q('INSERT INTO email_verifications (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 24 HOUR))', [$u['id'], $hash]);
    $link = app_origin() . url('xac-minh.php?token=' . $token);
    send_mail($u['email'], 'Xác minh tài khoản – Hệ thống thi trắc nghiệm ĐH Quy Nhơn',
        "Xin chào {$u['ho_ten']},\n\nBấm vào liên kết sau để kích hoạt tài khoản (có hiệu lực 24 giờ):\n$link\n\nNếu bạn không đăng ký, hãy bỏ qua thư này.", $link);
}

$buoc = max(1, min(3, (int)get('buoc', '1')));
$ru = !empty($_SESSION['reg_uid']) ? fetch_one("SELECT * FROM users WHERE id = ? AND trang_thai = 'cho_xac_minh'", [$_SESSION['reg_uid']]) : null;
if (!$ru) { unset($_SESSION['reg_uid']); $buoc = 1; }
elseif ($buoc === 3 && empty($ru['email'])) $buoc = 2;
$errors = [];

if (is_post()) {
    csrf_verify();
    $act = post('act');
    if ($act === 'buoc1') {
        $ma = post('ma_dinh_danh'); $pw = $_POST['mat_khau'] ?? ''; $pw2 = $_POST['mat_khau2'] ?? '';
        if (!preg_match('/^\d{8,15}$/', $ma)) $errors['ma_dinh_danh'] = 'Mã số sinh viên chỉ gồm 8–15 chữ số.';
        elseif (fetch_val('SELECT 1 FROM users WHERE ma_dinh_danh = ?', [$ma])) $errors['ma_dinh_danh'] = 'Mã số sinh viên đã được sử dụng.';
        if ($m = valid_password($pw)) $errors['mat_khau'] = $m;
        if ($pw !== $pw2) $errors['mat_khau2'] = 'Mật khẩu nhập lại không trùng khớp.';
        if (!$errors) {
            q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, vai_tro, trang_thai) VALUES (?,?,'sinh_vien','cho_xac_minh')", [$ma, password_hash($pw, PASSWORD_DEFAULT)]);
            $id = (int)db()->lastInsertId();
            session_regenerate_id(true); $_SESSION['reg_uid'] = $id;
            log_action('Đăng ký tài khoản', $ma, $id);
            redirect('dang-ky.php?buoc=2');
        }
        $buoc = 1;
    } elseif ($act === 'buoc2' && $ru) {
        $ho = post('ho_ten'); $em = mb_strtolower(post('email')); $lop = post('lop'); $khoa = (int)post('khoa_id'); $sdt = post('so_dien_thoai');
        if (mb_strlen($ho) < 2 || mb_strlen($ho) > 120) $errors['ho_ten'] = 'Vui lòng nhập họ tên đầy đủ.';
        if (!filter_var($em, FILTER_VALIDATE_EMAIL) || mb_strlen($em) > 150) $errors['email'] = 'Email không hợp lệ.';
        elseif (fetch_val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$em, $ru['id']])) $errors['email'] = 'Email này đã được sử dụng.';
        if ($lop === '' || mb_strlen($lop) > 40) $errors['lop'] = 'Vui lòng nhập lớp.';
        if (!fetch_val('SELECT 1 FROM khoa WHERE id = ?', [$khoa])) $errors['khoa_id'] = 'Vui lòng chọn khoa.';
        if (!preg_match('/^(0|\+84)\d{9,10}$/', $sdt)) $errors['so_dien_thoai'] = 'Số điện thoại không hợp lệ.';
        if (!$errors) {
            q('UPDATE users SET ho_ten=?, email=?, lop=?, khoa_id=?, so_dien_thoai=? WHERE id=?', [$ho, $em, $lop, $khoa, $sdt, $ru['id']]);
            send_verification_mail(fetch_one('SELECT * FROM users WHERE id = ?', [$ru['id']]));
            redirect('dang-ky.php?buoc=3');
        }
        $buoc = 2;
    } elseif ($act === 'gui_lai' && $ru && $ru['email']) {
        $last = fetch_val('SELECT MAX(created_at) FROM email_verifications WHERE user_id = ?', [$ru['id']]);
        if ($last && time() - strtotime($last) < 60) flash('err', 'Vui lòng đợi 1 phút trước khi gửi lại email.');
        else { send_verification_mail($ru); flash('ok', 'Đã gửi lại email xác minh.'); }
        redirect('dang-ky.php?buoc=3');
    }
}
$page_title = 'Đăng ký tài khoản'; $nav = '';
$f = fn($k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › Đăng ký tài khoản sinh viên</div>
<div class="auth">
  <aside class="side">
    <h2>Đăng ký tài khoản sinh viên</h2>
    <p class="muted">Chỉ dành cho sinh viên. Giảng viên, cán bộ coi thi, Trưởng khoa và Admin dùng tài khoản nội bộ do trường cấp.</p>
    <ul class="steps">
      <?php foreach ([1 => 'Bước 1: Tạo tài khoản', 2 => 'Bước 2: Hoàn thiện hồ sơ', 3 => 'Bước 3: Xác minh email'] as $i => $t): ?>
        <li class="<?= $i < $buoc ? 'done' : ($i === $buoc ? 'now' : '') ?>"><?= $i < $buoc ? '✔' : ($i === $buoc ? '●' : '○') ?> <?= e($t) ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="muted small">Tài khoản chỉ được kích hoạt sau khi xác minh email.</p>
  </aside>
  <section class="main">
  <?php if ($buoc === 1): ?>
    <h2>Bước 1/3 – Tạo tài khoản</h2>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="buoc1">
      <label>Mã số sinh viên *</label><input type="text" name="ma_dinh_danh" value="<?= old('ma_dinh_danh') ?>" placeholder="Nhập mã số sinh viên (dùng làm tên đăng nhập)" required><?= $f('ma_dinh_danh') ?>
      <label>Mật khẩu *</label><div class="pw"><input type="password" name="mat_khau" required><button type="button" data-toggle-pw>Hiện</button></div><?= $f('mat_khau') ?>
      <label>Xác nhận mật khẩu *</label><div class="pw"><input type="password" name="mat_khau2" required><button type="button" data-toggle-pw>Hiện</button></div><?= $f('mat_khau2') ?>
      <div class="hint">Mật khẩu tối thiểu 8 ký tự, gồm cả chữ và số.</div>
      <p style="margin-top:20px"><button class="btn btn-primary btn-block">Tạo tài khoản</button></p>
      <p class="center small">Đã có tài khoản? <a href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a></p>
    </form>
  <?php elseif ($buoc === 2): ?>
    <h2>Bước 2/3 – Hoàn thiện hồ sơ</h2>
    <p class="small" style="color:var(--green)">Tài khoản: <b><?= e($ru['ma_dinh_danh']) ?></b> · Vai trò: Sinh viên</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="buoc2">
      <div class="row2">
        <div><label>MSSV (đã khóa)</label><input type="text" value="<?= e($ru['ma_dinh_danh']) ?>" readonly></div>
        <div><label>Họ và tên *</label><input type="text" name="ho_ten" value="<?= old('ho_ten', $ru['ho_ten']) ?>" placeholder="Nhập họ và tên đầy đủ"><?= $f('ho_ten') ?></div>
        <div><label>Lớp *</label><input type="text" name="lop" value="<?= old('lop', (string)$ru['lop']) ?>" placeholder="Ví dụ: CNTT47B"><?= $f('lop') ?></div>
        <div><label>Khoa *</label><?= select_html('khoa_id', opts_from_rows(khoa_options()), $_POST['khoa_id'] ?? $ru['khoa_id'], 'Chọn khoa') ?><?= $f('khoa_id') ?></div>
        <div><label>Số điện thoại *</label><input type="text" name="so_dien_thoai" value="<?= old('so_dien_thoai', (string)$ru['so_dien_thoai']) ?>" placeholder="Nhập số điện thoại"><?= $f('so_dien_thoai') ?></div>
        <div><label>Email *</label><input type="email" name="email" value="<?= old('email', (string)$ru['email']) ?>" placeholder="Email nhận thư xác minh"><?= $f('email') ?></div>
      </div>
      <div class="hint" style="margin-top:12px">Hệ thống gửi email xác minh đến địa chỉ vừa nhập.</div>
      <p style="margin-top:20px"><button class="btn btn-primary btn-block">Tiếp tục · Gửi email xác minh</button></p>
    </form>
  <?php else: ?>
    <h2>Bước 3/3 – Kiểm tra email của bạn</h2>
    <?= render_dev_mail() ?>
    <div class="center" style="font-size:44px;color:var(--purple)">✉</div>
    <p class="center">Chúng tôi đã gửi liên kết xác minh đến:<br><b style="color:var(--purple)"><?= e($ru['email']) ?></b></p>
    <p class="center" style="color:var(--orange)">Trạng thái: Chưa kích hoạt – chưa thể đăng nhập cho đến khi bấm liên kết trong email.</p>
    <p class="center muted small">Chưa thấy email? Hãy kiểm tra thư rác hoặc thư quảng cáo.</p>
    <form method="post" class="center"><?= csrf_field() ?><input type="hidden" name="act" value="gui_lai"><button class="btn btn-primary">Gửi lại email xác minh</button></form>
    <p class="center"><a href="<?= e(url('dang-ky.php?buoc=2')) ?>">‹ Quay lại chỉnh sửa email</a></p>
  <?php endif; ?>
  </section>
</div>
<?php require ROOT . '/app/views/footer.php';
