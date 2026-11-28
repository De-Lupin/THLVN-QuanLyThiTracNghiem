<?php
require_once __DIR__ . '/../../app/bootstrap.php'; $me = require_role('admin');

function active_admins(): int { return (int)fetch_val("SELECT COUNT(*) FROM users WHERE vai_tro = 'admin' AND trang_thai = 'hoat_dong'"); }

if (is_post()) {
    csrf_verify(); $act = post('act'); $id = (int)post('id');
    $t = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$t) { flash('err', 'Không tìm thấy tài khoản.'); redirect('admin/nguoi-dung.php'); }
    if ($act === 'khoa') {
        if ($t['id'] === $me['id']) flash('err', 'Không thể tự khóa tài khoản của mình.');
        elseif ($t['vai_tro'] === 'admin' && $t['trang_thai'] === 'hoat_dong' && active_admins() <= 1) flash('err', 'Không thể khóa quản trị viên cuối cùng.');
        else { q("UPDATE users SET trang_thai = 'bi_khoa' WHERE id = ?", [$id]); q('DELETE FROM remember_tokens WHERE user_id = ?', [$id]); log_action('Khóa tài khoản', $t['ma_dinh_danh']); flash('ok', 'Đã khóa tài khoản ' . $t['ma_dinh_danh'] . '.'); }
    } elseif ($act === 'mo_khoa') {
        q('UPDATE users SET trang_thai = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [$t['email_verified_at'] ? 'hoat_dong' : 'cho_xac_minh', $id]);
        log_action('Mở khóa tài khoản', $t['ma_dinh_danh']); flash('ok', 'Đã mở khóa tài khoản ' . $t['ma_dinh_danh'] . '.');
    } elseif ($act === 'luu_phan_quyen') {
        $role = post('vai_tro');
        if (!isset(VAI_TRO[$role])) { flash('err', 'Vai trò không hợp lệ.'); redirect('admin/nguoi-dung.php?chon=' . $id); }
        if ($role !== $t['vai_tro'] && $t['vai_tro'] === 'admin' && ($t['id'] === $me['id'] || active_admins() <= 1)) { flash('err', 'Không thể hạ quyền của chính mình hoặc quản trị viên cuối cùng.'); redirect('admin/nguoi-dung.php?chon=' . $id); }
        $hp = array_map('intval', (array)($_POST['hoc_phan'] ?? [])); $qy = array_map('intval', (array)($_POST['quyen'] ?? []));
        $pdo = db(); $pdo->beginTransaction();
        try {
            q('UPDATE users SET vai_tro = ? WHERE id = ?', [$role, $id]);
            q('DELETE FROM phan_cong WHERE user_id = ?', [$id]); q('DELETE FROM nguoi_dung_quyen WHERE user_id = ?', [$id]);
            foreach (array_unique($hp) as $h) q('INSERT INTO phan_cong (user_id, hoc_phan_id) SELECT ?, id FROM hoc_phan WHERE id = ?', [$id, $h]);
            foreach (array_unique($qy) as $x) q('INSERT INTO nguoi_dung_quyen (user_id, quyen_id) SELECT ?, id FROM quyen WHERE id = ?', [$id, $x]);
            log_action('Phân quyền', $t['ma_dinh_danh'] . ' → ' . VAI_TRO[$role]);
            $pdo->commit(); flash('ok', 'Đã lưu phân quyền cho ' . $t['ma_dinh_danh'] . '.');
        } catch (Throwable $ex) { $pdo->rollBack(); throw $ex; }
        redirect('admin/nguoi-dung.php?chon=' . $id);
    }
    redirect('admin/nguoi-dung.php' . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$w = []; $p = [];
if ($v = get('q')) { $w[] = '(u.ho_ten LIKE ? OR u.ma_dinh_danh LIKE ? OR u.email LIKE ?)'; array_push($p, like($v), like($v), like($v)); }
if (($v = get('vai_tro')) && isset(VAI_TRO[$v])) { $w[] = 'u.vai_tro = ?'; $p[] = $v; }
if (($v = get('trang_thai')) && isset(TRANG_THAI_USER[$v])) { $w[] = 'u.trang_thai = ?'; $p[] = $v; }
if ($v = get('khoa')) { $w[] = 'u.khoa_id = ?'; $p[] = (int)$v; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$pg = paginate((int)fetch_val("SELECT COUNT(*) FROM users u $where", $p));
$rows = fetch_all("SELECT u.*, k.ten AS khoa FROM users u LEFT JOIN khoa k ON k.id = u.khoa_id $where ORDER BY u.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);

$sel = ($c = (int)get('chon')) ? fetch_one('SELECT * FROM users WHERE id = ?', [$c]) : null;
if ($sel) {
    $selHp = array_column(fetch_all('SELECT hoc_phan_id FROM phan_cong WHERE user_id = ?', [$sel['id']]), 'hoc_phan_id');
    $selQ = array_column(fetch_all('SELECT quyen_id FROM nguoi_dung_quyen WHERE user_id = ?', [$sel['id']]), 'quyen_id');
    $allHp = fetch_all('SELECT id, ma, ten FROM hoc_phan ORDER BY ten'); $allQ = fetch_all('SELECT id, ten FROM quyen ORDER BY id');
}
$apage = 'users'; $atitle = 'Quản lý người dùng & phân quyền'; $asub = 'Danh sách toàn bộ tài khoản: sinh viên, giảng viên, cán bộ coi thi, Trưởng khoa, Admin';
$atools = '<a class="btn btn-primary" href="' . e(url('admin/nguoi-dung-form.php')) . '">Thêm tài khoản nội bộ</a>';
require ROOT . '/app/views/admin/_top.php'; ?>
<form class="panel filters" method="get">
  <input type="text" name="q" class="grow" placeholder="Nhập họ tên, MSSV hoặc mã cán bộ..." value="<?= old('q') ?>">
  <?= select_html('vai_tro', VAI_TRO, get('vai_tro'), 'Tất cả vai trò') ?>
  <?= select_html('trang_thai', TRANG_THAI_USER, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <?= select_html('khoa', opts_from_rows(khoa_options()), get('khoa'), 'Tất cả khoa') ?>
  <button class="btn btn-dark">Lọc</button>
</form>
<div class="panel"><div class="tbl-wrap">
<?php if ($rows): ?>
<table class="tbl"><thead><tr><th>Mã / MSSV</th><th>Họ tên & email</th><th>Vai trò</th><th>Khoa / Đơn vị</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($rows as $u): $col = ['hoat_dong' => 'green', 'cho_xac_minh' => 'orange', 'bi_khoa' => 'red'][$u['trang_thai']]; ?>
<tr><td><?= e($u['ma_dinh_danh']) ?></td><td><b><?= e($u['ho_ten'] ?: '(chưa có họ tên)') ?></b><br><span class="muted small"><?= e($u['email']) ?></span></td>
<td><?= e(VAI_TRO[$u['vai_tro']]) ?></td><td><?= e($u['khoa']) ?></td><td><?= badge(TRANG_THAI_USER[$u['trang_thai']], $col) ?></td>
<td class="act"><a href="<?= e(url('admin/nguoi-dung-form.php?id=' . $u['id'])) ?>">Sửa</a><a href="<?= e(url('admin/nguoi-dung.php' . qs(['chon' => $u['id']]) . '#phan-quyen')) ?>">Phân quyền</a>
<form method="post" data-confirm="<?= $u['trang_thai'] === 'bi_khoa' ? 'Mở khóa' : 'Khóa' ?> tài khoản <?= e($u['ma_dinh_danh']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="act" value="<?= $u['trang_thai'] === 'bi_khoa' ? 'mo_khoa' : 'khoa' ?>">
<button class="link-btn <?= $u['trang_thai'] === 'bi_khoa' ? '' : 'danger' ?>"><?= $u['trang_thai'] === 'bi_khoa' ? 'Mở khóa' : 'Khóa' ?></button></form></td></tr>
<?php endforeach; ?></tbody></table>
<?php else: ?><div class="empty">Không có tài khoản nào phù hợp.</div><?php endif; ?>
</div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'tài khoản')) ?></span><?= pager_html($pg) ?></div></div>

<div class="panel" id="phan-quyen">
<?php if (!$sel): ?><h3>Phân quyền tài khoản</h3><p class="muted">Chọn “Phân quyền” ở một dòng trong bảng để gán vai trò, học phần phụ trách và quyền chức năng.</p>
<?php else: ?>
<h3>Phân quyền tài khoản đang chọn: <?= e($sel['ma_dinh_danh']) ?> – <?= e($sel['ho_ten']) ?></h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="luu_phan_quyen"><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
  <div class="row2"><div><label>Vai trò</label><?= select_html('vai_tro', VAI_TRO, $sel['vai_tro']) ?></div></div>
  <label>Học phần được phân công <span class="muted small">(phạm vi ngân hàng câu hỏi và kỳ thi của giảng viên)</span></label>
  <div class="cbox"><?php foreach ($allHp as $h): ?><label class="check"><input type="checkbox" name="hoc_phan[]" value="<?= (int)$h['id'] ?>" <?= in_array($h['id'], $selHp) ? 'checked' : '' ?>> <?= e($h['ten']) ?> <span class="muted small">(<?= e($h['ma']) ?>)</span></label><?php endforeach; ?></div>
  <label>Quyền chức năng</label>
  <div class="cbox"><?php foreach ($allQ as $x): ?><label class="check"><input type="checkbox" name="quyen[]" value="<?= (int)$x['id'] ?>" <?= in_array($x['id'], $selQ) ? 'checked' : '' ?>> <?= e($x['ten']) ?></label><?php endforeach; ?></div>
  <p class="hint">Mọi thay đổi phân quyền được ghi vào Nhật ký hoạt động.</p>
  <div class="right"><a class="btn" href="<?= e(url('admin/nguoi-dung.php')) ?>">Hủy</a> <button class="btn btn-primary">Lưu phân quyền</button></div>
</form>
<?php endif; ?></div>
<?php require ROOT . '/app/views/admin/_bottom.php';
