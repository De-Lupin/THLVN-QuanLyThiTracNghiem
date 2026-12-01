<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$thong_bao_loi = '';
$thong_bao_tot = '';

// Chỉ phản hồi về các kỳ thi đã đến giờ hoặc đã diễn ra
$ky_thi_co_the_phan_hoi = [];
foreach (lay_tat_ca_ky_thi_cua_sinh_vien($ket_noi, $sinh_vien['ma']) as $ky_thi) {
    if (phan_loai_ky_thi_cua_sinh_vien($ky_thi) !== 'sap_toi') { $ky_thi_co_the_phan_hoi[$ky_thi['ma']] = $ky_thi; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ma_ky_thi = (int)($_POST['ma_ky_thi'] ?? 0);
    $noi_dung = trim($_POST['noi_dung'] ?? '');
    if (!isset($ky_thi_co_the_phan_hoi[$ma_ky_thi])) {
        $thong_bao_loi = 'Vui lòng chọn kỳ thi.';
    } elseif ($noi_dung === '') {
        $thong_bao_loi = 'Vui lòng nhập nội dung phản hồi.';
    } else {
        $ket_noi->prepare("INSERT INTO phan_hoi_de_thi (ma_ky_thi, ma_sinh_vien, noi_dung, ngay_gui) VALUES (?, ?, ?, ?)")
                ->execute([$ma_ky_thi, $sinh_vien['ma'], $noi_dung, date('Y-m-d H:i:s')]);
        $thong_bao_tot = 'Đã gửi phản hồi.';
    }
}

$cau_lenh = $ket_noi->prepare(
    "SELECT phan_hoi_de_thi.*, ky_thi.ten_ky_thi FROM phan_hoi_de_thi
     JOIN ky_thi ON ky_thi.ma = phan_hoi_de_thi.ma_ky_thi
     WHERE phan_hoi_de_thi.ma_sinh_vien = ? ORDER BY phan_hoi_de_thi.ngay_gui DESC"
);
$cau_lenh->execute([$sinh_vien['ma']]);
$phan_hoi_da_gui = $cau_lenh->fetchAll();

$tieu_de_trang = 'Phản hồi về đề thi';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Gửi phản hồi / thắc mắc về đề thi</h2>
<?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= lam_sach($thong_bao_loi) ?></div><?php endif; ?>
<?php if ($thong_bao_tot): ?><div class="thong_bao_tot"><?= lam_sach($thong_bao_tot) ?></div><?php endif; ?>
<form method="post">
<fieldset>
    <legend>Phản hồi mới</legend>
    Kỳ thi:<br>
    <select name="ma_ky_thi" required>
        <option value="">-- Chọn kỳ thi --</option>
        <?php foreach ($ky_thi_co_the_phan_hoi as $ky_thi): ?>
            <option value="<?= $ky_thi['ma'] ?>"><?= lam_sach($ky_thi['ten_ky_thi']) ?></option>
        <?php endforeach; ?>
    </select><br>
    Nội dung:<br><textarea name="noi_dung" rows="4" required></textarea><br>
    <button class="nut nut_chinh" type="submit">Gửi phản hồi</button>
</fieldset>
</form>
<fieldset>
    <legend>Phản hồi đã gửi</legend>
    <?php foreach ($phan_hoi_da_gui as $phan_hoi): ?>
        <div class="dong_danh_sach">
            <b><?= lam_sach($phan_hoi['ten_ky_thi']) ?></b> <span class="chu_phu"><?= dinh_dang_thoi_gian($phan_hoi['ngay_gui']) ?></span><br>
            <?= nl2br(lam_sach($phan_hoi['noi_dung'])) ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$phan_hoi_da_gui): ?>Chưa gửi phản hồi nào.<?php endif; ?>
</fieldset>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
