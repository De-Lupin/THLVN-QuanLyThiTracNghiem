<?php
// SCR-006: Dashboard — số liệu tổng quan, biểu đồ lượt thi theo tuần, cảnh báo.
// Admin thấy toàn trường (kèm hoạt động gần đây); Trưởng khoa chỉ thấy số liệu của khoa mình (kèm kỳ thi chờ duyệt).
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

// Điều kiện thêm để giới hạn theo khoa (chỉ có khi là Trưởng khoa)
$locKhoa  = $khoaTK !== null ? ' AND hp.khoa_id = ?' : '';
$thamKhoa = $khoaTK !== null ? [$khoaTK] : [];

// Học kỳ đang xem (mặc định: học kỳ hiện tại)
$dsHocKy = hoc_ky_options();
$hocKyMacDinh = fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1 LIMIT 1') ?: ($dsHocKy[0]['id'] ?? 0);
$hk = (int)get('hk', (string)$hocKyMacDinh);
$thamHk = array_merge([$hk], $thamKhoa);     // tham số cho các câu lệnh dưới: học kỳ (+ khoa)

// ----- 4 thẻ số liệu -----
$tongNguoiDung = (int)fetch_val('SELECT COUNT(*) FROM users' . ($khoaTK !== null ? ' WHERE khoa_id = ?' : ''), $thamKhoa);

// Kỳ thi đang diễn ra = có ít nhất 1 ca thi mà bây giờ nằm giữa giờ mở và giờ đóng
$kyThiDangDienRa = (int)fetch_val("SELECT COUNT(*) FROM ky_thi k LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE k.hoc_ky_id = ? AND k.trang_thai = 'da_duyet' $locKhoa
      AND EXISTS (SELECT 1 FROM ca_thi c WHERE c.ky_thi_id = k.id AND NOW() BETWEEN TIMESTAMP(c.ngay, c.gio_mo) AND TIMESTAMP(c.ngay, c.gio_dong))", $thamHk);

$caThiHomNay = (int)fetch_val("SELECT COUNT(*) FROM ca_thi c JOIN ky_thi k ON k.id = c.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE c.ngay = CURDATE() AND k.hoc_ky_id = ? $locKhoa", $thamHk);

// Đang làm bài = lượt thi chưa có giờ nộp
$svDangLamBai = (int)fetch_val("SELECT COUNT(*) FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE l.nop_luc IS NULL AND k.hoc_ky_id = ? $locKhoa", $thamHk);

// ----- Biểu đồ: số lượt thi của 8 tuần gần nhất -----
$luotThiTheoTuan = [];                                   // ['2026-11-23' => 0, ...] (khóa = ngày thứ Hai đầu tuần)
$thuHaiTuanNay = strtotime('monday this week');
for ($i = 7; $i >= 0; $i--) $luotThiTheoTuan[date('Y-m-d', strtotime("-$i week", $thuHaiTuanNay))] = 0;

$dong = fetch_all("SELECT DATE_SUB(DATE(l.bat_dau), INTERVAL WEEKDAY(l.bat_dau) DAY) AS tuan, COUNT(*) AS so_luot
    FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE k.hoc_ky_id = ? $locKhoa GROUP BY tuan", $thamHk);
foreach ($dong as $d) {
    if (isset($luotThiTheoTuan[$d['tuan']])) $luotThiTheoTuan[$d['tuan']] = (int)$d['so_luot'];
}

// ----- Khung dưới cùng: Admin = hoạt động gần đây; Trưởng khoa = kỳ thi chờ duyệt -----
if ($laAdmin) {
    $hoatDong = fetch_all('SELECT n.*, u.ho_ten, u.vai_tro FROM nhat_ky n LEFT JOIN users u ON u.id = n.user_id ORDER BY n.id DESC LIMIT 5');
} else {
    $choDuyet = fetch_all(ky_thi_sql() . " WHERE k.trang_thai = 'cho_duyet' AND hp.khoa_id = ? ORDER BY k.id DESC LIMIT 5", [$khoaTK]);
}

$apage = 'dash';
$atitle = $laAdmin ? 'Dashboard quản trị' : 'Dashboard Trưởng khoa';
$asub = $laAdmin ? 'Tổng quan hoạt động toàn hệ thống thi trắc nghiệm' : 'Tổng quan hoạt động của khoa';
$atools = '<form method="get">' . select_html('hk', opts_from_rows($dsHocKy), (string)$hk) . ' <button class="btn btn-sm btn-dark">Xem</button></form>';
require ROOT . '/app/views/admin_top.php'; ?>

<div class="grid g4">
  <div class="card stat"><div class="lbl">Tổng người dùng</div><div class="val" style="color:var(--purple)"><?= number_format($tongNguoiDung, 0, ',', '.') ?></div></div>
  <div class="card stat"><div class="lbl">Kỳ thi đang diễn ra</div><div class="val" style="color:var(--green)"><?= $kyThiDangDienRa ?></div></div>
  <div class="card stat"><div class="lbl">Ca thi hôm nay</div><div class="val" style="color:var(--blue)"><?= $caThiHomNay ?></div></div>
  <div class="card stat"><div class="lbl">SV đang làm bài</div><div class="val" style="color:var(--orange)"><?= $svDangLamBai ?></div></div>
</div>

<div class="grid" style="grid-template-columns:3fr 2fr;margin-top:18px">
  <div class="card">
    <h3>Số lượt thi theo tuần</h3>
    <?= svg_bars(array_map(fn($ngay) => date('d/m', strtotime($ngay)), array_keys($luotThiTheoTuan)), array_values($luotThiTheoTuan)) ?>
  </div>
  <div class="card">
    <h3>Cảnh báo hệ thống</h3>
    <?php $canhBao = admin_alerts($khoaTK); ?>
    <?php foreach (array_slice($canhBao, 0, 8) as [$mau, $noiDung, $trang]): ?>
      <div style="padding:7px 0;border-bottom:1px solid #eee"><a href="<?= e(url('admin/' . $trang)) ?>" style="color:var(--<?= e($mau) ?>)">● <?= e($noiDung) ?></a></div>
    <?php endforeach; ?>
    <?php if (!$canhBao) echo empty_box(160); ?>
  </div>
</div>

<?php if ($laAdmin): ?>
<div class="card" style="margin-top:18px">
  <div class="bar" style="margin:0 0 8px"><h3 style="margin:0">Hoạt động gần đây</h3><a href="<?= e(url('admin/nhat-ky.php')) ?>">Xem nhật ký ›</a></div>
  <?php if ($hoatDong): ?>
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($hoatDong as $h): ?>
        <tr>
          <td><?= e(fmt_dt($h['created_at'], 'd/m/Y H:i')) ?></td>
          <td><?= e($h['ho_ten'] ?? 'Hệ thống') ?><?= $h['vai_tro'] ? ' <span class="muted small">(' . e(VAI_TRO[$h['vai_tro']]) . ')</span>' : '' ?></td>
          <td><?= e($h['hanh_dong']) ?><?= $h['doi_tuong'] ? ' – ' . e($h['doi_tuong']) : '' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: echo empty_box(100); endif; ?>
</div>
<?php else: ?>
<div class="card" style="margin-top:18px">
  <div class="bar" style="margin:0 0 8px"><h3 style="margin:0">Kỳ thi đang chờ duyệt</h3><a href="<?= e(url('admin/ky-thi.php?trang_thai=cho_duyet')) ?>">Xem tất cả ›</a></div>
  <?php if ($choDuyet): ?>
    <table class="tbl"><thead><tr><th>Mã</th><th>Kỳ thi</th><th>Giảng viên</th><th>Loại</th></tr></thead><tbody>
    <?php foreach ($choDuyet as $k): ?>
      <tr><td><?= e($k['ma']) ?></td><td><a href="<?= e(url('admin/ky-thi-chi-tiet.php?id=' . $k['id'])) ?>"><?= e($k['ten']) ?></a></td><td><?= e($k['giang_vien']) ?></td><td><?= e(LOAI_KY_THI[$k['loai']]) ?></td></tr>
    <?php endforeach; ?></tbody></table>
  <?php else: ?><div class="empty">Không có kỳ thi nào đang chờ duyệt.</div><?php endif; ?>
</div>
<?php endif; ?>
<?php require ROOT . '/app/views/admin_bottom.php';
