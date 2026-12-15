<?php
// Phòng thi: làm bài, tự lưu từng câu, nộp bài. Hết giờ thì JS tự nộp; quá hạn mà không nộp thì máy chủ tự nộp.
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? $_POST['ma_ky_thi'] ?? 0);

sv_nop_tu_dong_het_han($ma_ky_thi);
$ky_thi = sv_lay_ky_thi($ma_ky_thi, $sv_id);
if (!$ky_thi) {
    flash('err', 'Bạn không có trong danh sách của kỳ thi này hoặc kỳ thi chưa mở.');
    sv_chuyen_trang('trang_chu.php');
}
if (!sv_da_xac_nhan_vao_thi($ma_ky_thi, $sv_id)) {
    sv_chuyen_trang('luu_y_quan_trong.php?ma_ky_thi=' . $ma_ky_thi);
}

$luot = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
if ($luot && $luot['nop_luc']) $luot = null;      // lượt cũ đã nộp: chỉ xét lượt đang làm

// ----- Nộp bài -----
if (is_post()) {
    csrf_verify();
    if ($luot) {
        $kieu = post('nop_kieu') === 'het_gio' && time() >= sv_han_nop($luot, $ky_thi) - 5 ? 'het_gio' : 'thu_cong';
        sv_cham_diem_luot_thi($luot, $ky_thi, $kieu);
        log_action('Nộp bài thi', (string)$ky_thi['ma'], $sv_id);
    }
    sv_chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi);
}

// ----- Vào thi lần đầu (hoặc lượt mới) -----
if (!$luot) {
    if (sv_so_luot_da_nop($ma_ky_thi, $sv_id) >= (int)$ky_thi['so_lan_thi']) {
        sv_chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi);
    }
    if (!sv_duoc_phep_vao_thi($ky_thi)) {
        flash('warn', 'Chưa thể vào phòng thi: ' . (sv_ly_do_chua_vao_thi($ky_thi) ?: 'bạn chưa đủ điều kiện vào thi.'));
        sv_chuyen_trang('phong_cho.php?ma_ky_thi=' . $ma_ky_thi);
    }
    // Khóa theo (kỳ thi, sinh viên): mở 2 tab cùng lúc chỉ tạo được 1 lượt thi
    $ten_khoa = 'luot_thi_' . $ma_ky_thi . '_' . $sv_id;
    q('SELECT GET_LOCK(?, 10)', [$ten_khoa]);
    try {
        $luot = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
        if (!$luot || $luot['nop_luc']) {
            q('INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, lan_thi, bat_dau, ket_noi_cuoi) VALUES (?,?,?,?,NOW(),NOW())',
              [$ma_ky_thi, $ky_thi['ca_thi_id'] ?: null, $sv_id, sv_so_luot_da_nop($ma_ky_thi, $sv_id) + 1]);
            log_action('Bắt đầu làm bài', (string)$ky_thi['ma'], $sv_id);
        }
    } finally {
        q('SELECT RELEASE_LOCK(?)', [$ten_khoa]);
    }
    $luot = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
} else {
    // Vào lại sau khi mất kết nối (im lặng quá 60 giây) mới tính là một lần vào lại; quá 3 lần thì tạm khóa
    if (!empty($luot['bi_khoa'])) {
        flash('err', 'Bài thi của bạn đang bị tạm khóa. Vui lòng báo cán bộ coi thi.');
        sv_chuyen_trang('trang_chu.php');
    }
    $im_lang = empty($luot['ket_noi_cuoi']) ? 0 : time() - strtotime((string)$luot['ket_noi_cuoi']);
    if ($im_lang > 60) {
        q('UPDATE luot_thi SET so_lan_vao_lai = so_lan_vao_lai + 1, bi_khoa = IF(so_lan_vao_lai > 3, 1, 0) WHERE id = ?', [(int)$luot['id']]);
        $luot = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
        if (!empty($luot['bi_khoa'])) {
            flash('err', 'Bạn đã vào lại quá nhiều lần nên bài thi bị tạm khóa. Vui lòng báo cán bộ coi thi.');
            sv_chuyen_trang('trang_chu.php');
        }
    }
    sv_ghi_nhan_ket_noi($luot);
}

$con_lai = max(0, sv_han_nop($luot, $ky_thi) - time());
$cau_hois = sv_ds_cau_hoi_de($ky_thi, $sv_id);
$da_chon = [];
foreach (fetch_all('SELECT cau_hoi_id, dap_an_id, danh_dau_xem_lai FROM bai_lam_chi_tiet WHERE luot_thi_id = ?', [(int)$luot['id']]) as $r) {
    $da_chon[(int)$r['cau_hoi_id']] = $r;
}
$tong = count($cau_hois);

$tieu_de_trang = 'Làm bài thi';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2><?= e($ky_thi['ten']) ?></h2>
<?php if (!$cau_hois): ?>
    <div class="thong_bao_loi">Kỳ thi chưa có câu hỏi. Vui lòng báo cán bộ coi thi.</div>
    <a href="trang_chu.php">Quay lại trang chủ</a>
<?php else: ?>
<div id="exam-app" data-total="<?= $tong ?>" data-remaining="<?= $con_lai ?>" data-exam-id="<?= $ma_ky_thi ?>"
     data-save-url="<?= e(url('sinh-vien/luu_cau_tra_loi.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
    <div class="ben_trai_bai_thi">
        <?php foreach ($cau_hois as $i => $c): $so = $i + 1; $cid = (int)$c['id']; $cu = $da_chon[$cid] ?? null; ?>
        <div class="khung_cau_hoi" id="cau_<?= $so ?>" data-so-cau="<?= $so ?>" data-ma-cau-hoi="<?= $cid ?>">
            <b>Câu <?= $so ?>/<?= $tong ?></b>
            <p><?= nl2br(e($c['noi_dung'])) ?></p>
            <?php if (!empty($c['hinh_anh'])): ?><p><img src="<?= e(url('assets/img/cau-hoi/' . $c['hinh_anh'])) ?>" alt="Hình minh họa" style="max-width:100%"></p><?php endif; ?>
            <?php foreach ($c['dap_an'] as $k => $da): ?>
                <label class="lua_chon"><input type="radio" name="dap_an_<?= $cid ?>" value="<?= (int)$da['id'] ?>"<?= $cu && (int)$cu['dap_an_id'] === (int)$da['id'] ? ' checked' : '' ?>>
                    <?= e(chr(65 + $k)) ?>. <?= e($da['noi_dung']) ?></label>
            <?php endforeach; ?>
            <label><input type="checkbox" class="danh_dau_xem_lai"<?= $cu && (int)$cu['danh_dau_xem_lai'] ? ' checked' : '' ?>> Đánh dấu xem lại</label>
            <p>
                <button type="button" class="nut" data-nav-delta="-1">‹ Câu trước</button>
                <button type="button" class="nut" data-nav-delta="1">Câu sau ›</button>
            </p>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="danh_sach_cau">
        <div>Thời gian còn lại</div>
        <div class="thoi_gian_con_lai" id="thoi_gian_con_lai">--:--</div>
        <p id="so_cau_da_tra_loi" class="chu_phu"></p>
        <div>
            <?php for ($n = 1; $n <= $tong; $n++): ?><button type="button" class="nut_cau" id="nut_cau_<?= $n ?>" data-jump-cau="<?= $n ?>"><?= $n ?></button><?php endfor; ?>
        </div>
        <p id="trang_thai_luu" class="chu_phu"></p>
        <form method="post" id="form_nop_bai">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_ky_thi" value="<?= $ma_ky_thi ?>">
            <input type="hidden" name="nop_kieu" value="thu_cong">
            <button type="submit" class="nut nut_chinh">Nộp bài</button>
        </form>
    </div>
    <div class="xoa_float"></div>
</div>
<script src="<?= e(url('assets/js/sinh_vien_lam_bai.js')) ?>"></script>
<?php endif; ?>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
