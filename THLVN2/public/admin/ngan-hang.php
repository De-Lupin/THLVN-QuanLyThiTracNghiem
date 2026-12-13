<?php
// SCR-009: Ngân hàng câu hỏi — thống kê, lọc, xem. Admin được ẩn / bật lại; Trưởng khoa chỉ xem câu hỏi của khoa mình.
require_once __DIR__ . '/../../app/bootstrap.php';
[$me, $laAdmin, $khoaTK] = quan_tri();

// ----- Ẩn / bật lại câu hỏi (chỉ Admin) -----
if (is_post() && $laAdmin) {
    csrf_verify();
    $cau = fetch_one('SELECT * FROM cau_hoi WHERE id = ?', [(int)post('id')]);
    if ($cau && in_array(post('act'), ['an', 'bat_lai'], true)) {
        $an = post('act') === 'an';
        q('UPDATE cau_hoi SET trang_thai = ? WHERE id = ?', [$an ? 'da_an' : 'dang_dung', $cau['id']]);
        log_action($an ? 'Ẩn câu hỏi' : 'Bật lại câu hỏi', $cau['ma']);
        flash('ok', ($an ? 'Đã ẩn câu ' : 'Đã bật lại câu ') . $cau['ma'] . '.');
    }
    redirect(safe_next(post('back')) ?: 'admin/ngan-hang.php');     // quay lại đúng trang đã bấm (chỉ link nội bộ)
}

// "Cần rà soát" (SR-3.5): câu Nhận biết có từ 10 lượt trả lời trở lên mà dưới 30% trả lời đúng
$canRaSoat = "(c.muc_do = 'nhan_biet' AND c.so_luot_tra_loi >= 10 AND c.so_luot_dung / c.so_luot_tra_loi < 0.3)";

// ----- 4 thẻ thống kê -----
$tk = fetch_one("SELECT COUNT(*) AS tong, SUM(c.trang_thai = 'dang_dung') AS dang_dung, SUM(c.trang_thai = 'da_an') AS da_an, SUM($canRaSoat) AS ra_soat
    FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id" . ($khoaTK !== null ? ' WHERE hp.khoa_id = ?' : ''), $khoaTK !== null ? [$khoaTK] : []);

// ----- Bộ lọc + danh sách -----
$nhanTrangThai = ['dang_dung' => 'Đang dùng', 'da_an' => 'Đã ẩn', 'da_xoa' => 'Đã xóa', 'can_ra_soat' => 'Cần rà soát'];
$loc = new BoLoc();
if ($khoaTK !== null) $loc->them('hp.khoa_id = ?', (string)$khoaTK);       // Trưởng khoa: chỉ câu hỏi của khoa mình
$loc->timKiem('(c.ma LIKE ? OR c.noi_dung LIKE ?)', get('q'), 2);
$loc->them('c.hoc_phan_id = ?', get('hoc_phan'));
$loc->them('c.muc_do = ?', get('muc_do'));
if (get('trang_thai') === 'can_ra_soat')                 $loc->themCoDinh($canRaSoat);
elseif (in_array(get('trang_thai'), ['dang_dung', 'da_an', 'da_xoa'], true)) $loc->them('c.trang_thai = ?', get('trang_thai'));

$pg = paginate((int)fetch_val('SELECT COUNT(*) FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id ' . $loc->where(), $loc->thamSo));
$dsCau = fetch_all("SELECT c.*, hp.ten AS mon, gv.ho_ten AS giang_vien, $canRaSoat AS can_ra_soat
    FROM cau_hoi c JOIN hoc_phan hp ON hp.id = c.hoc_phan_id LEFT JOIN users gv ON gv.id = c.giang_vien_id "
    . $loc->where() . " ORDER BY c.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $loc->thamSo);

$apage = 'bank';
$atitle = 'Ngân hàng câu hỏi toàn hệ thống';
$asub = 'Giám sát chất lượng và số lượng câu hỏi của tất cả học phần';
require ROOT . '/app/views/admin_top.php'; ?>

<div class="grid g4">
  <div class="card stat"><div class="lbl">Tổng câu hỏi</div><div class="val" style="color:var(--purple)"><?= (int)$tk['tong'] ?></div></div>
  <div class="card stat"><div class="lbl">Đang dùng</div><div class="val" style="color:var(--green)"><?= (int)$tk['dang_dung'] ?></div></div>
  <div class="card stat"><div class="lbl">Đã ẩn</div><div class="val" style="color:#777"><?= (int)$tk['da_an'] ?></div></div>
  <div class="card stat"><div class="lbl">Cần rà soát</div><div class="val" style="color:var(--orange)"><?= (int)$tk['ra_soat'] ?></div></div>
</div>

<form class="panel filters" method="get" style="margin-top:18px">
  <input type="text" name="q" class="grow" placeholder="Nhập mã hoặc nội dung câu hỏi..." value="<?= old('q') ?>">
  <?= select_html('hoc_phan', opts_from_rows(fetch_all('SELECT id, ten FROM hoc_phan' . ($khoaTK !== null ? ' WHERE khoa_id = ?' : '') . ' ORDER BY ten', $khoaTK !== null ? [$khoaTK] : [])), get('hoc_phan'), 'Tất cả học phần') ?>
  <?= select_html('muc_do', MUC_DO, get('muc_do'), 'Mức độ: Tất cả') ?>
  <?= select_html('trang_thai', $nhanTrangThai, get('trang_thai'), 'Trạng thái: Tất cả') ?>
  <button class="btn btn-dark">Lọc</button>
</form>

<div class="panel">
  <div class="tbl-wrap">
  <?php if ($dsCau): ?>
    <table class="tbl">
      <thead><tr><th>Mã</th><th>Nội dung câu hỏi</th><th>Học phần</th><th>Mức độ</th><th>GV phụ trách</th><th>Tỷ lệ đúng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($dsCau as $c):
          $tyLeDung = $c['so_luot_tra_loi'] > 0 ? round(100 * $c['so_luot_dung'] / $c['so_luot_tra_loi']) . '%' : '—';
          if ($c['trang_thai'] === 'da_xoa')     [$nhanTT, $mauTT] = ['Đã xóa', 'red'];
          elseif ($c['trang_thai'] === 'da_an')  [$nhanTT, $mauTT] = ['Đã ẩn', 'gray'];
          elseif ($c['can_ra_soat'])             [$nhanTT, $mauTT] = ['Cần rà soát', 'orange'];
          else                                   [$nhanTT, $mauTT] = ['Đang dùng', 'green']; ?>
        <tr>
          <td><?= e($c['ma']) ?></td>
          <td><?= e(mb_strimwidth($c['noi_dung'], 0, 70, '…')) ?></td>
          <td><?= e($c['mon']) ?></td>
          <td><?= e(MUC_DO[$c['muc_do']]) ?></td>
          <td><?= e($c['giang_vien']) ?></td>
          <td><?= e($tyLeDung) ?></td>
          <td><?= badge($nhanTT, $mauTT) ?></td>
          <td class="act">
            <a href="<?= e(url('admin/cau-hoi-chi-tiet.php?id=' . $c['id'])) ?>">Chi tiết</a>
            <?php if ($laAdmin): ?><form method="post">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
              <input type="hidden" name="act" value="<?= $c['trang_thai'] === 'da_an' ? 'bat_lai' : 'an' ?>">
              <button class="link-btn"><?= $c['trang_thai'] === 'da_an' ? 'Bật lại' : 'Ẩn' ?></button>
            </form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?><div class="empty">Không có câu hỏi nào phù hợp.</div><?php endif; ?>
  </div>
  <div class="bar"><span class="muted small"><?= e(pager_info($pg, 'câu hỏi')) ?></span><?= pager_html($pg) ?></div>
</div>
<div class="panel muted small">Quy tắc: chỉ Admin được ẩn hoặc bật lại câu hỏi; nội dung do giảng viên phụ trách chỉnh sửa. Câu đã dùng trong đề không được xóa. “Cần rà soát”: câu Nhận biết có từ 10 lượt trả lời trở lên mà dưới 30% trả lời đúng.</div>
<?php require ROOT . '/app/views/admin_bottom.php';
