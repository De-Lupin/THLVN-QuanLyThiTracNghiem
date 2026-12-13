<?php
// SCR-007: Quản lý người dùng & phân quyền — danh sách, lọc, khóa/mở khóa, phân quyền.
// Admin quản lý tất cả; Trưởng khoa chỉ quản lý sinh viên / giảng viên / cán bộ thuộc khoa mình.
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

// Các vai trò được phép gán: Admin = tất cả; Trưởng khoa = sinh viên, giảng viên, cán bộ coi thi
$vaiTroDuocGan = $laAdmin ? VAI_TRO : array_intersect_key(VAI_TRO, array_flip(VAI_TRO_TK_QUAN_LY));

/** Số quản trị viên đang hoạt động (để không khóa/hạ quyền người cuối cùng). */
function so_admin_hoat_dong(): int
{
    return (int)fetch_val("SELECT COUNT(*) FROM users WHERE vai_tro = 'admin' AND trang_thai = 'hoat_dong'");
}

// ================= XỬ LÝ CÁC NÚT BẤM (POST) =================
if (is_post()) {
    csrf_verify();
    $hanhDong = post('act');
    $id = (int)post('id');
    $dich = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);      // tài khoản bị tác động
    if (!$dich || !duoc_quan_ly_tai_khoan($dich, $laAdmin, $khoaTK)) {
        flash('err', 'Không tìm thấy tài khoản hoặc bạn không có quyền thao tác trên tài khoản này.');
        redirect('admin/nguoi-dung.php');
    }

    // ----- Khóa tài khoản -----
    if ($hanhDong === 'khoa') {
        if ((int)$dich['id'] === (int)$me['id']) {
            flash('err', 'Không thể tự khóa tài khoản của mình.');
        } elseif ($dich['vai_tro'] === 'admin' && $dich['trang_thai'] === 'hoat_dong' && so_admin_hoat_dong() <= 1) {
            flash('err', 'Không thể khóa quản trị viên cuối cùng.');
        } else {
            q("UPDATE users SET trang_thai = 'bi_khoa' WHERE id = ?", [$id]);
            q('DELETE FROM remember_tokens WHERE user_id = ?', [$id]);          // buộc đăng xuất mọi thiết bị
            log_action('Khóa tài khoản', (string)$dich['ma_dinh_danh']);
            flash('ok', 'Đã khóa tài khoản ' . $dich['ma_dinh_danh'] . '.');
        }

    // ----- Mở khóa tài khoản -----
    } elseif ($hanhDong === 'mo_khoa') {
        q("UPDATE users SET trang_thai = 'hoat_dong', failed_attempts = 0, locked_until = NULL WHERE id = ?", [$id]);
        log_action('Mở khóa tài khoản', (string)$dich['ma_dinh_danh']);
        flash('ok', 'Đã mở khóa tài khoản ' . $dich['ma_dinh_danh'] . '.');

    // ----- Lưu phân quyền: vai trò + học phần phụ trách + quyền chức năng -----
    } elseif ($hanhDong === 'luu_phan_quyen') {
        $vaiTroMoi = post('vai_tro');
        $dsHocPhan = array_values(array_unique(array_map('intval', (array)($_POST['hoc_phan'] ?? []))));
        $dsQuyen   = array_values(array_unique(array_map('intval', (array)($_POST['quyen'] ?? []))));

        if ($khoaTK !== null) {                           // Trưởng khoa chỉ được chọn học phần thuộc khoa mình
            $hocPhanCuaKhoa = array_column(fetch_all('SELECT id FROM hoc_phan WHERE khoa_id = ?', [$khoaTK]), 'id');
            $dsHocPhan = array_values(array_intersect($dsHocPhan, array_map('intval', $hocPhanCuaKhoa)));
        }

        if (!isset($vaiTroDuocGan[$vaiTroMoi])) {
            flash('err', 'Vai trò không hợp lệ.');
        } elseif ($vaiTroMoi !== $dich['vai_tro'] && $dich['vai_tro'] === 'admin' && ((int)$dich['id'] === (int)$me['id'] || so_admin_hoat_dong() <= 1)) {
            flash('err', 'Không thể hạ quyền của chính mình hoặc quản trị viên cuối cùng.');
        } else {
            $pdo = db();
            $pdo->beginTransaction();                    // gộp nhiều lệnh: hoặc lưu hết, hoặc không lưu gì
            try {
                q('UPDATE users SET vai_tro = ? WHERE id = ?', [$vaiTroMoi, $id]);
                q('DELETE FROM phan_cong WHERE user_id = ?', [$id]);
                q('DELETE FROM nguoi_dung_quyen WHERE user_id = ?', [$id]);
                foreach ($dsHocPhan as $hp) {
                    q('INSERT INTO phan_cong (user_id, hoc_phan_id) SELECT ?, id FROM hoc_phan WHERE id = ?', [$id, $hp]);
                }
                foreach ($dsQuyen as $qy) {
                    q('INSERT INTO nguoi_dung_quyen (user_id, quyen_id) SELECT ?, id FROM quyen WHERE id = ?', [$id, $qy]);
                }
                $pdo->commit();
                log_action('Phân quyền', $dich['ma_dinh_danh'] . ' → ' . (VAI_TRO[$vaiTroMoi] ?? $vaiTroMoi));
                flash('ok', 'Đã lưu phân quyền cho ' . $dich['ma_dinh_danh'] . '.');
            } catch (Throwable $loi) {
                $pdo->rollBack();
                throw $loi;
            }
        }
        redirect('admin/nguoi-dung.php?chon=' . $id);
    }

    $queryStr = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    redirect('admin/nguoi-dung.php' . $queryStr);
}

// ================= DANH SÁCH + BỘ LỌC =================
$loc = new BoLoc();
if ($khoaTK !== null) {                                   // Trưởng khoa: chỉ thấy tài khoản cùng khoa, không thấy Admin / Trưởng khoa
    $loc->them('u.khoa_id = ?', (string)$khoaTK);
    $loc->themCoDinh("u.vai_tro IN ('sinh_vien','giang_vien','can_bo')");
}
$loc->timKiem('(u.ho_ten LIKE ? OR u.ma_dinh_danh LIKE ? OR u.email LIKE ?)', get('q'), 3);
$loc->them('u.vai_tro = ?', get('vai_tro'));
$loc->them('u.trang_thai = ?', get('trang_thai'));
if ($laAdmin) {
    $loc->them('u.khoa_id = ?', get('khoa'));
}
$loc->them('u.phai_doi_mat_khau = ?', get('doi_mk'));

$pg = paginate((int)fetch_val('SELECT COUNT(*) FROM users u ' . $loc->where(), $loc->thamSo));
$dsUser = fetch_all(
    "SELECT u.*, k.ten AS khoa FROM users u LEFT JOIN khoa k ON k.id = u.khoa_id "
    . $loc->where()
    . " ORDER BY u.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}",
    $loc->thamSo
);

// ================= KHUNG PHÂN QUYỀN (khi bấm "Phân quyền" ở một dòng) =================
$chon = ($idChon = (int)get('chon')) ? fetch_one('SELECT * FROM users WHERE id = ?', [$idChon]) : null;
if ($chon && !duoc_quan_ly_tai_khoan($chon, $laAdmin, $khoaTK)) {
    $chon = null;
}
$hocPhanDaGan = [];
$quyenDaGan = [];
$tatCaHocPhan = [];
$tatCaQuyen = [];
if ($chon) {
    $hocPhanDaGan = array_map('intval', array_column(fetch_all('SELECT hoc_phan_id FROM phan_cong WHERE user_id = ?', [$chon['id']]), 'hoc_phan_id'));
    $quyenDaGan   = array_map('intval', array_column(fetch_all('SELECT quyen_id FROM nguoi_dung_quyen WHERE user_id = ?', [$chon['id']]), 'quyen_id'));
    $tatCaHocPhan = fetch_all(
        'SELECT id, ma, ten FROM hoc_phan' . ($khoaTK !== null ? ' WHERE khoa_id = ?' : '') . ' ORDER BY ten',
        $khoaTK !== null ? [$khoaTK] : []
    );
    $tatCaQuyen   = fetch_all('SELECT id, ten FROM quyen ORDER BY id');
}

$mauTrangThai = [
    'hoat_dong'    => 'green',
    'bi_khoa'      => 'red',
    'cho_xac_minh' => 'amber',
];

$apage = 'users';
$atitle = 'Quản lý người dùng & phân quyền';
$asub = 'Danh sách toàn bộ tài khoản: sinh viên, giảng viên, cán bộ coi thi, Trưởng khoa, Admin';
$atools = '<a class="btn btn-primary" href="' . e(url('admin/nguoi-dung-form.php')) . '">Thêm tài khoản nội bộ</a>';
require ROOT . '/app/views/admin_top.php'; ?>

<!-- Bộ lọc -->
<form class="panel filters" method="get">
  <input type="text" name="q" class="grow" placeholder="Nhập họ tên, MSSV hoặc mã cán bộ..." value="<?= old('q') ?>">
  <?= select_html('vai_tro', $vaiTroDuocGan, get('vai_tro'), 'Tất cả vai trò') ?>
  <?= select_html('trang_thai', TRANG_THAI_USER, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <?= select_html('doi_mk', ['1' => 'Chưa đổi mật khẩu mặc định'], get('doi_mk'), 'Mật khẩu: Tất cả') ?>
  <?php if ($laAdmin): ?><?= select_html('khoa', opts_from_rows(khoa_options()), get('khoa'), 'Tất cả khoa') ?><?php endif; ?>
  <button class="btn btn-dark">Lọc</button>
</form>

<!-- Bảng danh sách -->
<div class="panel">
  <div class="tbl-wrap">
  <?php if ($dsUser): ?>
    <table class="tbl">
      <thead><tr><th>Mã / MSSV</th><th>Họ tên & email</th><th>Vai trò</th><th>Khoa / Đơn vị</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($dsUser as $u):
          $trangThai = (string)($u['trang_thai'] ?? '');
          $nhanTrangThai = (string)(TRANG_THAI_USER[$trangThai] ?? ($trangThai !== '' ? $trangThai : 'Không rõ'));
          $mauTT = $mauTrangThai[$trangThai] ?? 'gray';
          $dangKhoa = $trangThai === 'bi_khoa';
          $vaiTro = (string)($u['vai_tro'] ?? '');
          $nhanVaiTro = (string)(VAI_TRO[$vaiTro] ?? $vaiTro);
          $phaiDoiMk = !empty($u['phai_doi_mat_khau']);
      ?>
        <tr>
          <td><?= e((string)($u['ma_dinh_danh'] ?? '')) ?></td>
          <td><b><?= e((string)($u['ho_ten'] ?: '(chưa có họ tên)')) ?></b><br><span class="muted small"><?= e((string)($u['email'] ?? '')) ?></span></td>
          <td><?= e($nhanVaiTro) ?></td>
          <td><?= e((string)($u['khoa'] ?? '')) ?></td>
          <td><?= badge($nhanTrangThai, $mauTT) ?><?= $phaiDoiMk ? '<br><span class="muted small">Chưa đổi mật khẩu</span>' : '' ?></td>
          <td class="act">
            <a href="<?= e(url('admin/nguoi-dung-form.php?id=' . (int)$u['id'])) ?>">Sửa</a>
            <a href="<?= e(url('admin/nguoi-dung.php' . qs(['chon' => (int)$u['id']]) . '#phan-quyen')) ?>">Phân quyền</a>
            <form method="post" data-confirm="<?= $dangKhoa ? 'Mở khóa' : 'Khóa' ?> tài khoản <?= e((string)($u['ma_dinh_danh'] ?? '')) ?>?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <input type="hidden" name="act" value="<?= $dangKhoa ? 'mo_khoa' : 'khoa' ?>">
              <button class="link-btn <?= $dangKhoa ? '' : 'danger' ?>"><?= $dangKhoa ? 'Mở khóa' : 'Khóa' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?><div class="empty">Không có tài khoản nào phù hợp.</div><?php endif; ?>
  </div>
  <div class="bar"><span class="muted small"><?= e(pager_info($pg, 'tài khoản')) ?></span><?= pager_html($pg) ?></div>
</div>

<!-- Khung phân quyền -->
<div class="panel" id="phan-quyen">
<?php if (!$chon): ?>
  <h3>Phân quyền tài khoản</h3>
  <p class="muted">Chọn “Phân quyền” ở một dòng trong bảng để gán vai trò, học phần phụ trách và quyền chức năng.</p>
<?php else: ?>
  <h3>Phân quyền tài khoản đang chọn: <?= e((string)($chon['ma_dinh_danh'] ?? '')) ?> – <?= e((string)($chon['ho_ten'] ?? '')) ?></h3>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="act" value="luu_phan_quyen"><input type="hidden" name="id" value="<?= (int)$chon['id'] ?>">
    <div class="row2"><div><label>Vai trò</label><?= select_html('vai_tro', $vaiTroDuocGan, (string)($chon['vai_tro'] ?? '')) ?></div></div>

    <label>Học phần được phân công <span class="muted small">(phạm vi ngân hàng câu hỏi và kỳ thi của giảng viên)</span></label>
    <div class="cbox">
      <?php foreach ($tatCaHocPhan as $hp): ?>
        <label class="check"><input type="checkbox" name="hoc_phan[]" value="<?= (int)$hp['id'] ?>" <?= in_array((int)$hp['id'], $hocPhanDaGan, true) ? 'checked' : '' ?>>
          <?= e((string)($hp['ten'] ?? '')) ?> <span class="muted small">(<?= e((string)($hp['ma'] ?? '')) ?>)</span></label>
      <?php endforeach; ?>
    </div>

    <label>Quyền chức năng</label>
    <div class="cbox">
      <?php foreach ($tatCaQuyen as $qy): ?>
        <label class="check"><input type="checkbox" name="quyen[]" value="<?= (int)$qy['id'] ?>" <?= in_array((int)$qy['id'], $quyenDaGan, true) ? 'checked' : '' ?>> <?= e((string)($qy['ten'] ?? '')) ?></label>
      <?php endforeach; ?>
    </div>

    <p class="hint">Mọi thay đổi phân quyền được ghi vào Nhật ký hoạt động.</p>
    <div class="right"><a class="btn" href="<?= e(url('admin/nguoi-dung.php')) ?>">Hủy</a> <button class="btn btn-primary">Lưu phân quyền</button></div>
  </form>
<?php endif; ?>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';