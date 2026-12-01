<?php
// Chi tiết một kỳ thi (công khai): thông tin, quy chế, danh sách ca thi
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Chi tiết kỳ thi';
$nav = 'lich';

// Chỉ xem được kỳ thi đã duyệt
$k = fetch_one(ky_thi_sql() . " WHERE k.id = ? AND k.trang_thai = 'da_duyet'", [(int)get('id')]);
if (!$k) {
    http_response_code(404);
    require ROOT . '/app/views/header.php';
    echo '<div class="empty">Không tìm thấy kỳ thi (hoặc kỳ thi chưa được công bố).</div>';
    require ROOT . '/app/views/footer.php';
    exit;
}
$dsCa = fetch_all('SELECT * FROM ca_thi WHERE ky_thi_id = ? ORDER BY ngay, gio_mo', [$k['id']]);
[$nhanTT, $mauTT] = ky_thi_status($k);

require ROOT . '/app/views/header.php'; ?>
<div class="crumb"><a href="<?= e(url('index.php')) ?>">Trang chủ</a> › <a href="<?= e(url('lich-thi.php')) ?>">Lịch thi</a> › <?= e($k['ma']) ?></div>
<h1><?= e($k['ten']) ?> <?= badge($nhanTT, $mauTT) ?></h1>

<div class="grid g2" style="margin-top:14px">
  <div class="card">
    <h3>Thông tin kỳ thi</h3>
    <dl class="info">
      <dt>Học kỳ</dt><dd><?= e($k['hoc_ky']) ?></dd>
      <dt>Môn thi</dt><dd><?= e($k['mon']) ?></dd>
      <dt>Khoa quản lý</dt><dd><?= e($k['khoa']) ?></dd>
      <dt>Loại</dt><dd><?= e(NHOM_KY_THI[$k['nhom']]) ?></dd>
      <dt>Thời gian làm bài</dt><dd><?= (int)$k['thoi_luong'] ?> phút</dd>
      <dt>Số câu dự kiến</dt><dd><?= (int)$k['so_cau'] ?> câu</dd>
      <dt>Số lần được thi</dt><dd><?= (int)$k['so_lan_thi'] ?></dd>
    </dl>
    <p style="margin-top:14px"><a class="btn btn-primary" href="<?= e(url('vao-thi.php?id=' . $k['id'])) ?>">Nhập mã vào thi</a></p>
  </div>

  <div class="card" id="quy-che">
    <h3>Quy chế thi</h3>
    <ol>
      <li>Thí sinh chỉ được vào phòng thi khi có tên trong danh sách đã duyệt và trong thời gian mở ca.</li>
      <li>Mỗi thí sinh nhận một đề riêng; thứ tự câu hỏi và đáp án được xáo trộn.</li>
      <li>Bài làm được tự động lưu; hết giờ hệ thống tự nộp bài và chấm điểm.</li>
      <li>Nghiêm cấm chuyển tab, mở ứng dụng khác, sao chép hay trao đổi bài. Mọi vi phạm đều được ghi nhận.</li>
      <li>Khi gặp sự cố thiết bị/mất kết nối, báo ngay cán bộ coi thi.</li>
    </ol>
  </div>
</div>

<div class="card" style="margin-top:18px">
  <h3>Các ca thi</h3>
  <?php if ($dsCa): ?>
    <table class="tbl">
      <thead><tr><th>Phòng</th><th>Ngày</th><th>Giờ mở</th><th>Giờ đóng</th></tr></thead>
      <tbody>
      <?php foreach ($dsCa as $ca): ?>
        <tr><td><?= e($ca['phong']) ?></td><td><?= e(fmt_dt($ca['ngay'], 'd/m/Y')) ?></td><td><?= e(substr($ca['gio_mo'], 0, 5)) ?></td><td><?= e(substr($ca['gio_dong'], 0, 5)) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?><div class="empty">Kỳ thi chưa có ca thi.</div><?php endif; ?>
</div>
<?php require ROOT . '/app/views/footer.php';
