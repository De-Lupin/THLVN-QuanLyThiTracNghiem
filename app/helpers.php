<?php
/* ---------- Cơ bản ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . (str_starts_with($path, 'http') || str_starts_with($path, '/') ? $path : url($path))); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, string $d = ''): string { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; }
function get(string $k, string $d = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : $d; }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }
function app_origin(): string {
    $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function fmt_dt(?string $s, string $f = 'd/m/Y H:i'): string { return $s ? date($f, strtotime($s)) : ''; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Phiên làm việc không hợp lệ (CSRF). Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Thông báo nhanh (flash) ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function render_flash(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $out .= '<div class="alert alert-' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
    return $out;
}
function old(string $k, string $d = ''): string { return e($_POST[$k] ?? $_GET[$k] ?? $d); }

/* ---------- Nhãn tiếng Việt ---------- */
const VAI_TRO = ['sinh_vien' => 'Sinh viên', 'giang_vien' => 'Giảng viên', 'can_bo' => 'Cán bộ coi thi', 'truong_khoa' => 'Trưởng khoa', 'admin' => 'Admin'];
const TRANG_THAI_USER = ['cho_xac_minh' => 'Chờ xác minh', 'hoat_dong' => 'Hoạt động', 'bi_khoa' => 'Bị khóa'];
const MUC_DO = ['nhan_biet' => 'Nhận biết', 'thong_hieu' => 'Thông hiểu', 'van_dung' => 'Vận dụng'];
const NHOM_KY_THI = ['giua_ky' => 'Giữa kỳ', 'cuoi_ky' => 'Cuối kỳ', 'dinh_ky' => 'Định kỳ bộ môn'];
const LOAI_KY_THI = ['thong_thuong' => 'Thông thường', 'quan_trong' => 'Quan trọng'];
function badge(string $text, string $color = 'gray'): string { return '<span class="badge badge-' . e($color) . '">' . e($text) . '</span>'; }

/* ---------- Kỳ thi (dùng chung trang chủ + admin) ---------- */
function ky_thi_sql(): string {
    return "SELECT k.*, hp.ten AS mon, hp.khoa_id, kh.ten AS khoa, gv.ho_ten AS giang_vien, hk.ten AS hoc_ky,
        (SELECT MIN(TIMESTAMP(c.ngay, c.gio_mo))  FROM ca_thi c WHERE c.ky_thi_id = k.id) AS bat_dau,
        (SELECT MAX(TIMESTAMP(c.ngay, c.gio_dong)) FROM ca_thi c WHERE c.ky_thi_id = k.id) AS ket_thuc,
        (SELECT COUNT(*) FROM ca_thi c WHERE c.ky_thi_id = k.id) AS so_ca
        FROM ky_thi k
        LEFT JOIN hoc_phan hp ON hp.id = k.hoc_phan_id
        LEFT JOIN khoa kh ON kh.id = hp.khoa_id
        LEFT JOIN users gv ON gv.id = k.giang_vien_id
        LEFT JOIN hoc_ky hk ON hk.id = k.hoc_ky_id";
}
/** Trả về [nhãn, màu] của kỳ thi. */
function ky_thi_status(array $k): array {
    if ($k['trang_thai'] === 'da_khoa') return ['Đã khóa', 'red'];
    if ($k['trang_thai'] === 'cho_duyet') return ['Chờ duyệt', 'orange'];
    if (empty($k['bat_dau'])) return ['Chưa có ca thi', 'gray'];
    $now = time();
    if ($now < strtotime($k['bat_dau'])) return ['Sắp diễn ra', 'blue'];
    if ($now <= strtotime($k['ket_thuc'])) return ['Đang diễn ra', 'green'];
    return ['Đã kết thúc', 'gray'];
}

/* ---------- Phân trang ---------- */
function paginate(int $total, int $perPage = PER_PAGE): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)($_GET['trang'] ?? 1)), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}
function pager_html(array $pg): string {
    if ($pg['pages'] <= 1) return '';
    $q = $_GET; $out = '<div class="pager">';
    $link = function (int $p, string $label, bool $active = false, bool $disabled = false) use ($q) {
        if ($disabled) return '<span class="pg disabled">' . $label . '</span>';
        $q['trang'] = $p;
        return '<a class="pg' . ($active ? ' active' : '') . '" href="?' . e(http_build_query($q)) . '">' . $label . '</a>';
    };
    $out .= $link($pg['page'] - 1, 'Trước', false, $pg['page'] <= 1);
    $from = max(1, $pg['page'] - 2); $to = min($pg['pages'], $pg['page'] + 2);
    for ($i = $from; $i <= $to; $i++) $out .= $link($i, (string)$i, $i === $pg['page']);
    $out .= $link($pg['page'] + 1, 'Sau', false, $pg['page'] >= $pg['pages']);
    return $out . '</div>';
}
function pager_info(array $pg, string $what): string {
    if ($pg['total'] === 0) return 'Không có ' . $what . ' nào.';
    $from = $pg['offset'] + 1; $to = min($pg['total'], $pg['offset'] + $pg['per']);
    return "Hiển thị $from-$to trong tổng số " . number_format($pg['total'], 0, ',', '.') . " $what";
}

/* ---------- Biểu đồ SVG (không cần thư viện ngoài) ---------- */
function empty_box(int $h = 200): string {
    return '<svg class="ph" viewBox="0 0 400 ' . $h . '" preserveAspectRatio="none" height="' . $h . '"><rect x="1" y="1" width="398" height="' . ($h - 2) . '" fill="#fff" stroke="#333"/><line x1="1" y1="1" x2="399" y2="' . ($h - 1) . '" stroke="#333"/><line x1="399" y1="1" x2="1" y2="' . ($h - 1) . '" stroke="#333"/></svg><div class="muted small center">Chưa có dữ liệu</div>';
}
function svg_bars(array $labels, array $vals, int $h = 220): string {
    if (!array_filter($vals)) return empty_box($h);
    $w = 520; $n = count($vals); $max = max($vals); $bw = ($w - 40) / $n; $o = '<svg viewBox="0 0 ' . $w . ' ' . ($h + 28) . '" class="chart">';
    $o .= '<line x1="30" y1="' . $h . '" x2="' . $w . '" y2="' . $h . '" stroke="#999"/>';
    foreach ($vals as $i => $v) {
        $bh = $max ? ($h - 24) * $v / $max : 0; $x = 36 + $i * $bw;
        $o .= '<rect x="' . round($x, 1) . '" y="' . round($h - $bh, 1) . '" width="' . round($bw * .6, 1) . '" height="' . round($bh, 1) . '" fill="#8a2be2" opacity=".85"/>';
        $o .= '<text x="' . round($x + $bw * .3, 1) . '" y="' . round($h - $bh - 4, 1) . '" font-size="11" text-anchor="middle">' . (int)$v . '</text>';
        $o .= '<text x="' . round($x + $bw * .3, 1) . '" y="' . ($h + 16) . '" font-size="11" text-anchor="middle" fill="#555">' . e($labels[$i]) . '</text>';
    }
    return $o . '</svg>';
}
function svg_line(array $labels, array $vals, int $h = 220): string {
    if (!array_filter($vals)) return empty_box($h);
    $w = 520; $n = count($vals); $max = max($vals); $step = $n > 1 ? ($w - 60) / ($n - 1) : 0; $pts = []; $o = '<svg viewBox="0 0 ' . $w . ' ' . ($h + 28) . '" class="chart"><line x1="30" y1="' . $h . '" x2="' . $w . '" y2="' . $h . '" stroke="#999"/>';
    foreach ($vals as $i => $v) { $x = 40 + $i * $step; $y = $h - ($max ? ($h - 24) * $v / $max : 0); $pts[] = round($x, 1) . ',' . round($y, 1);
        $o .= '<circle cx="' . round($x, 1) . '" cy="' . round($y, 1) . '" r="4" fill="#8a2be2"/><text x="' . round($x, 1) . '" y="' . ($h + 16) . '" font-size="11" text-anchor="middle" fill="#555">' . e($labels[$i]) . '</text>'; }
    return $o . '<polyline fill="none" stroke="#8a2be2" stroke-width="2.5" points="' . implode(' ', $pts) . '"/></svg>';
}

/* ---------- Xuất CSV (mở được bằng Excel, có BOM UTF-8) ---------- */
function csv_download(string $filename, array $headers, array $rows): never {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $f = fopen('php://output', 'w');
    $safe = fn($c) => is_string($c) && $c !== '' && in_array($c[0], ['=', '+', '-', '@'], true) ? "'" . $c : $c;   // chống CSV injection
    fputcsv($f, array_map($safe, $headers));
    foreach ($rows as $r) fputcsv($f, array_map($safe, $r));
    exit;
}

/* ---------- Nhật ký ---------- */
function log_action(string $action, string $object = '', ?int $userId = null): void {
    $userId ??= $_SESSION['uid'] ?? null;
    q('INSERT INTO nhat_ky (user_id, hanh_dong, doi_tuong, ip) VALUES (?,?,?,?)', [$userId, $action, mb_substr($object, 0, 160), client_ip()]);
}

/* ---------- Kiểm tra dữ liệu ---------- */
function valid_password(string $p): ?string {
    if (mb_strlen($p) < 8) return 'Mật khẩu phải có ít nhất 8 ký tự.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Mật khẩu phải gồm cả chữ và số.';
    return null;
}
function random_password(int $len = 10): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $p = ''; for ($i = 0; $i < $len - 2; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p . random_int(10, 99);
}
function khoa_options(): array { return fetch_all('SELECT id, ten FROM khoa ORDER BY ten'); }
function hoc_ky_options(): array { return fetch_all('SELECT id, ten FROM hoc_ky ORDER BY hien_tai DESC, id DESC'); }
function select_html(string $name, array $opts, $sel = '', string $all = ''): string {
    $o = '<select name="' . e($name) . '">';
    if ($all !== '') $o .= '<option value="">' . e($all) . '</option>';
    foreach ($opts as $v => $t) $o .= '<option value="' . e($v) . '"' . ((string)$sel === (string)$v && $sel !== '' ? ' selected' : '') . '>' . e($t) . '</option>';
    return $o . '</select>';
}
function opts_from_rows(array $rows, string $k = 'id', string $v = 'ten'): array { $o = []; foreach ($rows as $r) $o[$r[$k]] = $r[$v]; return $o; }

/** Chuỗi LIKE an toàn (escape % và _). */
function like(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }
/** Giữ lại các tham số GET hiện tại khi tạo link. */
function qs(array $override = []): string { return '?' . http_build_query(array_merge($_GET, $override)); }
