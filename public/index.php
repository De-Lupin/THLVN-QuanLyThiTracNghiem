<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Trang chủ'; $nav = 'home';
$base = ky_thi_sql() . " WHERE k.trang_thai = 'da_duyet'";
$chinh = fetch_all($base . " AND k.nhom IN ('giua_ky','cuoi_ky') HAVING ket_thuc >= NOW() ORDER BY bat_dau LIMIT 3");
$dinhky = fetch_all($base . " AND k.nhom = 'dinh_ky' HAVING ket_thuc >= NOW() ORDER BY bat_dau LIMIT 3");
$tb = fetch_all('SELECT id, tieu_de, created_at FROM thong_bao ORDER BY created_at DESC LIMIT 5');
function exam_card(array $k): void { [$st, $col] = ky_thi_status($k); ?>
  <div class="card exam">
    <h3><?= e($k['ten']) ?></h3>
    <div class="meta"><?= e($k['hoc_ky'] ?? '') ?> · Môn: <?= e($k['mon'] ?? '—') ?></div>
    <div class="meta"><?= e($k['khoa'] ?? '') ?></div>
    <div class="meta">Ngày thi: <?= e(fmt_dt($k['bat_dau'], 'd/m/Y')) ?> · <?= (int)$k['thoi_luong'] ?> phút · <?= (int)$k['so_cau'] ?> câu</div>
    <div style="margin-top:6px"><?= badge($st, $col) ?></div>
    <div class="btns"><a class="btn btn-sm" href="<?= e(url('ky-thi.php?id=' . $k['id'])) ?>">Xem chi tiết kỳ thi</a>
      <a class="btn btn-sm" href="<?= e(url('vao-thi.php?id=' . $k['id'])) ?>">Nhập mã vào thi</a></div>
  </div>
<?php }
require ROOT . '/app/views/header.php'; ?>
<section class="hero">
  <h1>HỆ THỐNG QUẢN LÝ THI TRẮC NGHIỆM TRỰC TUYẾN</h1>
  <p>Minh bạch – Khách quan – Tiện lợi. Tra cứu lịch thi, vào phòng thi và xem kết quả tại một nơi. Hệ thống áp dụng quy chế thi nghiêm ngặt: đề riêng cho từng sinh viên, tự động lưu bài và chấm điểm.</p>
  <div class="btns"><a class="btn btn-primary" href="<?= e(url('lich-thi.php')) ?>">Tra cứu lịch thi</a><?php if (!current_user()): ?><a class="btn" href="<?= e(url('dang-nhap.php')) ?>">Đăng nhập hệ thống</a><?php endif; ?></div>
</section>

<div class="sec-h"><h2>Kỳ thi giữa kỳ & cuối kỳ sắp diễn ra</h2><a href="<?= e(url('lich-thi.php')) ?>">Xem tất cả các kỳ thi ›</a></div>
<?php if ($chinh): ?><div class="grid g3"><?php foreach ($chinh as $k) exam_card($k); ?></div>
<?php else: ?><div class="empty">Chưa có kỳ thi giữa kỳ / cuối kỳ nào sắp diễn ra.</div><?php endif; ?>

<div class="sec-h"><h2>Kỳ thi định kỳ của bộ môn</h2></div>
<?php if ($dinhky): ?><div class="grid g3"><?php foreach ($dinhky as $k) exam_card($k); ?></div>
<?php else: ?><div class="empty">Chưa có kỳ thi định kỳ nào sắp diễn ra.</div><?php endif; ?>

<div class="sec-h"><h2>Thông báo mới</h2><a href="<?= e(url('thong-bao.php')) ?>">Xem thêm ›</a></div>
<div class="card">
<?php if ($tb): foreach ($tb as $t): ?>
  <div class="bar" style="margin:0;padding:8px 0;border-bottom:1px solid #eee"><a href="<?= e(url('thong-bao.php?id=' . $t['id'])) ?>">• <?= e($t['tieu_de']) ?></a><span class="muted small"><?= e(fmt_dt($t['created_at'], 'd/m/Y')) ?></span></div>
<?php endforeach; else: ?><div class="empty">Chưa có thông báo nào.</div><?php endif; ?>
</div>
<?php require ROOT . '/app/views/footer.php';
