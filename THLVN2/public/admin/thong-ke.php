<?php
// SCR-010: Thống kê & báo cáo theo học kỳ, khoa, loại báo cáo; xuất Excel (CSV) và PDF (in).
// Admin chọn được khoa; Trưởng khoa luôn chỉ thấy khoa của mình.
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

$dsHocKy = hoc_ky_options();
$hk   = (int)get('hk', (string)(fetch_val('SELECT id FROM hoc_ky WHERE hien_tai = 1 LIMIT 1') ?: 0));
$khoa = $khoaTK ?? (int)get('khoa');                       // 0 = tất cả khoa
$gioiHanKhoa = $khoaTK !== null || $khoa > 0;              // Trưởng khoa luôn bị giới hạn (kể cả chưa gắn khoa -> không thấy gì thay vì thấy cả trường)
$LOAI = ['tong_hop' => 'Tổng hợp', 'theo_khoa' => 'Theo khoa', 'pho_diem' => 'Phổ điểm & xu hướng'];
$loai = isset($LOAI[get('loai')]) ? get('loai') : 'tong_hop';

// Điều kiện thêm theo học kỳ / khoa (dùng chung cho các câu truy vấn bên dưới)
$dk = []; $tham = [];
if ($hk)   { $dk[] = 'k.hoc_ky_id = ?'; $tham[] = $hk; }
if ($gioiHanKhoa) { $dk[] = 'hp.khoa_id = ?';  $tham[] = $khoa; }
$them = $dk ? ' AND ' . implode(' AND ', $dk) : '';

// ----- Số liệu tổng hợp: lượt thi đã nộp, điểm TB, tỷ lệ đạt (>= 5), phổ điểm -----
$tong = fetch_one("SELECT COUNT(*) AS luot, AVG(l.diem) AS diem_tb, SUM(l.diem >= 5) AS dat,
        SUM(l.diem < 5) AS d1, SUM(l.diem >= 5 AND l.diem < 7) AS d2, SUM(l.diem >= 7 AND l.diem < 9) AS d3, SUM(l.diem >= 9) AS d4
    FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE l.nop_luc IS NOT NULL $them", $tham);
$luot = (int)$tong['luot'];
$diemTB = $luot ? number_format((float)$tong['diem_tb'], 1, ',', '') : '—';
$tyLeDat = $luot ? round(100 * $tong['dat'] / $luot) . '%' : '—';

// Sự cố đã xử lý
$suCo = (int)fetch_val("SELECT COUNT(*) FROM su_co s JOIN ca_thi c ON c.id = s.ca_thi_id JOIN ky_thi k ON k.id = c.ky_thi_id
    LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id WHERE 1 = 1 $them", $tham);

// Số lượt thi theo tuần (8 tuần gần nhất)
$theoTuan = [];
$thuHai = strtotime('monday this week');
for ($i = 7; $i >= 0; $i--) $theoTuan[date('Y-m-d', strtotime("-$i week", $thuHai))] = 0;
$dong = fetch_all("SELECT DATE_SUB(DATE(l.nop_luc), INTERVAL WEEKDAY(l.nop_luc) DAY) AS tuan, COUNT(*) AS n
    FROM luot_thi l JOIN ky_thi k ON k.id = l.ky_thi_id LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
    WHERE l.nop_luc IS NOT NULL $them GROUP BY tuan", $tham);
foreach ($dong as $d) if (isset($theoTuan[$d['tuan']])) $theoTuan[$d['tuan']] = (int)$d['n'];

// Thống kê theo khoa (học kỳ đặt trong ON để khoa không có dữ liệu vẫn hiện với số 0)
$thamKhoa = array_merge($hk ? [$hk] : [], $gioiHanKhoa ? [$khoa] : []);
$theoKhoa = fetch_all("SELECT kh.ten, COUNT(DISTINCT k.id) AS ky_thi, COUNT(l.id) AS luot, AVG(l.diem) AS diem_tb, SUM(l.diem >= 5) AS dat
    FROM khoa kh
    LEFT JOIN hoc_phan hp ON hp.khoa_id = kh.id
    LEFT JOIN ky_thi k ON k.hoc_phan_id = hp.id" . ($hk ? ' AND k.hoc_ky_id = ?' : '') . "
    LEFT JOIN luot_thi l ON l.ky_thi_id = k.id AND l.nop_luc IS NOT NULL"
    . ($gioiHanKhoa ? ' WHERE kh.id = ?' : '') . ' GROUP BY kh.id ORDER BY kh.ten', $thamKhoa);

// ----- Xuất Excel (CSV) -----
if (get('xuat') === 'excel') {
    log_action('Xuất báo cáo (Excel)', 'Thống kê & báo cáo');
    $cacDong = [['TỔNG HỢP'], ['Lượt thi', $luot], ['Điểm TB', $diemTB], ['Tỷ lệ đạt', $tyLeDat], ['Sự cố đã xử lý', $suCo], [], ['Khoa', 'Số kỳ thi', 'Lượt thi', 'Điểm TB', 'Tỷ lệ đạt']];
    foreach ($theoKhoa as $r) {
        $cacDong[] = [$r['ten'], $r['ky_thi'], $r['luot'], $r['luot'] ? number_format((float)$r['diem_tb'], 1, ',', '') : '', $r['luot'] ? round(100 * $r['dat'] / $r['luot']) . '%' : ''];
    }
    csv_download('bao-cao-thong-ke-' . date('Ymd') . '.csv', [], $cacDong);
}

// ----- Xuất PDF = mở trang ở chế độ in, trình duyệt tự bật hộp thoại in (chọn "Lưu thành PDF") -----
$printMode = get('in') === '1';
if ($printMode) log_action('Xuất báo cáo (PDF/in)', 'Thống kê & báo cáo');

$apage = 'report';
$atitle = 'Thống kê & báo cáo';
$asub = $laAdmin ? 'Báo cáo tổng hợp toàn trường theo học kỳ, khoa và loại báo cáo' : 'Báo cáo của khoa theo học kỳ';
require ROOT . '/app/views/admin_top.php'; ?>

<form class="panel filters no-print" method="get">
  <?= select_html('hk', opts_from_rows($dsHocKy), (string)$hk, 'Tất cả học kỳ') ?>
  <?php if ($laAdmin): ?><?= select_html('khoa', opts_from_rows(khoa_options()), (string)$khoa, 'Tất cả khoa') ?><?php endif; ?>
  <?= select_html('loai', $LOAI, $loai) ?>
  <button class="btn btn-dark">Xem</button>
  <a class="btn" href="<?= e(url('admin/thong-ke.php' . qs(['xuat' => 'excel']))) ?>">Xuất Excel</a>
  <a class="btn" target="_blank" href="<?= e(url('admin/thong-ke.php' . qs(['in' => '1']))) ?>">Xuất PDF</a>
</form>

<?php if ($loai === 'tong_hop'): ?>
<div class="grid g4">
  <div class="card stat"><div class="lbl">Lượt thi</div><div class="val" style="color:var(--purple)"><?= number_format($luot, 0, ',', '.') ?></div></div>
  <div class="card stat"><div class="lbl">Điểm trung bình</div><div class="val" style="color:var(--blue)"><?= e($diemTB) ?></div></div>
  <div class="card stat"><div class="lbl">Tỷ lệ đạt (≥ 5,0)</div><div class="val" style="color:var(--green)"><?= e($tyLeDat) ?></div></div>
  <div class="card stat"><div class="lbl">Sự cố đã xử lý</div><div class="val" style="color:var(--orange)"><?= $suCo ?></div></div>
</div>
<?php endif; ?>

<?php if ($loai !== 'theo_khoa'): ?>
<div class="grid g2" style="margin-top:18px">
  <div class="card"><h3>Phổ điểm</h3><?= svg_bars(['Dưới 5', '5 – 6,9', '7 – 8,9', '9 – 10'], [(int)$tong['d1'], (int)$tong['d2'], (int)$tong['d3'], (int)$tong['d4']]) ?></div>
  <div class="card"><h3>Số lượt thi theo tuần</h3><?= svg_line(array_map(fn($d) => date('d/m', strtotime($d)), array_keys($theoTuan)), array_values($theoTuan)) ?></div>
</div>
<?php endif; ?>

<?php if ($loai !== 'pho_diem'): ?>
<div class="card" style="margin-top:18px">
  <h3>Thống kê theo khoa</h3>
  <?php if (array_sum(array_column($theoKhoa, 'luot')) + array_sum(array_column($theoKhoa, 'ky_thi')) > 0): ?>
    <table class="tbl">
      <thead><tr><th>Khoa</th><th>Số kỳ thi</th><th>Lượt thi</th><th>Điểm TB</th><th>Tỷ lệ đạt</th></tr></thead>
      <tbody>
      <?php foreach ($theoKhoa as $r): ?>
        <tr>
          <td><?= e($r['ten']) ?></td><td><?= (int)$r['ky_thi'] ?></td><td><?= (int)$r['luot'] ?></td>
          <td><?= $r['luot'] ? e(number_format((float)$r['diem_tb'], 1, ',', '')) : '—' ?></td>
          <td><?= $r['luot'] ? round(100 * $r['dat'] / $r['luot']) . '%' : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: echo empty_box(120); endif; ?>
</div>
<?php endif; ?>
<?php require ROOT . '/app/views/admin_bottom.php';
