<?php
// SCR-004: Quên mật khẩu. Hai nút trên cùng một trang:
//   (1) "Gửi mã xác nhận": nhập Email hoặc MSSV -> hệ thống gửi mã 6 số về email của tài khoản (hiệu lực 10 phút)
//   (2) "Xác nhận": nhập mã -> đúng thì chuyển sang trang đặt lại mật khẩu (dat-lai-mat-khau.php)
require __DIR__ . '/../app/bootstrap.php';
if ($cu = current_user()) redirect(home_for($cu));

const SO_LAN_THU_TOI_DA = 5;     // nhập sai mã quá số lần này thì phải xin mã mới
$loi = '';
$thongBao = '';

/** Tìm tài khoản theo email hoặc mã định danh (MSSV / mã cán bộ). */
function tim_tai_khoan(string $nhap): ?array
{
    return fetch_one('SELECT * FROM users WHERE ma_dinh_danh = ? OR email = ?', [$nhap, mb_strtolower($nhap)]);
}
/** Che bớt email: abcdef@gmail.com -> a*****@gmail.com */
function che_email(string $email): string
{
    [$ten, $mien] = explode('@', $email, 2) + ['', ''];
    return mb_substr($ten, 0, 1) . str_repeat('*', max(2, mb_strlen($ten) - 1)) . '@' . $mien;
}

if (is_post()) {
    csrf_verify();
    $nhap = post('dinh_danh');
    $user = $nhap !== '' ? tim_tai_khoan($nhap) : null;

    // ===== Bấm "Gửi mã xác nhận" =====
    if (post('act') === 'gui_ma') {
        if ($nhap === '')                                    $loi = 'Vui lòng nhập Email hoặc MSSV.';
        elseif (!$user)                                      { if (REVEAL_EMAIL_EXISTS) $loi = 'Không tìm thấy tài khoản với thông tin này.'; else $thongBao = 'Nếu tài khoản tồn tại, mã xác nhận đã được gửi tới email đăng ký.'; }
        elseif ($user['trang_thai'] === 'bi_khoa')           $loi = 'Tài khoản đã bị khóa. Vui lòng liên hệ khoa hoặc quản trị viên.';
        elseif (!$user['email'])                             $loi = 'Tài khoản chưa có email. Vui lòng liên hệ khoa để được cấp lại mật khẩu.';
        else {
            $cuoi = fetch_one('SELECT created_at, so_lan_thu FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user['id']]);
            $lanCuoi = $cuoi['created_at'] ?? null;
            $daBiKhoa = $cuoi && (int)$cuoi['so_lan_thu'] >= SO_LAN_THU_TOI_DA;     // mã cũ đã bị vô hiệu do nhập sai: cho xin mã mới ngay
            if ($lanCuoi && !$daBiKhoa && time() - strtotime($lanCuoi) < 60) {
                $loi = 'Vui lòng đợi 1 phút trước khi yêu cầu mã mới.';
            } else {
                $ma = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);                          // mã 6 chữ số
                q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);   // mã cũ hết tác dụng
                q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 10 MINUTE))', [$user['id'], password_hash($ma, PASSWORD_DEFAULT)]);
                send_mail($user['email'], 'Mã xác nhận đặt lại mật khẩu – ĐH Quy Nhơn',
                    "Xin chào {$user['ho_ten']},\n\nMã xác nhận của bạn là: $ma\nMã có hiệu lực trong 10 phút. Nếu bạn không yêu cầu, hãy bỏ qua thư này.", "Mã xác nhận: $ma");
                log_action('Yêu cầu mã khôi phục mật khẩu', $user['ma_dinh_danh'], (int)$user['id']);
                $thongBao = 'Mã xác nhận đã được gửi tới ' . che_email($user['email']) . ' (hiệu lực 10 phút).';
            }
        }

    // ===== Bấm "Xác nhận" =====
    } elseif (post('act') === 'xac_nhan') {
        $ma = preg_replace('/\D/', '', post('ma_xac_nhan'));
        $loiChung = 'Mã xác nhận không đúng hoặc đã hết hạn.';
        $the = $user ? fetch_one('SELECT * FROM password_resets WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [$user['id']]) : null;

        if (strlen($ma) !== 6 || !$the)                       $loi = $loiChung;
        elseif ($the['so_lan_thu'] >= SO_LAN_THU_TOI_DA)      $loi = 'Bạn đã nhập sai quá nhiều lần. Hãy bấm “Gửi mã xác nhận” để nhận mã mới.';
        elseif (!password_verify($ma, $the['token_hash'])) {
            q('UPDATE password_resets SET so_lan_thu = so_lan_thu + 1 WHERE id = ?', [$the['id']]);
            if ((int)$the['so_lan_thu'] + 1 >= SO_LAN_THU_TOI_DA) {
                q('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$the['id']]);          // vô hiệu hóa mã
                $loi = 'Bạn đã nhập sai ' . SO_LAN_THU_TOI_DA . ' lần, mã xác nhận đã bị vô hiệu. Hãy bấm “Gửi mã xác nhận” để nhận mã mới.';
            } else {
                $loi = $loiChung;
            }
        } else {
            q('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$the['id']]);                       // mã chỉ dùng 1 lần
            session_regenerate_id(true);
            $_SESSION['dat_lai_uid'] = (int)$user['id'];                                                     // cho phép đặt mật khẩu mới trong 10 phút
            $_SESSION['dat_lai_het_han'] = time() + 600;
            redirect('dat-lai-mat-khau.php');
        }
    }
}

$page_title = 'Quên mật khẩu';
require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › <a href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập</a> › Quên mật khẩu</div>
<div class="narrow wide card">
  <h2>Quên mật khẩu</h2>
  <?= $loi ? '<div class="alert alert-err">' . e($loi) . '</div>' : '' ?>
  <?= $thongBao ? '<div class="alert alert-ok">' . e($thongBao) . '</div>' : '' ?>
  <?= render_dev_mail() ?>

  <form method="post">
    <?= csrf_field() ?>
    <button name="act" value="xac_nhan" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">Xác nhận</button><!-- nút mặc định khi nhấn Enter -->
    <label>Nhập Email hoặc MSSV *</label>
    <input type="text" name="dinh_danh" value="<?= old('dinh_danh') ?>" placeholder="Email hoặc mã số sinh viên / mã cán bộ" required>
    <p class="right-act" style="margin:10px 0 0"><button class="btn btn-sm" name="act" value="gui_ma" formnovalidate>Gửi mã xác nhận</button></p>

    <label style="margin-top:18px">Mã xác nhận</label>
    <input type="text" name="ma_xac_nhan" inputmode="numeric" maxlength="6" placeholder="Nhập mã 6 số trong email" autocomplete="off">
    <p style="margin:10px 0 0"><button class="btn btn-primary" name="act" value="xac_nhan">Xác nhận</button></p>
  </form>
  <p class="center"><a href="<?= e(url('dang-nhap.php')) ?>">‹ Quay lại đăng nhập</a></p>
</div>
<?php require ROOT . '/app/views/footer.php';
