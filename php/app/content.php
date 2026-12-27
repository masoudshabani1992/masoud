<?php
/** کمک‌کننده‌های محتوا: رسانه، آدرس مطلب، صفحه‌بندی */
function media($id)
{
    if (!$id) return null;
    return one('SELECT id, url, alt, width, height, filename FROM media WHERE id = ?', [(int)$id]);
}

function cover_media(array $row)
{
    return media($row['cover_id'] ?? null) ?: media($row['og_image_id'] ?? null);
}

function cover_url(?array $row)
{
    if (!$row) return null;
    $m = cover_media($row);
    return $m['url'] ?? null;
}

function post_url(array $p): string
{
    return (($p['type'] ?? '') === 'circular' ? '/circular/' : '/news/') . ($p['slug'] ?? '');
}

function footer_products(): array
{
    return all("SELECT name, slug FROM products WHERE status <> 'out' ORDER BY sort LIMIT 5");
}

function published_sql(string $extra = ''): string
{
    return "p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= datetime('now')) $extra";
}

function current_path(): string
{
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $p === '' ? '/' : $p;
}

function query_string(array $except = []): string
{
    $q = $_GET;
    foreach ($except as $k) unset($q[$k]);
    return http_build_query($q);
}

function page_url(string $base, array $q, int $n): string
{
    $params = [];
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null || $k === 'page') continue;
        $params[$k] = $v;
    }
    if ($n > 1) $params['page'] = (string)$n;
    $qs = http_build_query($params);
    return $base . ($qs ? '?' . $qs : '');
}

function paginate(int $total, int $perPage): array
{
    $page = (int)(U::faToEnDigits($_GET['page'] ?? '1'));
    if ($page < 1) $page = 1;
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'total' => $total, 'perPage' => $perPage,
            'offset' => ($page - 1) * $perPage];
}

/** نقشهٔ OpenStreetMap */
function map_for($lat, $lng, $fallback = ''): array
{
    $lat = (float)$lat; $lng = (float)$lng;
    if (!$lat || !$lng) return ['has' => false, 'link' => $fallback, 'directions' => '', 'embed' => ''];
    $d = 0.006;
    $bbox = implode('%2C', array_map(fn($n) => number_format($n, 5, '.', ''), [$lng - $d, $lat - $d / 2, $lng + $d, $lat + $d / 2]));
    return [
        'has' => true, 'lat' => $lat, 'lng' => $lng,
        'embed' => "https://www.openstreetmap.org/export/embed.html?bbox=$bbox&layer=mapnik&marker=" . number_format($lat, 5, '.', '') . '%2C' . number_format($lng, 5, '.', ''),
        'link' => "https://www.openstreetmap.org/?mlat=$lat&mlon=$lng#map=16/$lat/$lng",
        'directions' => "https://www.google.com/maps/dir/?api=1&destination=$lat,$lng",
    ];
}

function office_map(): array
{
    $s = settings();
    return map_for($s['contact_lat'] ?? 0, $s['contact_lng'] ?? 0, $s['contact_map'] ?? '');
}
