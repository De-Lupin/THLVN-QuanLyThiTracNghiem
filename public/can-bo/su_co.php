<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$trang_hien_tai = 'sc';
$tieu_de_trang = 'Xử lý sự cố khi thi';
if ($bang_thieu = kiem_tra_thieu_csdl()) {
    hien_thi_bao_thieu_csdl($bang_thieu);
}

[$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu] = chon_ky_thi_va_ca_thi();
$ma_ca_thi = $ca_thi_dang_chon ? (int)$ca_thi_dang_chon['id'] : 0;
$ma_ky_thi = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['id'] : 0;
$tong_so_cau = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['so_cau'] : 0;
$thoi_luong = $ky_thi_dang_chon ? (int)$ky_thi_dang_chon['thoi_luong'] : 0;
$ma_sv_chon = (int)get('sv');

$danh_sach_giang_vien = $ky_thi_dang_chon
    ? fetch_all(
        "SELECT DISTINCT u.id, u.ma_dinh_danh, u.ho_ten
         FROM users u
         WHERE u.vai_tro = 'giang_vien'
           AND (
               u.id = ?
               OR EXISTS (SELECT 1 FROM phan_cong pc WHERE pc.user_id = u.id AND pc.hoc_phan_id = ?)
               OR EXISTS (SELECT 1 FROM lop_hoc_phan lhp JOIN ky_thi kt ON kt.lop_hoc_phan_id = lhp.id WHERE kt.id = ? AND lhp.giang_vien_id = u.id)
           )
         ORDER BY u.ho_ten",
        [(int)($ky_thi_dang_chon['giang_vien_id'] ?? 0), (int)($ky_thi_dang_chon['hoc_phan_id'] ?? 0), $ma_ky_thi]
    )
    : [];
$tao_link_su_co = fn(array $them = []) => 'su_co.php?' . http_build_query(array_filter(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi, 'sv' => $ma_sv_chon] + $them));

/* ---------- Dữ liệu hiển thị ---------- */
$danh_sach_sv_thi = $ca_thi_dang_chon
    ? array_values(array_filter(lay_danh_sach_phong_thi($ma_ca_thi), fn($dong) => $dong['trang_thai_thi'] !== 'chua_vao'))
    : [];

$la_tu_nop_mat_mang = fn($dong) => $dong['trang_thai_thi'] === 'da_nop' && ($dong['nop_kieu'] ?? '') === 'mat_ket_noi';
$can_xu_ly = fn($dong) => $dong['trang_thai_thi'] === 'bi_khoa' || $dong['dang_mat_ket_noi'] || $la_tu_nop_mat_mang($dong);

usort($danh_sach_sv_thi, function ($dong_a, $dong_b) {
    $tinh_do_uu_tien = fn($dong) => $dong['trang_thai_thi'] === 'bi_khoa'
        ? 0
        : ($dong['dang_mat_ket_noi'] ? 1 : (($dong['trang_thai_thi'] === 'da_nop' && ($dong['nop_kieu'] ?? '') === 'mat_ket_noi') ? 2 : ($dong['trang_thai_thi'] === 'dang_lam' ? 3 : 4)));
    return [$tinh_do_uu_tien($dong_a), $dong_a['ma_dinh_danh']] <=> [$tinh_do_uu_tien($dong_b), $dong_b['ma_dinh_danh']];
});

$danh_sach_loai_su_co = [
    'mat_ket_noi' => 'Mất kết nối',
    'bi_khoa'     => 'Vào lại quá ' . SO_LAN_VAO_LAI_TOI_DA . ' lần (tạm khóa)',
    'nop_tu_dong' => 'Nộp tự động khi mất kết nối',
];
$loc_loai = get('lo');
if (!isset($danh_sach_loai_su_co[$loc_loai])) {
    $loc_loai = '';
}
$tu_khoa = trim(get('q'));

$danh_sach_da_loc = array_values(array_filter($danh_sach_sv_thi, function ($dong) use ($loc_loai, $tu_khoa, $la_tu_nop_mat_mang) {
    if ($loc_loai === 'mat_ket_noi' && !$dong['dang_mat_ket_noi']) {
        return false;
    }
    if ($loc_loai === 'bi_khoa' && $dong['trang_thai_thi'] !== 'bi_khoa') {
        return false;
    }
    if ($loc_loai === 'nop_tu_dong' && !$la_tu_nop_mat_mang($dong)) {
        return false;
    }
    if ($tu_khoa !== '' && mb_stripos($dong['ho_ten'], $tu_khoa) === false && mb_stripos($dong['ma_dinh_danh'], $tu_khoa) === false) {
        return false;
    }
    return true;
}));

$phan_trang = paginate(count($danh_sach_da_loc));
$danh_sach_trang = array_slice($danh_sach_da_loc, $phan_trang['offset'], $phan_trang['per']);

$sv_dang_chon = null;
foreach ($danh_sach_sv_thi as $dong) {
    if ((int)$dong['sv_id'] === $ma_sv_chon) {
        $sv_dang_chon = $dong;
    }
}
if (!$sv_dang_chon) {
    $ma_sv_chon = 0;
}

$so_phut_con_lai = null;
if ($sv_dang_chon && $sv_dang_chon['trang_thai_thi'] !== 'da_nop') {
    $so_phut_con_lai = (int)ceil((tinh_han_nop_bai($sv_dang_chon, $thoi_luong) - time()) / 60);
}

// Giá trị mặc định hoặc giá trị nhập lỗi trước đó
$hanh_dong_mac_dinh = 'gia_han';
if ($sv_dang_chon && ($sv_dang_chon['trang_thai_thi'] === 'bi_khoa' || $sv_dang_chon['dang_mat_ket_noi'])) {
    $hanh_dong_mac_dinh = 'tiep_tuc';
} elseif ($sv_dang_chon && $la_tu_nop_mat_mang($sv_dang_chon)) {
    $hanh_dong_mac_dinh = 'mo_lai';
}

$hanh_dong_chon = lay_du_lieu_cu('hanh_dong', $hanh_dong_mac_dinh, 'du_lieu_cu_su_co');
$pham_vi_chon = lay_du_lieu_cu('pham_vi', 'mot_sv', 'du_lieu_cu_su_co');
$so_phut_cu = lay_du_lieu_cu('so_phut', '', 'du_lieu_cu_su_co');
$gv_mac_dinh = (int)lay_du_lieu_cu('gv_id', (string)($ky_thi_dang_chon['giang_vien_id'] ?? 0), 'du_lieu_cu_su_co');
$gv_dong_y_cu = lay_du_lieu_cu('gv_dong_y', '', 'du_lieu_cu_su_co');
$ly_do_cu = lay_du_lieu_cu('ly_do', '', 'du_lieu_cu_su_co');
$khach_quan_cu = lay_du_lieu_cu('khach_quan', '', 'du_lieu_cu_su_co');
xoa_du_lieu_cu('du_lieu_cu_su_co');

$lich_su_su_co = $ca_thi_dang_chon
    ? fetch_all(
        'SELECT s.*, u.ma_dinh_danh AS sv_ma, u.ho_ten AS sv_ten, x.ho_ten AS nx_ten
         FROM su_co s
         LEFT JOIN users u ON u.id = s.sinh_vien_id
         LEFT JOIN users x ON x.id = s.nguoi_xu_ly_id
         WHERE s.ca_thi_id = ?
         ORDER BY s.thoi_diem DESC, s.id DESC LIMIT 15',
        [$ma_ca_thi]
    )
    : [];

require ROOT . '/app/views/can_bo_top.php';
?>
<h1>Xử lý sự cố khi thi</h1>
<?= tao_thanh_chon_ca_html($danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu) ?>

<?php if (!$ca_thi_dang_chon): ?>
  <div class="panel"><div class="empty">Chưa có ca thi nào. Hãy tạo ca thi ở mục "Ca thi và danh sách dự thi".</div></div>
<?php else: ?>
<div class="cb-cols">
  <div>
    <div class="panel">
      <h3>Chọn sinh viên</h3>
      <form class="cb-filter cb-compact" method="get">
        <input type="hidden" name="ky" value="<?= $ma_ky_thi ?>"><input type="hidden" name="ca" value="<?= $ma_ca_thi ?>">
        <input type="text" name="q" class="grow" placeholder="Tìm theo tên hoặc MSSV" value="<?= e($tu_khoa) ?>">
        <?= select_html('lo', $danh_sach_loai_su_co, $loc_loai, 'Loại sự cố: Tất cả') ?>
        <button class="btn btn-dark">Lọc</button>
      </form>
      <?php if ($danh_sach_trang): ?>
      <div class="cb-pick">
      <?php foreach ($danh_sach_trang as $dong):
        [$nhan_tt, $mau_tt] = lay_nhan_trang_thai_thi($dong);
        $link_chon_sv = 'su_co.php?' . http_build_query(array_filter(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi, 'q' => $tu_khoa, 'lo' => $loc_loai, 'sv' => $dong['sv_id'], 'trang' => $phan_trang['page'] > 1 ? $phan_trang['page'] : 0]));
      ?>
        <a class="cb-pick-i<?= (int)$dong['sv_id'] === $ma_sv_chon ? ' on' : '' ?>" href="<?= e($link_chon_sv) ?>">
          <span class="cb-pick-n"><b><?= e($dong['ho_ten']) ?></b><span class="muted small"><?= e($dong['ma_dinh_danh']) ?></span></span>
          <span class="cb-pick-s"><?= $dong['dang_mat_ket_noi'] && $dong['trang_thai_thi'] !== 'bi_khoa' ? badge('Mất kết nối', 'red') : badge($nhan_tt, $mau_tt) ?><?= $can_xu_ly($dong) ? '<span class="cb-need">Cần xử lý</span>' : '' ?></span>
        </a>
      <?php endforeach; ?>
      </div>
      <div class="bar"><span class="muted small"><?= e(pager_info($phan_trang, 'sinh viên')) ?></span><?= pager_html($phan_trang) ?></div>
      <?php else: ?>
        <div class="empty"><?= $danh_sach_sv_thi ? 'Không có sinh viên nào phù hợp.' : 'Chưa có sinh viên nào vào thi trong ca này.' ?></div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h3>Thông tin sinh viên</h3>
      <?php if ($sv_dang_chon): ?>
        <div class="cb-who">
          <div class="cb-photo"><?= e(mb_strtoupper(mb_substr(trim(strrchr(' ' . $sv_dang_chon['ho_ten'], ' ')), 0, 1))) ?></div>
          <div><b><?= e($sv_dang_chon['ho_ten']) ?></b><br><span class="muted small">MSSV: <?= e($sv_dang_chon['ma_dinh_danh']) ?><br>Lớp học phần: <?= e($sv_dang_chon['lop_hp'] ?? '–') ?></span></div>
        </div>
        <div class="cb-kv"><span>Tình trạng kết nối</span><div class="cb-box"><?= in_array($sv_dang_chon['trang_thai_thi'], ['dang_lam', 'bi_khoa'], true) ? ($sv_dang_chon['dang_mat_ket_noi'] ? 'Mất kết nối' . (!empty($sv_dang_chon['ket_noi_cuoi']) ? ' từ ' . e(date('H:i', strtotime($sv_dang_chon['ket_noi_cuoi']))) : '') : 'Ổn định') : e(lay_nhan_trang_thai_thi($sv_dang_chon)[0]) ?></div></div>
        <div class="cb-kv"><span>Số lần đăng nhập lại</span><div class="cb-box"><?= (int)$sv_dang_chon['so_lan_vao_lai'] ?> / <?= SO_LAN_VAO_LAI_TOI_DA ?> lần<?= (int)$sv_dang_chon['so_lan_vao_lai'] >= SO_LAN_VAO_LAI_TOI_DA ? ' – tạm khóa' : '' ?></div></div>
        <div class="cb-kv"><span>Thời gian mất kết nối</span><div class="cb-box"><?= (int)$sv_dang_chon['mat_ket_noi_phut'] ?> phút (theo nhật ký)</div></div>
        <div class="cb-kv"><span>Thời gian còn lại</span><div class="cb-box"><?= $so_phut_con_lai === null ? '–' : ($so_phut_con_lai > 0 ? $so_phut_con_lai . ' phút (giờ máy chủ)' : 'Đã hết giờ') ?></div></div>
        <div class="cb-kv"><span>Số câu đã lưu trên máy chủ</span><div class="cb-box"><?= (int)$sv_dang_chon['so_cau_da_luu'] ?> / <?= $tong_so_cau ?> câu</div></div>
      <?php else: ?>
        <div class="empty">Chọn một sinh viên ở danh sách trên để xem chi tiết và xử lý. Riêng gia hạn cả ca thi thì không cần chọn.</div>
      <?php endif; ?>
      <div class="cb-note cb-note-blue">Tự nối mạng không tính lượt đăng nhập. Mỗi lúc chỉ một thiết bị được làm bài. Quá <?= SO_LAN_VAO_LAI_TOI_DA ?> lần: tạm khóa trong ca thi.</div>
    </div>
  </div>

  <div>
    <div class="panel">
      <h3>Thao tác xử lý sự cố</h3>
      <form method="post" action="xu_ly_su_co.php">
        <?= csrf_field() ?>
        <input type="hidden" name="ky" value="<?= $ma_ky_thi ?>"><input type="hidden" name="ca" value="<?= $ma_ca_thi ?>"><input type="hidden" name="sv" value="<?= $ma_sv_chon ?>">
        <div class="cb-radios">
          <?php foreach (['tiep_tuc' => 'Cho phép tiếp tục từ bài đã lưu', 'gia_han' => 'Gia hạn thời gian', 'mo_lai' => 'Mở lại bài thi'] as $gia_tri => $nhan): ?>
            <label class="cb-radio"><input type="radio" name="hanh_dong" value="<?= $gia_tri ?>"<?= $hanh_dong_chon === $gia_tri ? ' checked' : '' ?>><span><?= e($nhan) ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="cb-h">Phạm vi xử lý</div>
        <div class="cb-radios">
          <label class="cb-radio"><input type="radio" name="pham_vi" value="mot_sv"<?= $pham_vi_chon === 'mot_sv' ? ' checked' : '' ?>><span>Một sinh viên</span></label>
          <label class="cb-radio"><input type="radio" name="pham_vi" value="ca_thi"<?= $pham_vi_chon === 'ca_thi' ? ' checked' : '' ?>><span>Cả ca thi (cần giảng viên đồng ý)</span></label>
        </div>
        <div class="cb-h">Gia hạn không quá thời gian mất kết nối và tối đa <?= SO_PHUT_GIA_HAN_TOI_DA ?> phút / sinh viên</div>
        <div class="cb-filter">
          <input type="number" name="so_phut" min="1" max="<?= SO_PHUT_GIA_HAN_TRAN ?>" placeholder="Nhập số phút cộng thêm" value="<?= e($so_phut_cu) ?>" class="grow">
          <div class="cb-note grow" style="margin:0">Vượt mức hoặc gia hạn cả ca: cần giảng viên đồng ý. Dùng cho "Gia hạn thời gian" và "Mở lại bài thi" (số phút làm tiếp).</div>
        </div>
        <div class="cb-h">Giảng viên đồng ý (chỉ khi vượt mức hoặc gia hạn cả ca)</div>
        <div class="cb-filter">
          <select name="gv_id" class="grow">
            <?php foreach ($danh_sach_giang_vien as $gv): ?>
              <option value="<?= (int)$gv['id'] ?>"<?= (int)$gv['id'] === $gv_mac_dinh ? ' selected' : '' ?>><?= e($gv['ho_ten'] . ' (' . $gv['ma_dinh_danh'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
          <label class="check grow"><input type="checkbox" name="gv_dong_y" value="1"<?= $gv_dong_y_cu ? ' checked' : '' ?>> Giảng viên đã đồng ý</label>
        </div>
        <div class="cb-h">Lý do xử lý và ghi nhận sự cố khách quan</div>
        <textarea name="ly_do" rows="4" maxlength="255" placeholder="Nhập lý do cụ thể: cúp điện, mất mạng cả phòng, lỗi thiết bị hoặc máy chủ..."><?= e($ly_do_cu) ?></textarea>
        <div class="muted small">Chỉ Quản lý phụ trách ca thi được gia hạn; phải có nhật ký hoặc xác nhận tại chỗ. Người xử lý: <b><?= e($can_bo_hien_tai['ho_ten']) ?></b>.</div>
        <label class="check"><input type="checkbox" name="khach_quan" value="1"<?= $khach_quan_cu ? ' checked' : '' ?>> Tôi xác nhận đây là sự cố khách quan</label>
        <div class="cb-note cb-note-blue">Mở lại bài: trong <?= THOI_GIAN_MO_LAI_PHUT ?> phút sau giờ hết, trước khi công bố điểm. Điểm cũ bị hủy; bài được chấm lại khi nộp. Hết giờ khi mất mạng: nộp đáp án đã lưu, gắn nhãn "Nộp tự động khi mất kết nối", chưa hiện điểm.</div>
        <div class="cb-btns">
          <a class="btn" href="<?= e($tao_link_su_co()) ?>">Hủy</a>
          <button class="btn btn-primary">Xác nhận xử lý</button>
        </div>
      </form>
    </div>

    <div class="panel">
      <div class="bar" style="margin:0 0 10px">
        <h3 style="margin:0">Lịch sử xử lý sự cố của ca</h3>
        <a class="btn btn-sm" href="<?= e('bien_ban.php?' . http_build_query(['ky' => $ma_ky_thi, 'ca' => $ma_ca_thi])) ?>">Tạo biên bản</a>
      </div>
      <?php if ($lich_su_su_co): ?>
      <div class="tbl-wrap"><table class="tbl wrapall"><thead><tr><th>Thời điểm</th><th>Sinh viên</th><th>Xử lý</th><th>Lý do</th><th>Người xử lý</th></tr></thead><tbody>
      <?php foreach ($lich_su_su_co as $su_co): ?>
        <tr>
          <td><?= e(date('H:i d/m', strtotime($su_co['thoi_diem']))) ?></td>
          <td><?= $su_co['sinh_vien_id'] ? e($su_co['sv_ten'] . ' (' . $su_co['sv_ma'] . ')') : '<span class="muted">Cả ca thi</span>' ?></td>
          <td><?= e($su_co['loai']) ?><?= $su_co['pham_vi'] === 'ca_thi' ? ' ' . badge('cả ca', 'orange') : '' ?></td>
          <td class="cb-text"><?= e($su_co['ly_do']) ?></td>
          <td><?= e($su_co['nx_ten'] ?? '–') ?></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
      <?php else: ?>
        <div class="empty">Ca thi này chưa có sự cố nào được xử lý.</div>
      <?php endif; ?>
      <div class="cb-note">Mỗi lần xử lý được lưu cùng người xử lý, lý do và thời điểm; không sửa hay xóa được.</div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php require ROOT . '/app/views/can_bo_bottom.php'; ?>
