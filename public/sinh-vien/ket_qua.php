<?php
// Kết quả bài thi: điểm (nếu đã công bố), xem lại đáp án (nếu kỳ thi cho phép), nút thi lại (nếu còn lượt).
require_once __DIR__ . '/../../app/sinh_vien.php';
$sinh_vien = require_role('sinh_vien');
$sv_id = (int)$sinh_vien['id'];
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);

sv_nop_tu_dong_het_han($ma_ky_thi);
$ky_thi = sv_lay_ky_thi($ma_ky_thi, $sv_id);
$luot = $ky_thi ? sv_lay_luot_thi_hien_tai($ma_ky_thi, $sv_id) : null;
if (!$ky_thi || !$luot) {
    flash('err', 'Không tìm thấy kết quả của kỳ thi này.');
    sv_chuyen_trang('trang_chu.php');
}
if (!$luot['nop_luc']) sv_chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi);

$tong_cau = (int)fetch_val('SELECT COUNT(*) FROM de_thi_cau_hoi WHERE ky_thi_id = ?', [$ma_ky_thi]) ?: (int)$ky_thi['so_cau'];
$tu_dong_mat_mang = ($luot['nop_kieu'] ?? '') === 'mat_ket_noi';
$hien_diem = !$tu_dong_mat_mang && !empty($ky_thi['cong_bo_diem']);
$con_luot = sv_so_luot_da_nop($ma_ky_thi, $sv_id) < (int)$ky_thi['so_lan_thi'] && $ky_thi['trang_thai'] === 'da_duyet' && sv_duoc_phep_vao_thi($ky_thi);

// Chỉ cho xem đáp án khi đã công bố điểm VÀ tất cả các ca thi của kỳ thi đã kết thúc (tránh lộ đề cho ca sau)
$cho_xem_dap_an = $hien_diem && !empty($ky_thi['xem_dap_an']);
$cho_ca_cuoi = $cho_xem_dap_an && !sv_da_het_tat_ca_ca_thi($ma_ky_thi) && $ky_thi['trang_thai'] !== 'da_khoa';
$chi_tiet = [];
if ($cho_xem_dap_an && !$cho_ca_cuoi) {
    $chi_tiet = fetch_all(
        'SELECT c.id, c.noi_dung, c.giai_thich, b.dap_an_id, b.dung,
                (SELECT d.noi_dung FROM dap_an d WHERE d.cau_hoi_id = c.id AND d.dung = 1 ORDER BY d.thu_tu LIMIT 1) AS dap_an_dung,
                (SELECT d.noi_dung FROM dap_an d WHERE d.id = b.dap_an_id) AS dap_an_chon
         FROM de_thi_cau_hoi dt JOIN cau_hoi c ON c.id = dt.cau_hoi_id
         LEFT JOIN bai_lam_chi_tiet b ON b.cau_hoi_id = c.id AND b.luot_thi_id = ?
         WHERE dt.ky_thi_id = ?',
        [(int)$luot['id'], $ma_ky_thi]
    );
    // Sắp xếp đúng thứ tự câu hỏi sinh viên đã thấy lúc làm bài (kể cả khi đề xáo trộn)
    $thu_tu = [];
    foreach (sv_ds_cau_hoi_de($ky_thi, $sv_id) as $vt => $c) { $thu_tu[(int)$c['id']] = $vt; }
    usort($chi_tiet, static fn($a, $b) => ($thu_tu[(int)$a['id']] ?? PHP_INT_MAX) <=> ($thu_tu[(int)$b['id']] ?? PHP_INT_MAX));
}

$tieu_de_trang = 'Kết quả bài thi';
require ROOT . '/app/views/sinh_vien_top.php';
?>
<h2>Kết quả: <?= e($ky_thi['ten']) ?></h2>
<fieldset>
    <legend>Bài làm của bạn</legend>
    <p>Nộp lúc: <b><?= e(sv_dinh_dang_thoi_gian($luot['nop_luc'])) ?></b> ·
       Hình thức: <?= e(['thu_cong' => 'Tự nộp', 'het_gio' => 'Hết giờ, hệ thống tự nộp', 'mat_ket_noi' => 'Tự nộp khi mất kết nối'][$luot['nop_kieu'] ?? 'thu_cong'] ?? 'Tự nộp') ?></p>
    <?php if ($hien_diem): ?>
        <div class="so_lon"><?= number_format((float)$luot['diem'], 2) ?> / 10</div>
        <p>Số câu đúng: <b><?= (int)$luot['so_cau_dung'] ?>/<?= $tong_cau ?></b></p>
    <?php elseif ($tu_dong_mat_mang): ?>
        <p class="thong_bao_loi">Bài được nộp tự động khi mất kết nối nên chưa hiển thị điểm. Vui lòng liên hệ cán bộ coi thi.</p>
    <?php else: ?>
        <p><span class="huy_hieu huy_hieu_cam">Chưa công bố</span> Điểm sẽ hiển thị khi người tổ chức kỳ thi công bố.</p>
    <?php endif; ?>
    <?php if ($con_luot): ?><a class="nut nut_chinh" href="luu_y_quan_trong.php?ma_ky_thi=<?= $ma_ky_thi ?>">Thi lại</a><?php endif; ?>
    <a href="gui_phan_hoi.php?ma_ky_thi=<?= $ma_ky_thi ?>">Gửi phản hồi về đề thi</a>
</fieldset>

<?php if ($cho_ca_cuoi): ?>
<p><span class="huy_hieu huy_hieu_cam">Chưa mở xem đáp án</span> Bạn chỉ xem lại được đáp án sau khi tất cả các ca thi của kỳ thi này kết thúc.</p>
<?php endif; ?>
<?php if ($chi_tiet): ?>
<fieldset>
    <legend>Xem lại đáp án</legend>
    <?php foreach ($chi_tiet as $i => $c): ?>
        <div class="dong_danh_sach">
            <b>Câu <?= $i + 1 ?>.</b> <?= nl2br(e($c['noi_dung'])) ?><br>
            Bạn chọn: <?= $c['dap_an_chon'] !== null ? e($c['dap_an_chon']) : '<i>(bỏ trống)</i>' ?>
            <span class="huy_hieu <?= (int)$c['dung'] ? 'huy_hieu_xanh_la' : 'huy_hieu_cam' ?>"><?= (int)$c['dung'] ? 'Đúng' : 'Sai' ?></span><br>
            Đáp án đúng: <b><?= e($c['dap_an_dung']) ?></b>
            <?php if (!empty($c['giai_thich'])): ?><br><span class="chu_phu">Giải thích: <?= e($c['giai_thich']) ?></span><?php endif; ?>
        </div>
    <?php endforeach; ?>
</fieldset>
<?php endif; ?>
<a href="trang_chu.php">Quay lại trang chủ</a>
<?php require ROOT . '/app/views/sinh_vien_bottom.php'; ?>
