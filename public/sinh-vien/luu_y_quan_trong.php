<?php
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

$bai_lam = sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id);
if ($bai_lam && $bai_lam['nop_luc']) {
    if (sv_so_luot_da_nop($ma_ky_thi, $sv_id) >= (int)$ky_thi['so_lan_thi']) {
        sv_chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi);
    }
    $bai_lam = null;   // còn lượt thi: cho vào thi lượt mới
}
if ($ky_thi['trang_thai'] === 'da_khoa' && !$bai_lam) {
    flash('err', 'Kỳ thi đã bị khóa.');
    sv_chuyen_trang('trang_chu.php');
}
if ($bai_lam && !empty($bai_lam['bi_khoa'])) {
    flash('err', 'Bài thi của bạn đang bị tạm khóa. Vui lòng báo cán bộ coi thi.');
    sv_chuyen_trang('trang_chu.php');
}
if ($bai_lam) {
    sv_danh_dau_da_xac_nhan($ma_ky_thi, $sv_id);
    sv_chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi);
}

$thong_bao_loi = '';
if (is_post()) {
    csrf_verify();
    if (isset($_POST['da_doc_luu_y'])) {
        $giay_khoa = sv_giay_con_khoa_nhap_ma($ma_ky_thi, $sv_id);   // khóa lưu trong CSDL, không reset được bằng cách xóa cookie
        $ma_phong_chuan = trim((string)($ky_thi['ma_vao_phong'] ?? ''));
        $ma_da_nhap = strtoupper(trim((string)($_POST['ma_vao_phong'] ?? '')));

        if ($giay_khoa > 0) {
            $thong_bao_loi = 'Bạn đã nhập sai nhiều lần. Vui lòng thử lại sau ' . $giay_khoa . ' giây.';
        } elseif ($ma_phong_chuan === '' || hash_equals(strtoupper($ma_phong_chuan), $ma_da_nhap)) {
            sv_xoa_nhap_ma_sai($ma_ky_thi, $sv_id);
            sv_danh_dau_da_xac_nhan($ma_ky_thi, $sv_id);
            sv_chuyen_trang('phong_cho.php?ma_ky_thi=' . $ma_ky_thi);
        } else {
            sv_ghi_nhan_nhap_ma_sai($ma_ky_thi, $sv_id);
            $giay_khoa = sv_giay_con_khoa_nhap_ma($ma_ky_thi, $sv_id);
            $thong_bao_loi = $giay_khoa > 0
                ? 'Bạn đã nhập sai ' . SV_SO_LAN_NHAP_MA_TOI_DA . ' lần. Vui lòng thử lại sau ' . $giay_khoa . ' giây.'
                : 'Mã vào phòng thi không đúng.';
        }
    }
}

$tieu_de_trang = 'Lưu ý quan trọng';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Lưu ý quan trọng trước khi thi</h2>
<p>Kỳ thi: <b><?= e($ky_thi['ten']) ?></b> (<?= e(sv_ten_nhom_ky_thi($ky_thi['nhom'])) ?> · <?= e(sv_ten_loai_ky_thi($ky_thi['loai'])) ?>)<br>
Thời gian làm bài: <b><?= (int)$ky_thi['thoi_luong'] ?> phút</b> · Phòng thi: <b><?= e($ky_thi['ten_phong_thi'] ?? 'Chưa xếp ca') ?></b></p>

<fieldset>
<legend>Quy chế thi</legend>
<?php require ROOT . '/app/views/sinh_vien_quy_che.php'; ?>
</fieldset>

<?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= e($thong_bao_loi) ?></div><?php endif; ?>
<form method="post">
<?= csrf_field() ?>
<fieldset>
    <legend>Vào phòng chờ</legend>
    <input type="hidden" name="ma_ky_thi" value="<?= $ma_ky_thi ?>">
    <?php if (!empty($ky_thi['ma_vao_phong'])): ?>
        Mã vào phòng thi (do giáo viên hoặc cán bộ coi thi cung cấp):<br>
        <input type="text" name="ma_vao_phong" maxlength="20" autocomplete="off" required style="width:200px; text-transform:uppercase;"><br>
    <?php endif; ?>
    <label><input type="checkbox" name="da_doc_luu_y" value="1" required> Tôi đã đọc và đồng ý với các lưu ý trên.</label><br><br>
    <button class="nut nut_chinh" type="submit">Xác nhận và vào phòng chờ</button>
    <a href="trang_chu.php">Quay lại</a>
</fieldset>
</form>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
