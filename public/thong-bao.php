<?php
// Danh sách thông báo; nếu có ?id=... thì hiện chi tiết 1 thông báo
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Thông báo';
$nav = 'tb';

// ----- Xem chi tiết 1 thông báo -----
if ($id = (int)get('id')) {
    $tb = fetch_one('SELECT * FROM thong_bao WHERE id = ?', [$id]);
    require ROOT . '/app/views/header.php';
    if (!$tb) {
        http_response_code(404);
        echo '<div class="empty">Không tìm thấy thông báo.</div>';
    } else { ?>
        <div class="crumb"><a href="<?= e(url('thong-bao.php')) ?>">Thông báo</a> › Chi tiết</div>
        <div class="card">
          <h1><?= e($tb['tieu_de']) ?></h1>
          <div class="muted small"><?= e(fmt_dt($tb['created_at'])) ?></div>
          <p style="white-space:pre-line;margin-top:14px"><?= e($tb['noi_dung']) ?></p>
        </div>
    <?php }
    require ROOT . '/app/views/footer.php';
    exit;
}

// ----- Danh sách có phân trang -----
$pg = paginate((int)fetch_val('SELECT COUNT(*) FROM thong_bao'));
$dsTB = fetch_all("SELECT * FROM thong_bao ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");

require ROOT . '/app/views/header.php'; ?>
<h1>Thông báo</h1>
<div class="card">
  <?php foreach ($dsTB as $tb): ?>
    <div style="padding:10px 0;border-bottom:1px solid #eee">
      <a href="<?= e(url('thong-bao.php?id=' . $tb['id'])) ?>"><b><?= e($tb['tieu_de']) ?></b></a>
      <div class="muted small"><?= e(fmt_dt($tb['created_at'])) ?></div>
    </div>
  <?php endforeach; ?>
  <?php if (!$dsTB): ?><div class="empty">Chưa có thông báo nào.</div><?php endif; ?>
</div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'thông báo')) ?></span><?= pager_html($pg) ?></div>
<?php require ROOT . '/app/views/footer.php';
