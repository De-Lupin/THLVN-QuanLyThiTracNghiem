<?php
// Các thành phần giao diện dùng chung: phân trang, biểu đồ, xuất file CSV.

/* ===== Phân trang ===== */

/** Tính thông tin trang hiện tại. $tong = tổng số dòng. Dùng 'offset' và 'per' trong câu LIMIT. */
function paginate(int $tong, int $moiTrang = PER_PAGE): array
{
    $soTrang = max(1, (int)ceil($tong / $moiTrang));
    $trang = min(max(1, (int)($_GET['trang'] ?? 1)), $soTrang);
    return ['page' => $trang, 'pages' => $soTrang, 'per' => $moiTrang, 'offset' => ($trang - 1) * $moiTrang, 'total' => $tong];
}

/** Các nút Trước 1 2 3 Sau (giữ nguyên các bộ lọc đang chọn). */
function pager_html(array $pg): string
{
    if ($pg['pages'] <= 1) return '';

    // Hàm nhỏ tạo 1 nút
    $nut = function (int $trang, string $nhan, bool $dangChon = false, bool $khoa = false) {
        if ($khoa) return '<span class="pg disabled">' . $nhan . '</span>';
        $link = '?' . http_build_query(array_merge($_GET, ['trang' => $trang]));
        return '<a class="pg' . ($dangChon ? ' active' : '') . '" href="' . e($link) . '">' . $nhan . '</a>';
    };

    $html = '<div class="pager">' . $nut($pg['page'] - 1, 'Trước', false, $pg['page'] <= 1);
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) {
        $html .= $nut($i, (string)$i, $i === $pg['page']);
    }
    return $html . $nut($pg['page'] + 1, 'Sau', false, $pg['page'] >= $pg['pages']) . '</div>';
}

/** Dòng chữ "Hiển thị 1-10 trong tổng số 25 tài khoản". */
function pager_info(array $pg, string $doiTuong): string
{
    if ($pg['total'] === 0) return 'Không có ' . $doiTuong . ' nào.';
    $tu = $pg['offset'] + 1;
    $den = min($pg['total'], $pg['offset'] + $pg['per']);
    return "Hiển thị $tu-$den trong tổng số " . number_format($pg['total'], 0, ',', '.') . " $doiTuong";
}

/* ===== Biểu đồ vẽ bằng SVG (không cần thư viện ngoài) ===== */

/** Khung trống có dấu X (giống bản phác thảo) khi chưa có dữ liệu. */
function empty_box(int $cao = 200): string
{
    return '<svg class="ph" viewBox="0 0 400 ' . $cao . '" preserveAspectRatio="none" height="' . $cao . '">'
         . '<rect x="1" y="1" width="398" height="' . ($cao - 2) . '" fill="#fff" stroke="#333"/>'
         . '<line x1="1" y1="1" x2="399" y2="' . ($cao - 1) . '" stroke="#333"/>'
         . '<line x1="399" y1="1" x2="1" y2="' . ($cao - 1) . '" stroke="#333"/></svg>'
         . '<div class="muted small center">Chưa có dữ liệu</div>';
}

/** Biểu đồ cột. $nhan = tên từng cột, $giaTri = số liệu từng cột. */
function svg_bars(array $nhan, array $giaTri, int $cao = 220): string
{
    if (!array_filter($giaTri)) return empty_box($cao);   // toàn số 0 -> khung trống

    $rong = 520;
    $soCot = count($giaTri);
    $beRongCot = ($rong - 40) / $soCot;
    $max = max($giaTri);

    $svg = '<svg viewBox="0 0 ' . $rong . ' ' . ($cao + 28) . '" class="chart">';
    $svg .= '<line x1="30" y1="' . $cao . '" x2="' . $rong . '" y2="' . $cao . '" stroke="#999"/>';
    foreach ($giaTri as $i => $v) {
        $caoCot = ($cao - 24) * $v / $max;
        $x = 36 + $i * $beRongCot;
        $giua = $x + $beRongCot * 0.3;
        $svg .= '<rect x="' . round($x, 1) . '" y="' . round($cao - $caoCot, 1) . '" width="' . round($beRongCot * 0.6, 1) . '" height="' . round($caoCot, 1) . '" fill="#8a2be2" opacity=".85"/>';
        $svg .= '<text x="' . round($giua, 1) . '" y="' . round($cao - $caoCot - 4, 1) . '" font-size="11" text-anchor="middle">' . (int)$v . '</text>';
        $svg .= '<text x="' . round($giua, 1) . '" y="' . ($cao + 16) . '" font-size="11" text-anchor="middle" fill="#555">' . e($nhan[$i]) . '</text>';
    }
    return $svg . '</svg>';
}

/** Biểu đồ đường. */
function svg_line(array $nhan, array $giaTri, int $cao = 220): string
{
    if (!array_filter($giaTri)) return empty_box($cao);

    $rong = 520;
    $max = max($giaTri);
    $buoc = count($giaTri) > 1 ? ($rong - 60) / (count($giaTri) - 1) : 0;
    $diem = [];

    $svg = '<svg viewBox="0 0 ' . $rong . ' ' . ($cao + 28) . '" class="chart">';
    $svg .= '<line x1="30" y1="' . $cao . '" x2="' . $rong . '" y2="' . $cao . '" stroke="#999"/>';
    foreach ($giaTri as $i => $v) {
        $x = round(40 + $i * $buoc, 1);
        $y = round($cao - ($cao - 24) * $v / $max, 1);
        $diem[] = "$x,$y";
        $svg .= '<circle cx="' . $x . '" cy="' . $y . '" r="4" fill="#8a2be2"/>';
        $svg .= '<text x="' . $x . '" y="' . ($cao + 16) . '" font-size="11" text-anchor="middle" fill="#555">' . e($nhan[$i]) . '</text>';
    }
    return $svg . '<polyline fill="none" stroke="#8a2be2" stroke-width="2.5" points="' . implode(' ', $diem) . '"/></svg>';
}

/* ===== Xuất file CSV (Excel mở được) ===== */

function csv_download(string $tenFile, array $tieuDe, array $cacDong): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $tenFile . '"');
    echo "\xEF\xBB\xBF";   // BOM: giúp Excel hiểu đúng tiếng Việt

    // Chống "CSV injection": ô bắt đầu bằng = + - @ có thể bị Excel hiểu là công thức
    $an_toan = fn($o) => is_string($o) && $o !== '' && in_array($o[0], ['=', '+', '-', '@'], true) ? "'" . $o : $o;

    $f = fopen('php://output', 'w');
    // Tham số thứ 5 ('') để rõ ràng ký tự escape: PHP 8.4 báo Deprecated nếu bỏ trống, chữ báo lỗi này sẽ lọt vào nội dung file CSV
    if ($tieuDe) fputcsv($f, array_map($an_toan, $tieuDe), ',', '"', '');
    foreach ($cacDong as $dong) fputcsv($f, array_map($an_toan, $dong), ',', '"', '');
    exit;
}
