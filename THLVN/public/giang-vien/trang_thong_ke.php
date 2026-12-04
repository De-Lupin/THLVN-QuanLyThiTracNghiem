<?php
declare(strict_types=1);

/**
 * Thống kê ngân hàng câu hỏi: cơ cấu mức độ, chất lượng, cảnh báo thiếu câu.
 * Được giang-vien.php gọi khi p = thong-ke.
 */

/** Đường dẫn của trang này, giữ môn và bộ lọc đang chọn. */
function gv_tk_url(int $mon, bool $chi, array $them = []): string
{
    $q = array_merge(['mon' => $mon ?: '', 'chi' => $chi ? 'ra_soat' : ''], $them);
    $q = array_filter($q, static fn($v) => $v !== '' && $v !== null);
    return 'giang-vien.php?' . http_build_query(['p' => 'thong-ke'] + $q);
}

function gv_trang_thong_ke(): void
{
$mons    = gv_mon_phan_cong();
$mon_ids = array_map(static fn($m) => (int)$m['id'], $mons);

$mon = (int)($_GET['mon'] ?? 0);
if (!in_array($mon, $mon_ids, true)) {
    $mon = 0;
}
$pham_vi     = $mon > 0 ? [$mon] : $mon_ids;   // chưa chọn môn: tính chung các môn phụ trách
$chi_ra_soat = ($_GET['chi'] ?? '') === 'ra_soat';
$trang       = max(1, (int)($_GET['trang'] ?? 1));

$co_cau = gv_tk_co_cau($pham_vi);
[$dong, $tong] = gv_tk_chat_luong($pham_vi, $chi_ra_soat, $trang);
$so_trang = max(1, (int)ceil($tong / GV_SO_DONG_TK));
if ($trang > $so_trang) {
    $trang = $so_trang;
    [$dong, $tong] = gv_tk_chat_luong($pham_vi, $chi_ra_soat, $trang);
}
$canh_bao = gv_tk_thieu_cau($pham_vi);


$mon_thieu_dau = $canh_bao['thieu'][0] ?? null;

$gv_active  = 'thong-ke';
$gv_tieu_de = 'Thống kê ngân hàng câu hỏi';
$gv_mo_ta   = 'Theo dõi cơ cấu mức độ và rà soát chất lượng câu hỏi.';
require ROOT . '/app/views/giang_vien_top.php';
?>

<form method="get" action="giang-vien.php" class="gv-card gv-loc">
    <input type="hidden" name="p" value="thong-ke">
    <label>Môn học phụ trách
        <select name="mon">
            <option value="">Chọn môn học</option>
            <?php foreach ($mons as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $mon === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['ten_mon']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="gv-btn gv-btn-chinh">Xem thống kê</button>
    <a href="giang-vien.php?p=thong-ke" class="gv-btn">Đặt lại</a>
</form>
<?php if ($mon === 0): ?>
    <p class="gv-ghi-chu">Chưa chọn môn: số liệu bên dưới tính chung cho tất cả môn bạn phụ trách.</p>
<?php endif; ?>

<h2 class="gv-tieu-muc">Cơ cấu câu hỏi theo mức độ</h2>
<div class="gv-3-cot">
    <?php foreach (GV_MUC_DO as $k => $ten): ?>
        <section class="gv-card">
            <h3 class="gv-tieu-the"><?= e($ten) ?></h3>
            <p class="gv-ghi-chu">Số lượng câu hỏi (đang hiện)</p>
            <div class="gv-so-lon"><?= (int)$co_cau[$k]['dang_dung'] ?></div>
            <?php if ($co_cau[$k]['da_an'] > 0): ?>
                <p class="gv-ghi-chu">Ngoài ra có <?= (int)$co_cau[$k]['da_an'] ?> câu đang ẩn</p>
            <?php endif; ?>
            <a class="gv-btn" href="giang-vien.php?p=ngan-hang&amp;<?= e(http_build_query(array_filter(['mon' => $mon ?: '', 'muc_do' => $k, 'trang_thai' => 'dang_dung']))) ?>">Xem câu hỏi</a>
        </section>
    <?php endforeach; ?>
</div>

<section class="gv-card">
    <div class="gv-card-dau">
        <h2>Chất lượng câu hỏi <small>(<?= (int)$tong ?>)</small></h2>
        <?php if ($chi_ra_soat): ?>
            <a class="gv-btn" href="<?= e(gv_tk_url($mon, false)) ?>">Xem tất cả câu</a>
        <?php else: ?>
            <a class="gv-btn" href="<?= e(gv_tk_url($mon, true)) ?>">Chỉ xem câu cần rà soát</a>
        <?php endif; ?>
    </div>
    <p class="gv-ghi-chu">Câu cần rà soát: có từ <?= GV_NGUONG_LUOT ?> lượt làm trở lên và tỉ lệ làm đúng dưới <?= GV_DUNG_THAP ?>% hoặc trên <?= GV_DUNG_CAO ?>%.</p>
    <div class="gv-cuon">
    <table class="gv-bang">
        <thead>
            <tr><th>Mã câu</th><th>Nội dung câu hỏi</th><th>Mức độ đã gán</th><th>Tỉ lệ trả lời đúng</th><th>Số lần dùng</th><th>Gợi ý rà soát</th></tr>
        </thead>
        <tbody>
        <?php if (!$dong): ?>
            <tr><td colspan="6" class="gv-trong"><?= $chi_ra_soat ? 'Không có câu nào cần rà soát.' : 'Chưa có câu hỏi nào.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($dong as $r): $ty_le = gv_tk_ty_le($r); $goi_y = gv_tk_goi_y($r); ?>
            <tr>
                <td><?= e($r['ma_cau']) ?></td>
                <td><?= e(mb_strimwidth((string)$r['noi_dung'], 0, 70, '…')) ?>
                    <?php if ($r['trang_thai'] === 'da_an'): ?><span class="gv-nhan gv-nhan-an">Đã ẩn</span><?php endif; ?></td>
                <td><?= e(GV_MUC_DO[$r['muc_do']] ?? $r['muc_do']) ?></td>
                <td><?= $ty_le === null ? 'Chưa có dữ liệu' : e($ty_le) . '% (' . (int)$r['so_dung'] . '/' . (int)$r['so_bai'] . ')' ?></td>
                <td><?= (int)$r['so_de'] ?></td>
                <td>
                    <?php if ($goi_y !== null): ?><div class="gv-goi-y"><?= e($goi_y) ?></div><?php endif; ?>
                    <a class="gv-btn gv-btn-nho" href="giang-vien.php?p=form&amp;id=<?= (int)$r['id'] ?>">Rà soát câu hỏi</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="gv-phan-trang">
        <?php if ($trang > 1): ?>
            <a class="gv-btn gv-btn-nho" href="<?= e(gv_tk_url($mon, $chi_ra_soat, ['trang' => $trang - 1])) ?>">Trang trước</a>
        <?php else: ?>
            <span class="gv-btn gv-btn-nho gv-tat">Trang trước</span>
        <?php endif; ?>
        <span>Trang <?= (int)$trang ?>/<?= (int)$so_trang ?></span>
        <?php if ($trang < $so_trang): ?>
            <a class="gv-btn gv-btn-nho" href="<?= e(gv_tk_url($mon, $chi_ra_soat, ['trang' => $trang + 1])) ?>">Trang sau</a>
        <?php else: ?>
            <span class="gv-btn gv-btn-nho gv-tat">Trang sau</span>
        <?php endif; ?>
    </div>
</section>

<section class="gv-card gv-thao-tac">
    <div class="gv-card-dau">
        <div>
            <h2>Cảnh báo thiếu câu theo mức độ</h2>
            <p class="gv-ghi-chu">Đối chiếu ngân hàng câu hỏi với ma trận đề mong muốn (ma trận của kỳ thi gần nhất mỗi môn).</p>
        </div>
        <div class="gv-hang">
            <a class="gv-btn" href="giang-vien.php?p=phong-thi<?= $mon ? '&amp;mon=' . (int)$mon : '' ?>">Kiểm tra ma trận đề</a>
            <a class="gv-btn gv-btn-chinh" href="giang-vien.php?p=form&amp;<?= e(http_build_query(array_filter([
                'mon' => $mon_thieu_dau['mon_id'] ?? ($mon ?: ''), 'muc_do' => $mon_thieu_dau['muc_do'] ?? ''
            ]))) ?>">Bổ sung câu hỏi</a>
        </div>
    </div>
    <?php if ($canh_bao['thieu']): ?>
        <div class="gv-canh-bao-khung gv-sai">
            <strong>Đang thiếu câu:</strong>
            <ul>
                <?php foreach ($canh_bao['thieu'] as $t): ?>
                    <li><?= e($t['ten_mon']) ?> – <?= e($t['ten_muc']) ?>: cần <?= (int)$t['can'] ?>, hiện có <?= (int)$t['co'] ?> (thiếu <?= (int)$t['thieu'] ?>)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php if ($canh_bao['du']): ?>
        <div class="gv-canh-bao-khung gv-ok">Đủ câu theo ma trận: <?= e(implode(', ', $canh_bao['du'])) ?>.</div>
    <?php endif; ?>
    <?php if ($canh_bao['chua_co_ky_thi']): ?>
        <div class="gv-canh-bao-khung">Chưa có ma trận đề để đối chiếu: <?= e(implode(', ', $canh_bao['chua_co_ky_thi'])) ?>. Hãy tạo kỳ thi ở mục Phòng thi.</div>
    <?php endif; ?>
</section>

<?php require ROOT . '/app/views/giang_vien_bottom.php'; ?>
<?php
}
