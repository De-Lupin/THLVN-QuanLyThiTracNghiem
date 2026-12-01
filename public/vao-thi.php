<?php
// Nút "Nhập mã vào thi": cần đăng nhập. Phòng thi làm bài thuộc giai đoạn sau nên hiện thông báo.
require __DIR__ . '/../app/bootstrap.php';
$u = require_login();
$page_title = 'Vào phòng thi';
$nav = 'lich';
$k = fetch_one(ky_thi_sql() . " WHERE k.id = ? AND k.trang_thai = 'da_duyet'", [(int)get('id')]);

require ROOT . '/app/views/header.php'; ?>
<div class="narrow card">
  <h2>Vào phòng thi trực tuyến</h2>
  <?php if (!$k): ?>
    <div class="alert alert-err">Không tìm thấy kỳ thi.</div>
  <?php elseif ($u['vai_tro'] !== 'sinh_vien'): ?>
    <div class="alert alert-warn">Chỉ tài khoản sinh viên mới được vào phòng thi.</div>
  <?php else: ?>
    <p>Kỳ thi: <b><?= e($k['ten']) ?></b></p>
    <div class="alert alert-info">Phòng thi trực tuyến (làm bài, tự lưu, tự nộp và chấm điểm) thuộc giai đoạn phát triển tiếp theo, chưa nằm trong phạm vi 14 màn hình của bản này.</div>
  <?php endif; ?>
  <p><a href="<?= e(url('index.php')) ?>">‹ Về trang chủ</a></p>
</div>
<?php require ROOT . '/app/views/footer.php';
