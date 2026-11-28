<?php
require_once __DIR__ . '/../../app/bootstrap.php'; require_role('admin');
$c = fetch_one('SELECT c.*, hp.ten AS mon, gv.ho_ten AS gv FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id LEFT JOIN users gv ON gv.id = c.giang_vien_id WHERE c.id = ?', [(int)get('id')]);
if (!$c) { flash('err', 'Không tìm thấy câu hỏi.'); redirect('admin/ngan-hang.php'); }
$da = fetch_all('SELECT * FROM dap_an WHERE cau_hoi_id = ? ORDER BY thu_tu', [$c['id']]);
$apage = 'bank'; $atitle = 'Chi tiết câu hỏi ' . $c['ma']; $asub = $c['mon'] . ' · ' . MUC_DO[$c['muc_do']];
$atools = '<a class="btn" href="' . e(url('admin/ngan-hang.php')) . '">‹ Về ngân hàng câu hỏi</a>';
require ROOT . '/app/views/admin/_top.php'; ?>
<div class="grid" style="grid-template-columns:2fr 1fr">
<div class="panel"><?= badge($c['trang_thai'] === 'da_an' ? 'Đã ẩn' : 'Đang dùng', $c['trang_thai'] === 'da_an' ? 'gray' : 'green') ?>
  <h3 style="margin-top:10px"><?= nl2br(e($c['noi_dung'])) ?></h3>
  <?php foreach ($da as $d): ?><div class="opt <?= $d['dung'] ? 'ok' : '' ?>"><b><?= chr(64 + (int)$d['thu_tu']) ?>.</b> <?= e($d['noi_dung']) ?><?= $d['dung'] ? ' <span class="badge badge-green">Đáp án đúng</span>' : '' ?></div><?php endforeach; ?>
  <h3 style="margin-top:16px">Giải thích</h3><p><?= $c['giai_thich'] ? nl2br(e($c['giai_thich'])) : '<span class="muted">(Chưa có)</span>' ?></p>
  <div class="alert alert-warn">Câu hỏi đã được dùng trong đề thi chỉ được ẩn, không thể xóa. Khi giảng viên sửa, nội dung mới chỉ áp dụng cho kỳ thi tạo sau.</div></div>
<div class="panel"><h3>Thông tin câu hỏi</h3><dl class="info" style="grid-template-columns:120px 1fr">
  <dt>Học phần</dt><dd><?= e($c['mon']) ?></dd><dt>Mức độ</dt><dd><?= e(MUC_DO[$c['muc_do']]) ?></dd><dt>GV phụ trách</dt><dd><?= e($c['gv']) ?></dd>
  <dt>Lượt dùng trong đề</dt><dd><?= (int)$c['so_lan_dung_trong_de'] ?></dd>
  <dt>Tỷ lệ đúng</dt><dd><?= $c['so_luot_tra_loi'] > 0 ? round(100 * $c['so_luot_dung'] / $c['so_luot_tra_loi']) . '% (' . (int)$c['so_luot_dung'] . '/' . (int)$c['so_luot_tra_loi'] . ')' : '—' ?></dd>
  <dt>Sửa lần cuối</dt><dd><?= e(fmt_dt($c['sua_lan_cuoi']) ?: '—') ?></dd></dl>
  <form method="post" action="<?= e(url('admin/ngan-hang.php')) ?>" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="back" value="<?= e(BASE_PATH . '/admin/cau-hoi-chi-tiet.php?id=' . $c['id']) ?>">
  <input type="hidden" name="act" value="<?= $c['trang_thai'] === 'da_an' ? 'bat_lai' : 'an' ?>"><button class="btn <?= $c['trang_thai'] === 'da_an' ? 'btn-primary' : '' ?> btn-block"><?= $c['trang_thai'] === 'da_an' ? 'Bật lại câu hỏi' : 'Ẩn câu hỏi' ?></button></form></div>
</div>
<?php require ROOT . '/app/views/admin/_bottom.php';
