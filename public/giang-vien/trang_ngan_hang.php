<?php
declare(strict_types=1);

/**
 * Ngân hàng câu hỏi: danh sách, lọc, chi tiết, ẩn / xóa / bật lại, xóa vĩnh viễn.
 * Được giang-vien.php gọi khi p = ngan-hang.
 */

function gv_trang_ngan_hang(): void
{
$mons    = gv_mon_phan_cong();
$mon_ids = array_map(static fn($m) => (int)$m['id'], $mons);

/* ---------- Xử lý thao tác (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = gv_giu_query((string)($_POST['back'] ?? ''));
    if (!gv_csrf_ok()) {
        gv_flash('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
        gv_chuyen_huong(gv_ve_ngan_hang($back));
    }
    $hd  = (string)($_POST['action'] ?? '');
    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];

    if (!$ids) {
        gv_flash('loi', 'Hãy chọn ít nhất một câu hỏi.');
    } elseif ($hd === 'an') {
        $n = gv_doi_trang_thai($ids, 'da_an', $mon_ids);
        gv_flash($n ? 'ok' : 'loi', $n ? "Đã ẩn $n câu hỏi." : 'Không có câu hỏi nào được ẩn.');
        gv_ghi_nhat_ky('Ẩn câu hỏi', "Ẩn $n câu hỏi");
    } elseif ($hd === 'hien') {
        $n = gv_doi_trang_thai($ids, 'dang_dung', $mon_ids);
        gv_flash($n ? 'ok' : 'loi', $n ? "Đã bật lại $n câu hỏi." : 'Không có câu hỏi nào được bật lại.');
        gv_ghi_nhat_ky('Bật lại câu hỏi', "Bật lại $n câu hỏi");
    } elseif ($hd === 'xoa') {
        $n = gv_doi_trang_thai($ids, 'da_xoa', $mon_ids);
        gv_flash($n ? 'ok' : 'loi', $n ? "Đã chuyển $n câu hỏi vào mục Đã xóa (có thể bật lại)." : 'Không có câu hỏi nào được xóa.');
        gv_ghi_nhat_ky('Xóa tạm câu hỏi', "Xóa $n câu hỏi");
    } elseif ($hd === 'xoa_vinh_vien') {
        $xn = mb_strtoupper(trim((string)($_POST['xac_nhan'] ?? '')));
        if (!in_array($xn, ['XÓA', 'XOA'], true)) {
            gv_flash('loi', 'Hãy nhập đúng chữ "XÓA" để xác nhận xóa vĩnh viễn.');
        } else {
            [$da_xoa, $bo_qua] = gv_xoa_vinh_vien($ids, $mon_ids);
            $tb = "Đã xóa vĩnh viễn $da_xoa câu hỏi.";
            if ($bo_qua > 0) {
                $tb .= " Bỏ qua $bo_qua câu đã dùng trong đề thi (câu đã dùng chỉ có thể ẩn).";
            }
            gv_flash($da_xoa ? 'ok' : 'loi', $tb);
            gv_ghi_nhat_ky('cau_hoi.xoa_vinh_vien', "Xóa vĩnh viễn $da_xoa câu hỏi");
        }
    } else {
        gv_flash('loi', 'Thao tác không hợp lệ.');
    }
    gv_chuyen_huong(gv_ve_ngan_hang($back));
}

/* ---------- Hiển thị (GET) ---------- */
$loc = gv_doc_loc($_GET);
[$dong, $tong] = gv_danh_sach($loc, $mon_ids);
$so_trang = max(1, (int)ceil($tong / GV_SO_DONG));
if ($loc['trang'] > $so_trang) {
    $loc['trang'] = $so_trang;
    [$dong, $tong] = gv_danh_sach($loc, $mon_ids);
}

$xem = null;
$xem_dap_an = [];
$xem_sd = null;
$id_xem = (int)($_GET['xem'] ?? 0);
if ($id_xem > 0) {
    $xem = gv_lay_cau_hoi($id_xem, $mon_ids);
    if ($xem !== null) {
        $xem_dap_an = gv_dap_an($id_xem);
        $xem_sd = gv_su_dung([$id_xem])[$id_xem];
    }
}
$back_hien_tai = (string)($_SERVER['QUERY_STRING'] ?? '');

$gv_active   = 'ngan-hang';
$gv_tieu_de  = 'Ngân hàng câu hỏi';
$gv_mo_ta    = 'Tra cứu, xem chi tiết và quản lý câu hỏi thuộc môn phụ trách.';
require ROOT . '/app/views/giang_vien_top.php';
?>

<?php if (($_GET['chon'] ?? '') === 'sua'): ?>
    <div class="gv-thong-bao gv-thong-bao-ok" role="status">Chọn một câu hỏi trong danh sách rồi bấm “Sửa”.</div>
<?php endif; ?>
<form method="get" action="giang-vien.php" class="gv-card gv-loc">
    <input type="hidden" name="p" value="ngan-hang">
    <label>Môn học
        <select name="mon">
            <option value="">Chọn môn học</option>
            <?php foreach ($mons as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $loc['mon'] === (int)$m['id'] ? 'selected' : '' ?>><?= gv_e($m['ten_mon']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Mức độ
        <select name="muc_do">
            <option value="">Chọn mức độ</option>
            <?php foreach (GV_MUC_DO as $k => $ten): ?>
                <option value="<?= gv_e($k) ?>" <?= $loc['muc_do'] === $k ? 'selected' : '' ?>><?= gv_e($ten) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Trạng thái
        <select name="trang_thai">
            <option value="">Chọn trạng thái</option>
            <?php foreach (GV_TRANG_THAI as $k => $ten): ?>
                <option value="<?= gv_e($k) ?>" <?= $loc['trang_thai'] === $k ? 'selected' : '' ?>><?= gv_e($ten) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="gv-rong">Tìm theo nội dung câu hỏi
        <input type="text" name="q" value="<?= gv_e($loc['q']) ?>" maxlength="100" placeholder="Nhập từ khóa...">
    </label>
    <button type="submit" class="gv-btn gv-btn-chinh">Lọc</button>
    <a href="giang-vien.php?p=ngan-hang" class="gv-btn">Đặt lại</a>
</form>

<div class="gv-luoi">
    <div class="gv-cot-trai">
        <form method="post" action="giang-vien.php?p=ngan-hang" id="form-bulk">
            <?= gv_csrf_field() ?>
            <input type="hidden" name="back" value="<?= gv_e($back_hien_tai) ?>">

            <section class="gv-card">
                <div class="gv-card-dau">
                    <h2>Danh sách câu hỏi <small>(<?= (int)$tong ?>)</small></h2>
                    <a href="giang-vien.php?p=form" class="gv-btn gv-btn-chinh">Thêm câu hỏi</a>
                </div>
                <div class="gv-cuon">
                <table class="gv-bang">
                    <thead>
                        <tr><th></th><th>Mã câu</th><th>Nội dung</th><th>Môn học</th><th>Mức độ</th><th>Ngày tạo</th><th>Trạng thái</th><th>Chi tiết</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$dong): ?>
                        <tr><td colspan="8" class="gv-trong">Không có câu hỏi nào phù hợp.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($dong as $r): ?>
                        <tr class="<?= $id_xem === (int)$r['id'] ? 'gv-dong-chon' : '' ?>">
                            <td><input type="checkbox" class="chon-cau" name="ids[]" value="<?= (int)$r['id'] ?>" aria-label="Chọn câu <?= gv_e($r['ma_cau']) ?>"></td>
                            <td><?= gv_e($r['ma_cau']) ?></td>
                            <td><?= gv_e(mb_strimwidth((string)$r['noi_dung'], 0, 70, '…')) ?></td>
                            <td><?= gv_e($r['ten_mon']) ?></td>
                            <td><?= gv_e(GV_MUC_DO[$r['muc_do']] ?? $r['muc_do']) ?></td>
                            <td><?= gv_e(date('d/m/Y', strtotime((string)$r['ngay_tao']))) ?></td>
                            <td><span class="gv-nhan gv-nhan-<?= gv_e($r['trang_thai']) ?>"><?= gv_e(GV_TRANG_THAI[$r['trang_thai']] ?? $r['trang_thai']) ?></span></td>
                            <td class="gv-nowrap">
                                <a class="gv-btn gv-btn-nho" href="<?= gv_e(gv_url($loc, ['xem' => (int)$r['id']])) ?>">Xem</a>
                                <?php if ($r['trang_thai'] !== 'da_xoa'): ?>
                                    <a class="gv-btn gv-btn-nho gv-btn-chinh" href="giang-vien.php?p=form&amp;id=<?= (int)$r['id'] ?>">Sửa</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <div class="gv-phan-trang">
                    <?php if ($loc['trang'] > 1): ?>
                        <a class="gv-btn gv-btn-nho" href="<?= gv_e(gv_url($loc, ['trang' => $loc['trang'] - 1])) ?>">Trang trước</a>
                    <?php else: ?>
                        <span class="gv-btn gv-btn-nho gv-tat">Trang trước</span>
                    <?php endif; ?>
                    <span>Trang <?= (int)$loc['trang'] ?>/<?= (int)$so_trang ?></span>
                    <?php if ($loc['trang'] < $so_trang): ?>
                        <a class="gv-btn gv-btn-nho" href="<?= gv_e(gv_url($loc, ['trang' => $loc['trang'] + 1])) ?>">Trang sau</a>
                    <?php else: ?>
                        <span class="gv-btn gv-btn-nho gv-tat">Trang sau</span>
                    <?php endif; ?>
                </div>
            </section>

            <section class="gv-card gv-thao-tac">
                <h2>Thao tác với câu hỏi đã chọn</h2>
                <div class="gv-hang">
                    <button type="button" class="gv-btn" id="chon-tat-ca">Chọn tất cả</button>
                    <button type="submit" class="gv-btn" name="action" value="an">Ẩn đã chọn</button>
                    <button type="submit" class="gv-btn" name="action" value="xoa" data-xac-nhan="Chuyển các câu đã chọn vào mục Đã xóa?">Xóa đã chọn</button>
                    <button type="submit" class="gv-btn" name="action" value="hien">Bật lại đã chọn</button>
                </div>
                <p class="gv-ghi-chu">Xóa hẳn câu chưa dùng · Xác nhận hai bước</p>
                <div class="gv-hang">
                    <button type="button" class="gv-btn" id="btn-xac-nhan-xoa">Xác nhận xóa</button>
                    <span>→</span>
                    <input type="text" id="xac-nhan-text" name="xac_nhan" placeholder='Nhập "XÓA" để xác nhận' autocomplete="off" disabled>
                    <button type="submit" class="gv-btn gv-btn-nguy" id="btn-xoa-vinh-vien" name="action" value="xoa_vinh_vien" disabled>Xóa vĩnh viễn</button>
                    <small class="gv-ghi-chu">Câu đã dùng: chỉ ẩn</small>
                </div>
            </section>
        </form>
    </div>

    <aside class="gv-cot-phai">
        <section class="gv-card">
            <h2>Chi tiết câu hỏi</h2>
            <?php if ($xem === null): ?>
                <p class="gv-trong">Chọn một câu hỏi trong danh sách và bấm “Xem”.</p>
            <?php else: ?>
                <p class="gv-ghi-chu"><?= gv_e($xem['ma_cau']) ?> · <?= gv_e($xem['ten_mon']) ?> · <?= gv_e(GV_MUC_DO[$xem['muc_do']] ?? '') ?>
                    <span class="gv-nhan gv-nhan-<?= gv_e($xem['trang_thai']) ?>"><?= gv_e(GV_TRANG_THAI[$xem['trang_thai']] ?? '') ?></span></p>

                <h3>Nội dung đầy đủ</h3>
                <div class="gv-khung"><?= nl2br(gv_e($xem['noi_dung'])) ?></div>

                <?php if (!empty($xem['hinh_anh'])): ?>
                    <a class="gv-btn" href="<?= gv_e(gv_url_anh($xem['hinh_anh'])) ?>" target="_blank" rel="noopener">Xem hình minh họa</a>
                <?php else: ?>
                    <span class="gv-btn gv-tat">Xem hình minh họa</span>
                <?php endif; ?>

                <h3>Các đáp án · Đánh dấu đáp án đúng</h3>
                <ul class="gv-dap-an">
                    <?php foreach ($xem_dap_an as $i => $da): ?>
                        <li class="<?= $da['la_dung'] ? 'gv-dung' : '' ?>">
                            <span><?= gv_e(chr(65 + $i)) ?>.</span> <?= gv_e($da['noi_dung']) ?>
                            <?= $da['la_dung'] ? '<strong> ✓ Đáp án đúng</strong>' : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <h3>Giải thích đáp án</h3>
                <div class="gv-khung"><?= $xem['giai_thich'] !== null && $xem['giai_thich'] !== '' ? nl2br(gv_e($xem['giai_thich'])) : '<em>Chưa có giải thích.</em>' ?></div>

                <p class="gv-ghi-chu">Số lần dùng trong đề thi: <strong><?= (int)$xem_sd['so_de'] ?></strong></p>
                <p class="gv-ghi-chu">Tỉ lệ sinh viên làm đúng:
                    <strong><?= $xem_sd['so_bai'] > 0 ? gv_e(round($xem_sd['so_dung'] * 100 / $xem_sd['so_bai'])) . '% (' . (int)$xem_sd['so_bai'] . ' lượt làm)' : 'Chưa có dữ liệu' ?></strong></p>

                <?php $dang_hien = $xem['trang_thai'] === 'dang_dung'; $da_xoa = $xem['trang_thai'] === 'da_xoa'; ?>
                <div class="gv-hang gv-nut-chi-tiet">
                    <?php if ($da_xoa): ?>
                        <span class="gv-btn gv-tat">Sửa</span>
                    <?php else: ?>
                        <a class="gv-btn gv-btn-chinh" href="giang-vien.php?p=form&amp;id=<?= (int)$xem['id'] ?>">Sửa</a>
                    <?php endif; ?>
                    <?php foreach ([['an', 'Ẩn', $dang_hien, ''], ['xoa', 'Xóa', !$da_xoa, 'Chuyển câu hỏi này vào mục Đã xóa?'], ['hien', 'Bật lại', !$dang_hien, '']] as [$hd, $ten, $bat, $hoi]): ?>
                        <form method="post" action="giang-vien.php?p=ngan-hang" class="gv-form-dong">
                            <?= gv_csrf_field() ?>
                            <input type="hidden" name="back" value="<?= gv_e($back_hien_tai) ?>">
                            <input type="hidden" name="ids[]" value="<?= (int)$xem['id'] ?>">
                            <button type="submit" class="gv-btn" name="action" value="<?= gv_e($hd) ?>"
                                <?= $bat ? '' : 'disabled' ?>
                                <?= $hoi !== '' ? 'data-xac-nhan="' . gv_e($hoi) . '"' : '' ?>><?= gv_e($ten) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</div>

<script src="<?= gv_e(url('assets/js/giang_vien_ngan_hang.js')) ?>"></script>
<?php require ROOT . '/app/views/giang_vien_bottom.php'; ?>
<?php
}
