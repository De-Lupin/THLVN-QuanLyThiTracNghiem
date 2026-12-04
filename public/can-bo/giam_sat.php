<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$trang_hien_tai = 'gs';
$tieu_de_trang = 'Giám sát thi';
if ($bang_thieu = kiem_tra_thieu_csdl()) {
    hien_thi_bao_thieu_csdl($bang_thieu);
}

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu] = chon_ky_thi_va_ca_thi();
$ma_ca_thi = $ca_thi_dang_chon ? (int)$ca_thi_dang_chon['id'] : 0;
$trang_thai_ca = $ca_thi_dang_chon ? lay_trang_thai_ca_thi($ca_thi_dang_chon) : null;
$tong_so_cau = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['so_cau'] : 0;
$danh_sach_phong = $ca_thi_dang_chon ? lay_danh_sach_phong_thi($ma_ca_thi) : [];

// Đếm số lượng theo từng nhóm
$thong_ke = ['duyet' => count($danh_sach_phong), 'chua_vao' => 0, 'dang_lam' => 0, 'da_nop' => 0, 'mat' => 0];
foreach ($danh_sach_phong as $dong) {
    if ($dong['trang_thai_thi'] === 'chua_vao') {
        $thong_ke['chua_vao']++;
    } elseif ($dong['trang_thai_thi'] === 'da_nop') {
        $thong_ke['da_nop']++;
    } else {
        $thong_ke['dang_lam']++; // gồm cả sinh viên đang bị tạm khóa
    }
    if ($dong['dang_mat_ket_noi']) {
        $thong_ke['mat']++;
    }
}

// Sinh viên cần chú ý xếp lên đầu: tạm khóa, mất kết nối, đang làm, chưa vào, đã nộp
usort($danh_sach_phong, function ($dong_a, $dong_b) {
    $tinh_do_uu_tien = fn($dong) => $dong['trang_thai_thi'] === 'bi_khoa'
        ? 0
        : ($dong['dang_mat_ket_noi'] ? 1 : ['dang_lam' => 2, 'chua_vao' => 3, 'da_nop' => 4][$dong['trang_thai_thi']]);
    return [$tinh_do_uu_tien($dong_a), $dong_a['ma_dinh_danh']] <=> [$tinh_do_uu_tien($dong_b), $dong_b['ma_dinh_danh']];
});

$danh_sach_tt = ['chua_vao' => 'Chưa vào thi', 'dang_lam' => 'Đang làm bài', 'bi_khoa' => 'Tạm khóa', 'da_nop' => 'Đã nộp bài'];
$danh_sach_kn = ['on' => 'Ổn định', 'mat' => 'Mất kết nối'];
$loc_trang_thai = get('tt');
if (!isset($danh_sach_tt[$loc_trang_thai])) {
    $loc_trang_thai = '';
}
$loc_ket_noi = get('kn');
if (!isset($danh_sach_kn[$loc_ket_noi])) {
    $loc_ket_noi = '';
}
$tu_khoa = trim(get('q'));

$danh_sach_da_loc = array_values(array_filter($danh_sach_phong, function ($dong) use ($loc_trang_thai, $loc_ket_noi, $tu_khoa) {
    if ($loc_trang_thai !== '' && $dong['trang_thai_thi'] !== $loc_trang_thai) {
        return false;
    }
    if ($loc_ket_noi === 'mat' && !$dong['dang_mat_ket_noi']) {
        return false;
    }
    if ($loc_ket_noi === 'on' && !(in_array($dong['trang_thai_thi'], ['dang_lam', 'bi_khoa'], true) && !$dong['dang_mat_ket_noi'])) {
        return false;
    }
    if ($tu_khoa !== '' && mb_stripos($dong['ho_ten'], $tu_khoa) === false && mb_stripos($dong['ma_dinh_danh'], $tu_khoa) === false) {
        return false;
    }
    return true;
}));

$phan_trang = paginate(count($danh_sach_da_loc));
$danh_sach_trang = array_slice($danh_sach_da_loc, $phan_trang['offset'], $phan_trang['per']);
$tinh_phan_tram = fn(int $so_luong) => $thong_ke['duyet'] > 0 ? round($so_luong * 100 / $thong_ke['duyet'], 1) : 0;

$dong_ho_html = ' <span class="cb-clock-box">Giờ máy chủ: <b id="cb-clock" data-ts="' . time() . '" data-off="' . (int)date('Z') . '">' . date('H:i:s') . '</b></span>';
require ROOT . '/app/views/can_bo_top.php';
?>
<h1>Giám sát thi</h1>
<?= tao_thanh_chon_ca_html($danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu, $dong_ho_html) ?>

<?php if (!$ca_thi_dang_chon): ?>
  <div class="panel"><div class="empty">Chưa có ca thi nào để giám sát. Hãy tạo ca thi ở mục "Ca thi và danh sách dự thi".</div></div>
<?php else: ?>
<div<?= $trang_thai_ca[0] === 'dang_mo' ? ' data-refresh="30"' : '' ?>>
  <p class="muted">
    <b><?= e($ky_thi_dang_chon['ma']) ?></b> · Ca thi <?= (int)$mang_so_thu_tu[$ma_ca_thi] ?> · Phòng <?= e($ca_thi_dang_chon['phong']) ?> · <?= e(date('d/m/Y', strtotime($ca_thi_dang_chon['ngay']))) ?> <?= e(substr($ca_thi_dang_chon['gio_mo'], 0, 5)) ?>–<?= e(substr($ca_thi_dang_chon['gio_dong'], 0, 5)) ?>
    <?= badge($trang_thai_ca[1], $trang_thai_ca[2]) ?>
    <?php if ($trang_thai_ca[0] === 'dang_mo'): ?><span class="small">· trang tự làm mới 30 giây một lần</span><?php endif; ?>
  </p>

  <div class="cb-cards">
    <div class="cb-card cb-c-navy"><span>Đã duyệt dự thi</span><b><?= $thong_ke['duyet'] ?></b></div>
    <div class="cb-card cb-c-gray"><span>Chưa vào thi</span><b><?= $thong_ke['chua_vao'] ?></b></div>
    <div class="cb-card cb-c-blue"><span>Đang làm bài</span><b><?= $thong_ke['dang_lam'] ?></b></div>
    <div class="cb-card cb-c-green"><span>Đã nộp bài</span><b><?= $thong_ke['da_nop'] ?></b></div>
    <div class="cb-card cb-card-red"><span>Mất kết nối</span><b><?= $thong_ke['mat'] ?></b></div>
  </div>

  <?php if ($thong_ke['duyet'] > 0): ?>
  <div class="cb-prog" title="Chưa vào thi / Đang làm bài / Đã nộp bài">
    <i class="p1" style="width:<?= $tinh_phan_tram($thong_ke['chua_vao']) ?>%"></i><i class="p2" style="width:<?= $tinh_phan_tram($thong_ke['dang_lam']) ?>%"></i><i class="p3" style="width:<?= $tinh_phan_tram($thong_ke['da_nop']) ?>%"></i>
  </div>
  <div class="muted small cb-prog-note"><span class="d1"></span>Chưa vào thi <?= $tinh_phan_tram($thong_ke['chua_vao']) ?>% <span class="d2"></span>Đang làm bài <?= $tinh_phan_tram($thong_ke['dang_lam']) ?>% <span class="d3"></span>Đã nộp bài <?= $tinh_phan_tram($thong_ke['da_nop']) ?>%</div>
  <?php endif; ?>

  <div class="panel">
    <form class="cb-filter" method="get">
      <input type="hidden" name="ky" value="<?= (int)$ky_thi_dang_chon['id'] ?>"><input type="hidden" name="ca" value="<?= $ma_ca_thi ?>">
      <input type="text" name="q" class="grow" placeholder="Tìm theo tên hoặc MSSV" value="<?= e($tu_khoa) ?>">
      <?= select_html('tt', $danh_sach_tt, $loc_trang_thai, 'Trạng thái thi: Tất cả') ?>
      <?= select_html('kn', $danh_sach_kn, $loc_ket_noi, 'Kết nối: Tất cả') ?>
      <button class="btn btn-dark">Lọc</button>
      <a class="btn" href="<?= e('giam_sat.php?' . http_build_query(['ky' => (int)$ky_thi_dang_chon['id'], 'ca' => $ma_ca_thi])) ?>">Làm mới</a>
    </form>

    <div class="tbl-wrap">
    <?php if ($danh_sach_trang): ?>
    <table class="tbl"><thead><tr><th>MSSV</th><th>Họ tên</th><th>Trạng thái thi</th><th>Kết nối</th><th>Số câu đã lưu</th><th>Số lần vào lại</th><th>Chi tiết</th></tr></thead><tbody>
    <?php foreach ($danh_sach_trang as $dong): [$nhan_tt, $mau_tt] = lay_nhan_trang_thai_thi($dong); $dang_lam_bai = in_array($dong['trang_thai_thi'], ['dang_lam', 'bi_khoa'], true); ?>
      <tr>
        <td><?= e($dong['ma_dinh_danh']) ?></td>
        <td><?= e($dong['ho_ten']) ?></td>
        <td><?= badge($nhan_tt, $mau_tt) ?><?= $dong['trang_thai_thi'] === 'da_nop' ? ' <span class="muted small">' . e(date('H:i', strtotime($dong['nop_luc']))) . '</span>' : '' ?></td>
        <td>
          <?php if ($dang_lam_bai): ?>
            <?= $dong['dang_mat_ket_noi']
              ? badge('Mất kết nối', 'red') . (!empty($dong['ket_noi_cuoi']) ? ' <span class="muted small">từ ' . e(date('H:i', strtotime($dong['ket_noi_cuoi']))) . '</span>' : '')
              : badge('Ổn định', 'green') ?>
          <?php else: ?>
            <span class="muted">–</span>
          <?php endif; ?>
        </td>
        <td><?= $dong['trang_thai_thi'] === 'chua_vao' ? '<span class="muted">– / –</span>' : (int)$dong['so_cau_da_luu'] . ' / ' . $tong_so_cau ?></td>
        <td><?= $dong['trang_thai_thi'] === 'chua_vao' ? '<span class="muted">–</span>' : (int)$dong['so_lan_vao_lai'] ?></td>
        <td><a class="btn btn-sm" href="<?= e('su_co.php?' . http_build_query(['ky' => (int)$ky_thi_dang_chon['id'], 'ca' => $ma_ca_thi, 'sv' => $dong['sv_id']])) ?>">Xem chi tiết</a></td>
      </tr>
    <?php endforeach; ?></tbody></table>
    <?php else: ?>
      <div class="empty"><?= $thong_ke['duyet'] ? 'Không có sinh viên nào phù hợp bộ lọc.' : 'Ca thi này chưa có sinh viên nào được duyệt.' ?></div>
    <?php endif; ?>
    </div>
    <div class="bar"><span class="muted small"><?= e(pager_info($phan_trang, 'sinh viên')) ?></span><?= pager_html($phan_trang) ?></div>
    <div class="cb-note">Mất kết nối: đồng hồ vẫn chạy; chỉ đáp án đã lưu trên máy chủ được tính. Sinh viên không có tín hiệu quá <?= THOI_GIAN_MAT_KET_NOI_GIAY ?> giây được tính là mất kết nối.</div>
  </div>
</div>
<?php endif; ?>
<?php require ROOT . '/app/views/can_bo_bottom.php'; ?>
