<?php
/**
 * کوشا خودرو — CMS نسخهٔ PHP
 * تنها نقطهٔ ورود (front controller). همهٔ درخواست‌ها با .htaccess به این فایل می‌رسند.
 */
declare(strict_types=1);

define('BASE_DIR', __DIR__);
define('DATA_DIR', getenv('KOOSHA_DATA') ?: (__DIR__ . '/data'));
define('UPLOAD_DIR', getenv('KOOSHA_UPLOADS') ?: (__DIR__ . '/uploads'));
define('DEBUG', (getenv('KOOSHA_DEBUG') ?: '0') === '1');

ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Tehran');
mb_internal_encoding('UTF-8');

require BASE_DIR . '/app/db.php';
require BASE_DIR . '/app/util.php';
require BASE_DIR . '/app/settings.php';
require BASE_DIR . '/app/content.php';
require BASE_DIR . '/app/seo.php';
require BASE_DIR . '/app/requests.php';
require BASE_DIR . '/app/notify.php';
require BASE_DIR . '/app/auth.php';
require BASE_DIR . '/app/render.php';
require BASE_DIR . '/app/routes/public.php';

auth_boot();

/* ---------- بررسی نصب: وجود پایگاه‌داده ---------- */
try {
    $hasSettings = (bool)one("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'settings'");
} catch (Throwable $e) {
    $hasSettings = false;
}
if (!$hasSettings) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    $dbFile = DATA_DIR . '/cms.db';
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8">'
        . '<title>نصب ناقص — کوشا خودرو</title>'
        . '<style>body{font-family:system-ui,Tahoma,sans-serif;background:#f5f8fc;color:#16212e;display:grid;place-items:center;min-height:100vh;margin:0}'
        . '.box{background:#fff;border:1px solid #dbe4ee;border-radius:14px;padding:28px 32px;max-width:560px;line-height:2}'
        . 'code{background:#eef4fb;padding:2px 6px;border-radius:5px;direction:ltr;display:inline-block}</style></head><body><div class="box">'
        . '<h1 style="margin:0 0 10px;font-size:20px">پایگاه‌داده پیدا نشد</h1>'
        . '<p>فایل <code>' . htmlspecialchars($dbFile, ENT_QUOTES, 'UTF-8') . '</code> وجود ندارد یا خالی است؛ '
        . 'به همین دلیل سایت بالا نمی‌آید.</p>'
        . '<p>فایل <code>cms.db</code> را از بستهٔ نصب در پوشهٔ <code>data/</code> قرار دهید و دسترسی پوشه را روی '
        . '<code>755</code> تنظیم کنید، سپس همین صفحه را دوباره بارگذاری کنید.</p>'
        . '</div></body></html>';
    exit;
}

$path = current_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ---------- ریدایرکت‌های ۳۰۱ قدیمی (وردپرس) ---------- */
try {
    $row = one('SELECT * FROM redirects WHERE from_path IN (?, ?)', [$path, rtrim($path, '/') . '/']);
    if (!$row && isset($_GET['p']) && preg_match('/^\d+$/', (string)$_GET['p'])) {
        $row = one('SELECT * FROM redirects WHERE from_path = ?', ['/?p=' . $_GET['p']]);
    }
    if ($row && $method === 'GET' && $row['to_path'] !== $path) {
        run('UPDATE redirects SET hits = hits + 1 WHERE id = ?', [$row['id']]);
        redirect($row['to_path'], ((int)$row['code']) ?: 301);
    }
} catch (Throwable $e) {
    // جدول ریدایرکت ممکن است وجود نداشته باشد
}

/* ---------- مسیرهای امنیتی/فنی ---------- */
if ($path === '/sitemap.xml') { sitemap_xml(); }
if ($path === '/robots.txt') { robots_txt(); }
if ($path === '/feed.xml') { feed_xml(); }

/* ---------- پنل مدیریت ---------- */
if (strpos($path, '/admin') === 0) {
    $adminRoutes = BASE_DIR . '/app/routes/admin.php';
    if (!is_file($adminRoutes)) { http_response_code(404); echo 'پنل مدیریت نصب نشده است.'; exit; }
    require $adminRoutes;
    admin_dispatch($path, $method);
    exit;
}

/* ---------- مسیرهای عمومی ---------- */
$path = rtrim($path, '/') ?: '/';
$home = '/';

if ($path === '/') { route_home(); exit; }
if ($path === '/news') { route_list_news(); exit; }
if ($path === '/circulars') { route_circulars(); exit; }
if ($path === '/products') { route_products(); exit; }
if ($path === '/contact') { $method === 'POST' ? route_contact_post() : route_contact(); exit; }
if ($path === '/search') { route_search(); exit; }
if ($path === '/dealers') { dealer_route(); exit; }
if ($path === '/prices') { prices_route(); exit; }
if ($path === '/track') {
    if ($method === 'POST') {
        $code = trim((string)($_POST['code'] ?? ''));
        redirect('/track' . ($code !== '' ? '?code=' . urlencode($code) : ''));
    }
    route_track(); exit;
}

/* فرم‌های درخواست آنلاین */
$forms = ['/service' => 'service', '/test-drive' => 'test_drive', '/parts' => 'parts'];
if (isset($forms[$path])) {
    $kindKey = $forms[$path];
    if ($method === 'POST') { handle_request($kindKey); exit; }
    $extra = [];
    if ($kindKey === 'test_drive' && !empty($_GET['product'])) {
        $p = one('SELECT id FROM products WHERE slug = ?', [$_GET['product']]);
        if ($p) $extra['values'] = ['product_id' => $p['id']];
    }
    if (($_GET['sent'] ?? '') === '1') $extra['sentCode'] = (string)($_GET['code'] ?? '');
    request_page($kindKey, $extra);
    exit;
}

/* مسیرهای پارامتری */
if (preg_match('#^/products/([^/]+)/inquiry$#', $path, $m) && $method === 'POST') {
    route_product_inquiry(urldecode($m[1])); exit;
}
if (preg_match('#^/products/([^/]+)$#', $path, $m)) { route_product(urldecode($m[1])); exit; }
if (preg_match('#^/p/([^/]+)$#', $path, $m)) { route_page(urldecode($m[1])); exit; }
if (preg_match('#^/news/([^/]+)$#', $path, $m)) { route_article('news', urldecode($m[1])); exit; }
if (preg_match('#^/circular/([^/]+)$#', $path, $m)) { route_article('circular', urldecode($m[1])); exit; }
if (preg_match('#^/dealers/([^/]+)$#', $path, $m)) { dealer_detail(urldecode($m[1])); exit; }
if (preg_match('#^/prices/([^/]+)$#', $path, $m)) { price_list_route(urldecode($m[1])); exit; }
if (preg_match('#^/post/([^/]+)$#', $path, $m)) {
    $row = one("SELECT type, slug FROM posts WHERE slug = ? AND type IN ('news','circular') AND status = 'published'", [urldecode($m[1])]);
    if ($row) redirect(post_url($row), 301);
}

not_found();
