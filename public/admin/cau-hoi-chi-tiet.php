<?php
// Chi tiết một câu hỏi: nội dung, 4 đáp án, giải thích, thông tin sử dụng; nút ẩn / bật lại
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

$c = fetch_one('SELECT c.*, hp.ten AS mon, gv.ho_ten AS giang_vien
                FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id LEFT JOIN users gv ON gv.id = c.giang_vien_id
                WHERE c.id = ?', [(int)get('id')]);
if ($c && $khoaTK !== null && (int)fetch_val('SELECT khoa_id FROM hoc_phan WHERE id = ?', [$c['hoc_phan_id']]) !== $khoaTK) $c = null;   // Trưởng khoa chỉ xem câu hỏi của khoa mình
if (!$c) { flash('err', 'Không tìm thấy câu hỏi.'); redirect('admin/ngan-hang.php'); }

$dsDapAn = fetch_all('SELECT * FROM dap_an WHERE cau_hoi_id = ? ORDER BY thu_tu', [$c['id']]);
$daAn = $c['trang_thai'] === 'da_an';

$apage = 'bank';
$atitle = 'Chi tiết câu hỏi ' . $c['ma'];
$asub = $c['mon'] . ' · ' . MUC_DO[$c['muc_do']];
$atools = '<a class="btn" href="' . e(url('admin/ngan-hang.php')) . '">‹ Về ngân hàng câu hỏi</a>';
require ROOT . '/app/views/admin_top.php'; ?>

<div class="grid" style="grid-template-columns:2fr 1fr">
  <!-- Nội dung câu hỏi -->
  <div class="panel">
    <?= badge($daAn ? 'Đã ẩn' : 'Đang dùng', $daAn ? 'gray' : 'green') ?>
    <h3 style="margin-top:10px"><?= nl2br(e($c['noi_dung'])) ?></h3>
    <?php foreach ($dsDapAn as $da): ?>
      <div class="opt <?= $da['dung'] ? 'ok' : '' ?>">
        <b><?= chr(64 + (int)$da['thu_tu']) ?>.</b> <?= e($da['noi_dung']) ?>
        <?= $da['dung'] ? ' <span class="badge badge-green">Đáp án đúng</span>' : '' ?>
      </div>
    <?php endforeach; ?>
    <h3 style="margin-top:16px">Giải thích</h3>
    <p><?= $c['giai_thich'] ? nl2br(e($c['giai_thich'])) : '<span class="muted">(Chưa có)</span>' ?></p>
    <div class="alert alert-warn">Câu hỏi đã được dùng trong đề thi chỉ được ẩn, không thể xóa. Khi giảng viên sửa, nội dung mới chỉ áp dụng cho kỳ thi tạo sau.</div>
  </div>

  <!-- Thông tin + nút ẩn/bật lại -->
  <div class="panel">
    <h3>Thông tin câu hỏi</h3>
    <dl class="info" style="grid-template-columns:120px 1fr">
      <dt>Học phần</dt><dd><?= e($c['mon']) ?></dd>
      <dt>Mức độ</dt><dd><?= e(MUC_DO[$c['muc_do']]) ?></dd>
      <dt>GV phụ trách</dt><dd><?= e($c['giang_vien']) ?></dd>
      <dt>Lượt dùng trong đề</dt><dd><?= (int)$c['so_lan_dung_trong_de'] ?></dd>
      <dt>Tỷ lệ đúng</dt><dd><?= $c['so_luot_tra_loi'] > 0 ? round(100 * $c['so_luot_dung'] / $c['so_luot_tra_loi']) . '% (' . (int)$c['so_luot_dung'] . '/' . (int)$c['so_luot_tra_loi'] . ')' : '—' ?></dd>
      <dt>Sửa lần cuối</dt><dd><?= e(fmt_dt($c['sua_lan_cuoi']) ?: '—') ?></dd>
    </dl>
    <?php if ($laAdmin): ?>
    <form method="post" action="<?= e(url('admin/ngan-hang.php')) ?>" style="margin-top:16px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <input type="hidden" name="back" value="<?= e(BASE_PATH . '/admin/cau-hoi-chi-tiet.php?id=' . $c['id']) ?>">
      <input type="hidden" name="act" value="<?= $daAn ? 'bat_lai' : 'an' ?>">
      <button class="btn <?= $daAn ? 'btn-primary' : '' ?> btn-block"><?= $daAn ? 'Bật lại câu hỏi' : 'Ẩn câu hỏi' ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php require ROOT . '/app/views/admin_bottom.php';
