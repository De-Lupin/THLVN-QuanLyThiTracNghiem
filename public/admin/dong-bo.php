<?php
require_once __DIR__ . '/../../app/bootstrap.php'; $me = require_role('admin');

const SYNC_TYPES = [
    'sinh_vien'    => ['Sinh viên',                ['ma_dinh_danh', 'ho_ten', 'email', 'lop', 'khoa', 'so_dien_thoai']],
    'giang_vien'   => ['Giảng viên & cán bộ',      ['ma_dinh_danh', 'ho_ten', 'email', 'khoa', 'vai_tro']],
    'hoc_phan'     => ['Học phần',                 ['ma', 'ten', 'khoa']],
    'lop_hoc_phan' => ['Lớp học phần & danh sách lớp', ['ma', 'ten', 'ma_hoc_phan', 'ma_giang_vien']],
];
$DIR = ROOT . '/storage/sync';

/** Đọc CSV (UTF-8, có/không BOM). Trả về [rows, lỗi-cấu-trúc]. */
function sync_read_csv(string $path, array $cols): array {
    $f = fopen($path, 'r'); if (!$f) return [[], 'Không đọc được tệp.'];
    $head = fgetcsv($f); if (!$head) return [[], 'Tệp rỗng.'];
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$head[0]);
    $head = array_map(fn($h) => mb_strtolower(trim((string)$h)), $head);
    $miss = array_diff($cols, $head); if ($miss) return [[], 'Thiếu cột: ' . implode(', ', $miss)];
    $rows = []; $ln = 1;
    while (($r = fgetcsv($f)) !== false) { $ln++; if ($r === [null] || !array_filter($r, fn($x) => trim((string)$x) !== '')) continue;
        $a = []; foreach ($head as $i => $h) $a[$h] = trim((string)($r[$i] ?? '')); $a['_ln'] = $ln; $rows[] = $a; }
    fclose($f); return [$rows, null];
}
function sync_khoa(string $ten, bool $apply): ?int {
    if ($ten === '') return null;
    $id = fetch_val('SELECT id FROM khoa WHERE LOWER(ten) = LOWER(?)', [$ten]);
    if ($id) return (int)$id;
    if (!$apply) return null;
    q('INSERT INTO khoa (ten) VALUES (?)', [$ten]); return (int)db()->lastInsertId();
}
/** Xử lý một loại dữ liệu. $apply=false: chỉ đếm (xem trước). */
function sync_process(string $type, array $rows, bool $apply): array {
    $r = ['them' => 0, 'capnhat' => 0, 'loi' => []]; $seen = [];
    foreach ($rows as $x) {
        $ln = $x['_ln']; $err = function (string $m) use (&$r, $ln, $x, $type) { $r['loi'][] = [SYNC_TYPES[$type][0], $ln, $x['ma_dinh_danh'] ?? $x['ma'] ?? '', $m]; };
        $key = $x['ma_dinh_danh'] ?? $x['ma'] ?? '';
        if ($key === '') { $err('Thiếu mã.'); continue; }
        if (isset($seen[$key])) { $err('Mã bị trùng trong tệp.'); continue; } $seen[$key] = 1;
        if ($type === 'sinh_vien' || $type === 'giang_vien') {
            $role = 'sinh_vien';
            if ($type === 'sinh_vien') { if (!preg_match('/^\d{8,15}$/', $key)) { $err('MSSV phải gồm 8–15 chữ số.'); continue; } }
            else { $role = $x['vai_tro']; if (!in_array($role, ['giang_vien', 'can_bo', 'truong_khoa'], true)) { $err('vai_tro phải là giang_vien, can_bo hoặc truong_khoa.'); continue; }
                   if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $key)) { $err('Mã cán bộ không hợp lệ.'); continue; } }
            $em = mb_strtolower($x['email']);
            if ($x['ho_ten'] === '') { $err('Thiếu họ tên.'); continue; }
            if (!filter_var($em, FILTER_VALIDATE_EMAIL)) { $err('Email không hợp lệ.'); continue; }
            $ex = fetch_one('SELECT * FROM users WHERE ma_dinh_danh = ?', [$key]);
            if (fetch_val('SELECT 1 FROM users WHERE email = ? AND ma_dinh_danh <> ?', [$em, $key])) { $err('Email đã thuộc tài khoản khác.'); continue; }
            if ($ex && $ex['vai_tro'] === 'admin') { $err('Không đồng bộ đè lên tài khoản Admin.'); continue; }
            if ($ex && $type === 'sinh_vien' && $ex['vai_tro'] !== 'sinh_vien') { $err('Mã trùng với tài khoản không phải sinh viên.'); continue; }
            $khoa = sync_khoa($x['khoa'] ?? '', $apply);
            if ($ex) { $r['capnhat']++; if ($apply) q('UPDATE users SET ho_ten=?, email=?, khoa_id=COALESCE(?, khoa_id), lop=COALESCE(?, lop), so_dien_thoai=COALESCE(?, so_dien_thoai)' . ($type === 'giang_vien' ? ', vai_tro=?' : '') . ' WHERE id=?',
                array_merge([$x['ho_ten'], $em, $khoa, ($x['lop'] ?? '') ?: null, ($x['so_dien_thoai'] ?? '') ?: null], $type === 'giang_vien' ? [$role] : [], [$ex['id']])); }
            else { $r['them']++; if ($apply) q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, email_verified_at) VALUES (?,?,?,?,?,?,?,?,'hoat_dong',NOW())",
                [$key, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $x['ho_ten'], $em, ($x['lop'] ?? '') ?: null, $khoa, ($x['so_dien_thoai'] ?? '') ?: null, $role]); }
        } elseif ($type === 'hoc_phan') {
            if ($x['ten'] === '') { $err('Thiếu tên học phần.'); continue; }
            $khoa = sync_khoa($x['khoa'], $apply); $ex = fetch_val('SELECT id FROM hoc_phan WHERE ma = ?', [$key]);
            if ($ex) { $r['capnhat']++; if ($apply) q('UPDATE hoc_phan SET ten=?, khoa_id=COALESCE(?, khoa_id) WHERE id=?', [$x['ten'], $khoa, $ex]); }
            else { $r['them']++; if ($apply) q('INSERT INTO hoc_phan (ma, ten, khoa_id) VALUES (?,?,?)', [$key, $x['ten'], $khoa]); }
        } else { // lop_hoc_phan
            if ($x['ten'] === '') { $err('Thiếu tên lớp.'); continue; }
            $hp = fetch_val('SELECT id FROM hoc_phan WHERE ma = ?', [$x['ma_hoc_phan']]); if (!$hp) { $err('Không tìm thấy học phần ' . $x['ma_hoc_phan'] . ' (hãy đồng bộ học phần trước).'); continue; }
            $gv = null; if ($x['ma_giang_vien'] !== '') { $gv = fetch_val("SELECT id FROM users WHERE ma_dinh_danh = ? AND vai_tro IN ('giang_vien','truong_khoa')", [$x['ma_giang_vien']]); if (!$gv) { $err('Không tìm thấy giảng viên ' . $x['ma_giang_vien'] . '.'); continue; } }
            $ex = fetch_val('SELECT id FROM lop_hoc_phan WHERE ma = ?', [$key]);
            if ($ex) { $r['capnhat']++; if ($apply) q('UPDATE lop_hoc_phan SET ten=?, hoc_phan_id=?, giang_vien_id=? WHERE id=?', [$x['ten'], $hp, $gv, $ex]); }
            else { $r['them']++; if ($apply) q('INSERT INTO lop_hoc_phan (ma, ten, hoc_phan_id, giang_vien_id) VALUES (?,?,?,?)', [$key, $x['ten'], $hp, $gv]); }
        }
    }
    return $r;
}
function sync_cleanup(array $files): void { foreach ($files as $f) if (is_string($f) && is_file($f)) @unlink($f); }

/* ---------- Xử lý thao tác ---------- */
if (get('tai_loi') === '1' && !empty($_SESSION['sync_errors'])) csv_download('loi-dong-bo-' . date('Ymd-His') . '.csv', ['Loại dữ liệu', 'Dòng', 'Mã', 'Lỗi'], $_SESSION['sync_errors']);

if (is_post()) {
    csrf_verify(); $act = post('act');
    if ($act === 'luu_lich') {
        $v = post('lich'); if (in_array($v, ['tat', 'hang_ngay', 'hang_tuan'], true)) { q('REPLACE INTO cai_dat (khoa, gia_tri) VALUES (?,?)', ['dong_bo_lich', $v]); log_action('Cấu hình lịch đồng bộ', $v); flash('ok', 'Đã lưu lịch đồng bộ.'); }
        redirect('admin/dong-bo.php');
    }
    if ($act === 'huy') { sync_cleanup($_SESSION['sync']['files'] ?? []); unset($_SESSION['sync'], $_SESSION['sync_preview'], $_SESSION['sync_errors']); redirect('admin/dong-bo.php'); }
    if ($act === 'xem_truoc') {
        sync_cleanup($_SESSION['sync']['files'] ?? []); unset($_SESSION['sync'], $_SESSION['sync_preview'], $_SESSION['sync_errors']);
        $types = array_values(array_intersect(array_keys(SYNC_TYPES), (array)($_POST['types'] ?? [])));
        if (!$types) { flash('err', 'Hãy chọn ít nhất một loại dữ liệu.'); redirect('admin/dong-bo.php'); }
        $token = bin2hex(random_bytes(8)); $files = []; $prev = []; $errs = [];
        foreach ($types as $t) {
            $fi = $_FILES['file_' . $t] ?? null;
            if (!$fi || $fi['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fi['tmp_name'])) { flash('err', 'Chưa chọn tệp CSV cho: ' . SYNC_TYPES[$t][0] . '.'); sync_cleanup($files); redirect('admin/dong-bo.php'); }
            if ($fi['size'] > 2 * 1024 * 1024 || strtolower(pathinfo($fi['name'], PATHINFO_EXTENSION)) !== 'csv') { flash('err', 'Tệp của ' . SYNC_TYPES[$t][0] . ' phải là .csv, tối đa 2 MB.'); sync_cleanup($files); redirect('admin/dong-bo.php'); }
            $dest = $DIR . "/{$token}_$t.csv"; move_uploaded_file($fi['tmp_name'], $dest); $files[$t] = $dest;
        }
        foreach ($types as $t) {   // học phần trước lớp học phần, theo thứ tự khai báo
            [$rows, $e] = sync_read_csv($files[$t], SYNC_TYPES[$t][1]);
            if ($e) { $prev[$t] = ['them' => 0, 'capnhat' => 0, 'loi' => [[SYNC_TYPES[$t][0], 0, '', $e]]]; }
            else $prev[$t] = sync_process($t, $rows, false);
            foreach ($prev[$t]['loi'] as $l) $errs[] = $l;
        }
        $_SESSION['sync'] = ['token' => $token, 'files' => $files]; $_SESSION['sync_preview'] = $prev; $_SESSION['sync_errors'] = $errs;
        redirect('admin/dong-bo.php#xem-truoc');
    }
    if ($act === 'ap_dung' && !empty($_SESSION['sync']['files'])) {
        $files = $_SESSION['sync']['files']; $tong = 0; $names = []; $errTotal = 0; $pdo = db();
        try {
            $pdo->beginTransaction();
            foreach (array_keys(SYNC_TYPES) as $t) { if (!isset($files[$t])) continue;
                [$rows, $e] = sync_read_csv($files[$t], SYNC_TYPES[$t][1]); if ($e) { $errTotal++; continue; }
                $res = sync_process($t, $rows, true); $tong += $res['them'] + $res['capnhat']; $errTotal += count($res['loi']); $names[] = SYNC_TYPES[$t][0]; }
            $pdo->commit();
            q('INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua, chi_tiet) VALUES (?,?,?,?,?)', [$me['id'], implode(', ', $names) ?: '—', $tong, 'thanh_cong', $errTotal ? "$errTotal bản ghi lỗi bị bỏ qua" : null]);
            log_action('Đồng bộ dữ liệu', implode(', ', $names) . " ($tong bản ghi)"); flash('ok', "Đã áp dụng đồng bộ: $tong bản ghi" . ($errTotal ? ", bỏ qua $errTotal bản ghi lỗi." : '.'));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            q('INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua, chi_tiet) VALUES (?,?,?,?,?)', [$me['id'], implode(', ', array_keys($files)), 0, 'that_bai', mb_substr($ex->getMessage(), 0, 250)]);
            log_action('Đồng bộ dữ liệu thất bại', ''); flash('err', 'Đồng bộ thất bại, dữ liệu được giữ nguyên.');
        }
        sync_cleanup($files); unset($_SESSION['sync'], $_SESSION['sync_preview'], $_SESSION['sync_errors']); redirect('admin/dong-bo.php');
    }
    redirect('admin/dong-bo.php');
}
$last = fetch_one("SELECT * FROM dong_bo_lich_su ORDER BY id DESC LIMIT 1");
$lich = fetch_val("SELECT gia_tri FROM cai_dat WHERE khoa = 'dong_bo_lich'") ?: 'tat';
$ls = fetch_all('SELECT d.*, u.ho_ten FROM dong_bo_lich_su d LEFT JOIN users u ON u.id = d.user_id ORDER BY d.id DESC LIMIT 10');
$prev = $_SESSION['sync_preview'] ?? null;
$apage = 'sync'; $atitle = 'Đồng bộ dữ liệu'; $asub = 'Đồng bộ danh sách sinh viên, giảng viên, lớp học phần từ hệ thống đào tạo của trường';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="grid g2">
<div class="panel"><h3>Nguồn dữ liệu</h3>
  <p style="margin:4px 0">Hệ thống quản lý đào tạo – ĐH Quy Nhơn <span class="muted small">(nhập qua tệp CSV xuất từ hệ thống đào tạo)</span></p>
  <p class="small" style="color:<?= $last && $last['ket_qua'] === 'that_bai' ? 'var(--red)' : 'var(--green)' ?>">Lần đồng bộ cuối: <?= $last ? e(fmt_dt($last['created_at'])) . ' – ' . ($last['ket_qua'] === 'thanh_cong' ? 'Thành công' : 'Thất bại') : 'Chưa có' ?></p>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="act" value="xem_truoc">
    <label>Dữ liệu cần đồng bộ</label>
    <?php foreach (SYNC_TYPES as $k => [$t, $cols]): ?>
      <div style="margin:6px 0"><label class="check" style="margin:0"><input type="checkbox" name="types[]" value="<?= e($k) ?>"> <?= e($t) ?></label>
      <input type="file" name="file_<?= e($k) ?>" accept=".csv" style="margin-top:2px"><div class="hint">Cột: <?= e(implode(', ', $cols)) ?></div></div>
    <?php endforeach; ?>
    <p><button class="btn btn-primary">Xem trước thay đổi</button></p>
  </form>
  <form method="post" class="filters" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="act" value="luu_lich">
    <label style="margin:0">Lịch tự động</label><?= select_html('lich', ['tat' => 'Tắt', 'hang_ngay' => 'Hằng ngày 22:00', 'hang_tuan' => 'Hằng tuần'], $lich) ?><button class="btn btn-sm">Lưu</button></form>
  <div class="hint">Lưu ý: lịch chỉ được lưu cấu hình; chạy tự động cần cấu hình Task Scheduler/cron trên máy chủ (chưa bật trong bản này).</div>
</div>
<div class="panel" id="xem-truoc"><h3>Xem trước thay đổi (chưa áp dụng)</h3>
<?php if ($prev): ?>
  <table class="tbl"><thead><tr><th>Loại dữ liệu</th><th>Thêm mới</th><th>Cập nhật</th><th>Lỗi</th></tr></thead><tbody>
  <?php foreach ($prev as $t => $r): ?><tr><td><?= e(SYNC_TYPES[$t][0]) ?></td><td><?= $r['them'] ?></td><td><?= $r['capnhat'] ?></td><td style="color:<?= $r['loi'] ? 'var(--red)' : 'inherit' ?>"><?= count($r['loi']) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php if (!empty($_SESSION['sync_errors'])): ?><div class="alert alert-warn small"><?php foreach (array_slice($_SESSION['sync_errors'], 0, 5) as $l): ?>• <?= e($l[0]) ?> – dòng <?= (int)$l[1] ?> (<?= e($l[2]) ?>): <?= e($l[3]) ?><br><?php endforeach; ?><?= count($_SESSION['sync_errors']) > 5 ? '… và ' . (count($_SESSION['sync_errors']) - 5) . ' lỗi khác.' : '' ?></div><?php endif; ?>
  <p class="hint">Bản ghi lỗi sẽ được bỏ qua khi áp dụng. Tài khoản mới tạo có mật khẩu ngẫu nhiên; người dùng đăng nhập lần đầu bằng “Quên mật khẩu” với email trường.</p>
  <div class="filters"><?php if (!empty($_SESSION['sync_errors'])): ?><a class="btn" href="<?= e(url('admin/dong-bo.php?tai_loi=1')) ?>">Tải danh sách lỗi</a><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="huy"><button class="btn">Hủy</button></form>
    <form method="post" data-confirm="Áp dụng các thay đổi vào cơ sở dữ liệu?"><?= csrf_field() ?><input type="hidden" name="act" value="ap_dung"><button class="btn btn-primary">Áp dụng thay đổi</button></form></div>
<?php else: ?><?= empty_box(180) ?><p class="hint">Chọn loại dữ liệu, chọn tệp CSV rồi bấm “Xem trước thay đổi”.</p><?php endif; ?></div>
</div>
<div class="panel"><h3>Lịch sử đồng bộ</h3>
<?php if ($ls): ?><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Loại dữ liệu</th><th>Số bản ghi</th><th>Kết quả</th></tr></thead><tbody>
<?php foreach ($ls as $d): ?><tr><td><?= e(fmt_dt($d['created_at'])) ?></td><td><?= e($d['ho_ten'] ?? 'Tự động') ?></td><td><?= e($d['loai_du_lieu']) ?></td><td><?= (int)$d['so_ban_ghi'] ?></td><td><?= badge($d['ket_qua'] === 'thanh_cong' ? 'Thành công' : 'Thất bại', $d['ket_qua'] === 'thanh_cong' ? 'green' : 'red') ?><?= $d['chi_tiet'] ? ' <span class="muted small">' . e($d['chi_tiet']) . '</span>' : '' ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><?= empty_box(120) ?><?php endif; ?></div>
<?php require ROOT . '/app/views/admin/_bottom.php';
