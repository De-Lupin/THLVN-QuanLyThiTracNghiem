<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Thông báo'; $nav = 'tb';
if ($id = (int)get('id')) {
    $t = fetch_one('SELECT * FROM thong_bao WHERE id = ?', [$id]);
    require ROOT . '/app/views/header.php';
    if (!$t) { http_response_code(404); echo '<div class="empty">Không tìm thấy thông báo.</div>'; }
    else { ?>
    <div class="crumb"><a href="<?= e(url('thong-bao.php')) ?>">Thông báo</a> › Chi tiết</div>
    <div class="card"><h1><?= e($t['tieu_de']) ?></h1><div class="muted small"><?= e(fmt_dt($t['created_at'])) ?></div><p style="white-space:pre-line;margin-top:14px"><?= e($t['noi_dung']) ?></p></div>
    <?php }
    require ROOT . '/app/views/footer.php'; exit;
}
$pg = paginate((int)fetch_val('SELECT COUNT(*) FROM thong_bao'));
$rows = fetch_all("SELECT * FROM thong_bao ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
require ROOT . '/app/views/header.php'; ?>
<h1>Thông báo</h1>
<div class="card">
<?php if ($rows): foreach ($rows as $t): ?>
<div style="padding:10px 0;border-bottom:1px solid #eee"><a href="<?= e(url('thong-bao.php?id=' . $t['id'])) ?>"><b><?= e($t['tieu_de']) ?></b></a><div class="muted small"><?= e(fmt_dt($t['created_at'])) ?></div></div>
<?php endforeach; else: ?><div class="empty">Chưa có thông báo nào.</div><?php endif; ?></div>
<div class="bar"><span class="muted small"><?= e(pager_info($pg, 'thông báo')) ?></span><?= pager_html($pg) ?></div>
<?php require ROOT . '/app/views/footer.php';
