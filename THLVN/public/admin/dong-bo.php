<?php
// SCR-011: Đồng bộ dữ liệu (chỉ Admin). Quy trình: chọn loại dữ liệu + tệp CSV -> "Xem trước thay đổi" -> "Áp dụng".
require_once __DIR__ . '/../../app/bootstrap.php';
require_once ROOT . '/app/dong_bo.php';
[$me] = quan_tri(true);                         // chỉ Admin

$thuMucTam = ROOT . '/storage/sync';
$xoaPhien = fn() => [dong_bo_don_dep($_SESSION['sync']['files'] ?? []), $_SESSION['sync'] = $_SESSION['sync_preview'] = $_SESSION['sync_errors'] = null];

// Tải danh sách lỗi của lần xem trước
if (get('tai_loi') === '1' && !empty($_SESSION['sync_errors'])) {
    csv_download('loi-dong-bo-' . date('Ymd-His') . '.csv', ['Loại dữ liệu', 'Dòng', 'Mã', 'Lỗi'], $_SESSION['sync_errors']);
}

if (is_post()) {
    csrf_verify();
    $hanhDong = post('act');

    // ----- Lưu lịch tự động (chỉ lưu cấu hình) -----
    if ($hanhDong === 'luu_lich') {
        if (in_array(post('lich'), ['tat', 'hang_ngay', 'hang_tuan'], true)) {
            q('REPLACE INTO cai_dat (khoa, gia_tri) VALUES (?,?)', ['dong_bo_lich', post('lich')]);
            log_action('Cấu hình lịch đồng bộ', post('lich'));
            flash('ok', 'Đã lưu lịch đồng bộ.');
        }
        redirect('admin/dong-bo.php');
    }

    // ----- Hủy bản xem trước -----
    if ($hanhDong === 'huy') { $xoaPhien(); redirect('admin/dong-bo.php'); }

    // ----- Xem trước thay đổi: nhận tệp, đọc và đếm, CHƯA ghi vào CSDL -----
    if ($hanhDong === 'xem_truoc') {
        $xoaPhien();
        $cacLoai = array_values(array_intersect(array_keys(SYNC_TYPES), (array)($_POST['types'] ?? [])));
        if (!$cacLoai) { flash('err', 'Hãy chọn ít nhất một loại dữ liệu.'); redirect('admin/dong-bo.php'); }

        if (!is_dir($thuMucTam)) @mkdir($thuMucTam, 0775, true);
        $ma = bin2hex(random_bytes(8));
        $cacTep = [];
        foreach ($cacLoai as $loai) {
            $tep = $_FILES['file_' . $loai] ?? null;
            if (!$tep || $tep['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($tep['tmp_name'])) {
                flash('err', 'Chưa chọn tệp CSV cho: ' . SYNC_TYPES[$loai][0] . '.'); dong_bo_don_dep($cacTep); redirect('admin/dong-bo.php');
            }
            if ($tep['size'] > 2 * 1024 * 1024 || strtolower(pathinfo($tep['name'], PATHINFO_EXTENSION)) !== 'csv') {
                flash('err', 'Tệp của ' . SYNC_TYPES[$loai][0] . ' phải là .csv, tối đa 2 MB.'); dong_bo_don_dep($cacTep); redirect('admin/dong-bo.php');
            }
            $dich = "$thuMucTam/{$ma}_$loai.csv";             // tên tệp tự đặt, không dùng tên người dùng gửi lên
            if (!move_uploaded_file($tep['tmp_name'], $dich)) {
                flash('err', 'Không lưu được tệp tạm cho: ' . SYNC_TYPES[$loai][0] . '.'); dong_bo_don_dep($cacTep); redirect('admin/dong-bo.php');
            }
            $cacTep[$loai] = $dich;
        }

        $xemTruoc = []; $tatCaLoi = [];
        foreach ($cacLoai as $loai) {
            [$cacDong, $loiTep] = dong_bo_doc_csv($cacTep[$loai], SYNC_TYPES[$loai][1]);
            $xemTruoc[$loai] = $loiTep
                ? ['them' => 0, 'capnhat' => 0, 'loi' => [[SYNC_TYPES[$loai][0], 0, '', $loiTep]]]
                : dong_bo_xu_ly($loai, $cacDong, false);
            array_push($tatCaLoi, ...$xemTruoc[$loai]['loi']);
        }
        $_SESSION['sync'] = ['files' => $cacTep];
        $_SESSION['sync_preview'] = $xemTruoc;
        $_SESSION['sync_errors'] = $tatCaLoi;
        redirect('admin/dong-bo.php#xem-truoc');
    }

    // ----- Áp dụng: ghi thật vào CSDL (trong 1 giao dịch: lỗi thì hoàn tác tất cả) -----
    if ($hanhDong === 'ap_dung' && !empty($_SESSION['sync']['files'])) {
        $cacTep = $_SESSION['sync']['files'];
        $tongBanGhi = 0; $tongLoi = 0; $tenCacLoai = [];
        $pdo = db();
        try {
            $pdo->beginTransaction();
            foreach (array_keys(SYNC_TYPES) as $loai) {              // theo thứ tự khai báo: học phần trước lớp học phần
                if (!isset($cacTep[$loai])) continue;
                [$cacDong, $loiTep] = dong_bo_doc_csv($cacTep[$loai], SYNC_TYPES[$loai][1]);
                if ($loiTep) { $tongLoi++; continue; }
                $kq = dong_bo_xu_ly($loai, $cacDong, true);
                $tongBanGhi += $kq['them'] + $kq['capnhat'];
                $tongLoi += count($kq['loi']);
                $tenCacLoai[] = SYNC_TYPES[$loai][0];
            }
            $pdo->commit();
            q('INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua, chi_tiet) VALUES (?,?,?,?,?)',
              [$me['id'], implode(', ', $tenCacLoai) ?: '—', $tongBanGhi, 'thanh_cong', $tongLoi ? "$tongLoi bản ghi lỗi bị bỏ qua" : null]);
            log_action('Đồng bộ dữ liệu', implode(', ', $tenCacLoai) . " ($tongBanGhi bản ghi)");
            flash('ok', "Đã áp dụng đồng bộ: $tongBanGhi bản ghi" . ($tongLoi ? ", bỏ qua $tongLoi bản ghi lỗi." : '.'));
        } catch (Throwable $loi) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            q('INSERT INTO dong_bo_lich_su (user_id, loai_du_lieu, so_ban_ghi, ket_qua, chi_tiet) VALUES (?,?,?,?,?)',
              [$me['id'], implode(', ', array_keys($cacTep)), 0, 'that_bai', mb_substr($loi->getMessage(), 0, 250)]);
            log_action('Đồng bộ dữ liệu thất bại', '');
            flash('err', 'Đồng bộ thất bại, dữ liệu được giữ nguyên.');
        }
        $xoaPhien();
        redirect('admin/dong-bo.php');
    }
    redirect('admin/dong-bo.php');
}

// ----- Dữ liệu để hiển thị -----
$lanCuoi = fetch_one('SELECT * FROM dong_bo_lich_su ORDER BY id DESC LIMIT 1');
$lich = fetch_val("SELECT gia_tri FROM cai_dat WHERE khoa = 'dong_bo_lich'") ?: 'tat';
$lichSu = fetch_all('SELECT d.*, u.ho_ten FROM dong_bo_lich_su d LEFT JOIN users u ON u.id = d.user_id ORDER BY d.id DESC LIMIT 10');
$xemTruoc = $_SESSION['sync_preview'] ?? null;

$apage = 'sync';
$atitle = 'Đồng bộ dữ liệu';
$asub = 'Đồng bộ danh sách sinh viên, giảng viên, lớp học phần từ hệ thống đào tạo của trường';
require ROOT . '/app/views/admin_top.php'; ?>

<div class="grid g2">
  <!-- Nguồn dữ liệu + chọn tệp -->
  <div class="panel">
    <h3>Nguồn dữ liệu</h3>
    <p style="margin:4px 0">Hệ thống quản lý đào tạo – ĐH Quy Nhơn <span class="muted small">(nhập qua tệp CSV xuất từ hệ thống đào tạo)</span></p>
    <p class="small" style="color:<?= $lanCuoi && $lanCuoi['ket_qua'] === 'that_bai' ? 'var(--red)' : 'var(--green)' ?>">
      Lần đồng bộ cuối: <?= $lanCuoi ? e(fmt_dt($lanCuoi['created_at'])) . ' – ' . ($lanCuoi['ket_qua'] === 'thanh_cong' ? 'Thành công' : 'Thất bại') : 'Chưa có' ?></p>

    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="act" value="xem_truoc">
      <label>Dữ liệu cần đồng bộ</label>
      <?php foreach (SYNC_TYPES as $khoaLoai => [$tenLoai, $cacCot]): ?>
        <div style="margin:6px 0">
          <label class="check" style="margin:0"><input type="checkbox" name="types[]" value="<?= e($khoaLoai) ?>"> <?= e($tenLoai) ?></label>
          <input type="file" name="file_<?= e($khoaLoai) ?>" accept=".csv" style="margin-top:2px">
          <div class="hint">Cột: <?= e(implode(', ', $cacCot)) ?></div>
        </div>
      <?php endforeach; ?>
      <p><button class="btn btn-primary">Xem trước thay đổi</button></p>
    </form>

    <form method="post" class="filters" style="margin-top:10px">
      <?= csrf_field() ?><input type="hidden" name="act" value="luu_lich">
      <label style="margin:0">Lịch tự động</label>
      <?= select_html('lich', ['tat' => 'Tắt', 'hang_ngay' => 'Hằng ngày 22:00', 'hang_tuan' => 'Hằng tuần'], $lich) ?>
      <button class="btn btn-sm">Lưu</button>
    </form>
    <div class="hint">Lưu ý: lịch chỉ được lưu cấu hình; chạy tự động cần cấu hình Task Scheduler/cron trên máy chủ (chưa bật trong bản này).</div>
  </div>

  <!-- Kết quả xem trước -->
  <div class="panel" id="xem-truoc">
    <h3>Xem trước thay đổi (chưa áp dụng)</h3>
  <?php if ($xemTruoc): ?>
    <table class="tbl">
      <thead><tr><th>Loại dữ liệu</th><th>Thêm mới</th><th>Cập nhật</th><th>Lỗi</th></tr></thead>
      <tbody>
      <?php foreach ($xemTruoc as $loai => $kq): ?>
        <tr><td><?= e(SYNC_TYPES[$loai][0]) ?></td><td><?= $kq['them'] ?></td><td><?= $kq['capnhat'] ?></td><td style="color:<?= $kq['loi'] ? 'var(--red)' : 'inherit' ?>"><?= count($kq['loi']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php $loiTH = $_SESSION['sync_errors'] ?? []; if ($loiTH): ?>
      <div class="alert alert-warn small">
        <?php foreach (array_slice($loiTH, 0, 5) as $l): ?>• <?= e($l[0]) ?> – dòng <?= (int)$l[1] ?> (<?= e($l[2]) ?>): <?= e($l[3]) ?><br><?php endforeach; ?>
        <?= count($loiTH) > 5 ? '… và ' . (count($loiTH) - 5) . ' lỗi khác.' : '' ?>
      </div>
    <?php endif; ?>
    <p class="hint">Bản ghi lỗi sẽ được bỏ qua khi áp dụng. Tài khoản mới có mật khẩu mặc định = Tên + mã định danh và phải đổi ở lần đăng nhập đầu.</p>
    <div class="filters">
      <?php if ($loiTH): ?><a class="btn" href="<?= e(url('admin/dong-bo.php?tai_loi=1')) ?>">Tải danh sách lỗi</a><?php endif; ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="huy"><button class="btn">Hủy</button></form>
      <form method="post" data-confirm="Áp dụng các thay đổi vào cơ sở dữ liệu?"><?= csrf_field() ?><input type="hidden" name="act" value="ap_dung"><button class="btn btn-primary">Áp dụng thay đổi</button></form>
    </div>
  <?php else: ?>
    <?= empty_box(180) ?><p class="hint">Chọn loại dữ liệu, chọn tệp CSV rồi bấm “Xem trước thay đổi”.</p>
  <?php endif; ?>
  </div>
</div>

<!-- Lịch sử -->
<div class="panel">
  <h3>Lịch sử đồng bộ</h3>
  <?php if ($lichSu): ?>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Loại dữ liệu</th><th>Số bản ghi</th><th>Kết quả</th></tr></thead>
      <tbody>
      <?php foreach ($lichSu as $d): ?>
        <tr>
          <td><?= e(fmt_dt($d['created_at'])) ?></td><td><?= e($d['ho_ten'] ?? 'Tự động') ?></td><td><?= e($d['loai_du_lieu']) ?></td><td><?= (int)$d['so_ban_ghi'] ?></td>
          <td><?= badge($d['ket_qua'] === 'thanh_cong' ? 'Thành công' : 'Thất bại', $d['ket_qua'] === 'thanh_cong' ? 'green' : 'red') ?><?= $d['chi_tiet'] ? ' <span class="muted small">' . e($d['chi_tiet']) . '</span>' : '' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: echo empty_box(120); endif; ?>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';
