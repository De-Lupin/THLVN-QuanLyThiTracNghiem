<?php
// Nút "Nhập mã vào thi": cần đăng nhập. Chuyển sinh viên vào màn hình nhập mã & lưu ý trước khi thi.
require __DIR__ . '/../app/bootstrap.php';
$u = require_login();
$page_title = 'Vào phòng thi';
$nav = 'lich';
$k = fetch_one(ky_thi_sql() . " WHERE k.id = ? AND k.trang_thai = 'da_duyet'", [(int)get('id')]);

if ($k && $u['vai_tro'] === 'sinh_vien') {
    redirect('sinh-vien/luu_y_quan_trong.php?ma_ky_thi=' . (int)$k['id']);
}

require ROOT . '/app/views/header.php'; ?>
<div class="narrow card">
  <h2>Vào phòng thi trực tuyến</h2>
  <?php if (!$k): ?>
    <div class="alert alert-err">Không tìm thấy kỳ thi.</div>
  <?php else: ?>
    <div class="alert alert-warn">Chỉ tài khoản sinh viên mới được vào phòng thi.</div>
  <?php endif; ?>
  <p><a href="<?= e(url('index.php')) ?>">‹ Về trang chủ</a></p>
</div>
<?php require ROOT . '/app/views/footer.php';
