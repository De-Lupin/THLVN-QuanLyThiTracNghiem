<?php
// Sinh viên gửi phản hồi / thắc mắc về đề thi (lưu vào bảng phan_hoi_de_thi).
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
$ky_thi_cua_toi = [];
foreach (sv_tat_ca_ky_thi($sv_id) as $kt) $ky_thi_cua_toi[(int)$kt['id']] = $kt['ten'];

$loi = '';
if (is_post()) {
    csrf_verify();
    $ma = (int)post('ma_ky_thi');
    $nd = post('noi_dung');
    if (!isset($ky_thi_cua_toi[$ma]))                        $loi = 'Hãy chọn kỳ thi.';
    elseif (mb_strlen($nd) < 10 || mb_strlen($nd) > 2000)    $loi = 'Nội dung phản hồi từ 10 đến 2000 ký tự.';
    else {
        q('INSERT INTO phan_hoi_de_thi (ky_thi_id, sinh_vien_id, noi_dung) VALUES (?,?,?)', [$ma, $sv_id, $nd]);
        log_action('Gửi phản hồi đề thi', (string)$ky_thi_cua_toi[$ma], $sv_id);
        flash('ok', 'Đã gửi phản hồi. Cảm ơn bạn!');
        sv_chuyen_trang('trang_chu.php');
    }
}
$chon = (int)($_POST['ma_ky_thi'] ?? $_GET['ma_ky_thi'] ?? 0);

$tieu_de_trang = 'Gửi phản hồi';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Gửi phản hồi / thắc mắc về đề thi</h2>
<?php if ($loi): ?><div class="thong_bao_loi"><?= e($loi) ?></div><?php endif; ?>
<form method="post">
    <?= csrf_field() ?>
    Kỳ thi:<br>
    <select name="ma_ky_thi" required>
        <option value="">Chọn kỳ thi</option>
        <?php foreach ($ky_thi_cua_toi as $id => $ten): ?><option value="<?= $id ?>"<?= $chon === $id ? ' selected' : '' ?>><?= e($ten) ?></option><?php endforeach; ?>
    </select><br>
    Nội dung:<br>
    <textarea name="noi_dung" rows="6" maxlength="2000" required><?= old('noi_dung') ?></textarea><br>
    <button class="nut nut_chinh">Gửi phản hồi</button> <a href="trang_chu.php">Quay lại</a>
</form>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
