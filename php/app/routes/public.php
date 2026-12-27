<?php
/** مسیرهای عمومی سایت */

function route_home(): void
{
    $s = settings();
    $featuredProducts = array_map(function ($p) {
        return $p + ['coverUrl' => (media($p['cover_id'])['url'] ?? null)];
    }, all("SELECT * FROM products WHERE status <> 'out' ORDER BY featured DESC, sort, id DESC LIMIT 4"));

    $latestNews = array_map(fn($r) => $r + ['coverUrl' => cover_url($r)], all(
        "SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM posts p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE " . published_sql("AND p.type IN ('news')") . "
         ORDER BY COALESCE(p.pinned,0) DESC, p.published_at DESC LIMIT 6"
    ));

    $latestCirculars = all(
        "SELECT p.*, c.name AS cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id
         WHERE " . published_sql("AND p.type = 'circular'") . "
         ORDER BY p.pinned DESC, COALESCE(p.doc_date, p.published_at) DESC LIMIT 5"
    );

    $slides = all(
        "SELECT sl.*, m.url AS image_url, m.alt AS image_alt
           FROM slides sl LEFT JOIN media m ON m.id = sl.image_id
          WHERE sl.active = 1 ORDER BY sl.sort, sl.id"
    );

    $cities = dealer_cities();
    $prio = ['تهران', 'مشهد', 'اصفهان', 'شیراز', 'تبریز', 'کرج', 'اهواز', 'رشت', 'قم', 'کرمان', 'یزد', 'آمل'];
    usort($cities, function ($a, $b) use ($prio) {
        $ia = array_search($a['city'], $prio, true);
        $ib = array_search($b['city'], $prio, true);
        return (($ia === false ? 99 : $ia)) <=> (($ib === false ? 99 : $ib));
    });

    $seo = seo_build([
        'isHome' => true,
        'title' => ($s['site_name'] ?? '') . ' | ' . ($s['site_tagline'] ?? ''),
        'description' => $s['site_description'] ?? '',
        'path' => '/',
        'jsonLd' => [
            org_jsonld(),
            ['@context' => 'https://schema.org', '@type' => 'WebSite',
             'name' => $s['site_name'] ?? '', 'url' => abs_url('/'),
             'potentialAction' => ['@type' => 'SearchAction',
                 'target' => abs_url('/search?q={search_term_string}'),
                 'query-input' => 'required name=search_term_string']],
        ],
    ]);

    render_site('home', [
        'seo' => $seo,
        'featuredProducts' => $featuredProducts,
        'productsCount' => (int)val('SELECT COUNT(*) FROM products'),
        'latestNews' => $latestNews,
        'latestCirculars' => $latestCirculars,
        'slides' => $slides,
        'homeCities' => $cities,
        'homeDealersCount' => (int)val('SELECT COUNT(*) FROM dealers WHERE active = 1'),
        'footerProducts' => footer_products(),
    ]);
}

function route_list_news(): void
{
    $cat = (string)($_GET['cat'] ?? '');
    $q = trim((string)($_GET['q'] ?? ''));
    $where = [published_sql("AND p.type = 'news'")];
    $params = [];
    if ($cat !== '') { $where[] = 'c.slug = ?'; $params[] = $cat; }
    if ($q !== '') { $where[] = '(p.title LIKE ? OR p.excerpt LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
    $W = implode(' AND ', $where);

    $total = (int)val("SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE $W", $params);
    $pg = paginate($total, 9);
    $rows = all("SELECT p.*, c.name cat_name, c.slug cat_slug FROM posts p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE $W ORDER BY p.pinned DESC, p.published_at DESC LIMIT 9 OFFSET {$pg['offset']}", $params);
    $items = array_map(fn($r) => $r + ['coverUrl' => cover_url($r)], $rows);

    $cats = all("SELECT * FROM categories WHERE type = 'news' ORDER BY sort, id");
    $activeCat = null;
    foreach ($cats as $c) if ($c['slug'] === $cat) $activeCat = $c;

    $seo = seo_build([
        'title' => $activeCat ? 'اخبار ' . $activeCat['name'] : 'اخبار کوشا خودرو و صنعت خودرو',
        'description' => $activeCat ? 'آخرین اخبار ' . $activeCat['name'] . ' از کوشا خودرو'
            : 'آخرین اخبار کوشا خودرو، محصولات کیا و صنعت خودرو ایران و جهان',
        'path' => '/news' . ($cat ? '?cat=' . $cat : ''),
        'prev' => $pg['page'] > 1 ? abs_url(page_url('/news', $_GET, $pg['page'] - 1)) : null,
        'next' => $pg['page'] < $pg['pages'] ? abs_url(page_url('/news', $_GET, $pg['page'] + 1)) : null,
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'اخبار', 'path' => '/news']])],
    ]);

    render_site('list', [
        'seo' => $seo, 'kind' => 'news', 'heading' => 'اخبار',
        'subtitle' => 'آخرین خبرها از کوشا خودرو و صنعت خودرو',
        'items' => $items, 'cats' => $cats, 'activeCat' => $activeCat, 'q' => $q,
        'pg' => $pg, 'baseUrl' => '/news', 'query' => $_GET,
    ]);
}

function route_circulars(): void
{
    $cat = (string)($_GET['cat'] ?? '');
    $q = trim((string)($_GET['q'] ?? ''));
    $where = [published_sql("AND p.type = 'circular'")];
    $params = [];
    if ($cat !== '') { $where[] = 'c.slug = ?'; $params[] = $cat; }
    if ($q !== '') {
        $where[] = '(p.title LIKE ? OR p.doc_number LIKE ? OR p.body LIKE ?)';
        $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
    }
    $W = implode(' AND ', $where);

    $total = (int)val("SELECT COUNT(*) FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE $W", $params);
    $pg = paginate($total, 10);
    $rows = all("SELECT p.*, c.name cat_name, c.slug cat_slug FROM posts p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE $W ORDER BY p.pinned DESC, COALESCE(p.doc_date, p.published_at) DESC LIMIT 10 OFFSET {$pg['offset']}", $params);
    $cats = all("SELECT * FROM categories WHERE type = 'circular' ORDER BY sort, id");
    $activeCat = null;
    foreach ($cats as $c) if ($c['slug'] === $cat) $activeCat = $c;

    $seo = seo_build([
        'title' => 'بخشنامه‌ها و اطلاعیه‌های رسمی',
        'description' => 'آرشیو بخشنامه‌ها، اطلاعیه‌ها و دستورالعمل‌های رسمی کوشا خودرو برای نمایندگی‌ها و مشتریان',
        'path' => '/circulars' . ($cat ? '?cat=' . $cat : ''),
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'بخشنامه‌ها', 'path' => '/circulars']])],
    ]);

    render_site('circulars', [
        'seo' => $seo, 'items' => $rows, 'cats' => $cats, 'activeCat' => $activeCat,
        'q' => $q, 'pg' => $pg, 'query' => $_GET,
    ]);
}

function route_products(): void
{
    $cat = (string)($_GET['cat'] ?? '');
    $where = ['1=1'];
    $params = [];
    if ($cat !== '') { $where[] = 'c.slug = ?'; $params[] = $cat; }
    $W = implode(' AND ', $where);
    $items = array_map(fn($p) => $p + ['coverUrl' => (media($p['cover_id'])['url'] ?? null)],
        all("SELECT p.*, c.name cat_name, c.slug cat_slug FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE $W ORDER BY p.featured DESC, p.sort, p.id", $params));
    $cats = all("SELECT * FROM categories WHERE type = 'product' ORDER BY sort, id");
    $activeCat = null;
    foreach ($cats as $c) if ($c['slug'] === $cat) $activeCat = $c;

    $seo = seo_build([
        'title' => $activeCat ? 'محصولات کیا — ' . $activeCat['name'] : 'محصولات کیا در ایران',
        'description' => 'محصولات وارداتی کیا توسط کوشا خودرو؛ مشخصات فنی، امکانات، قیمت و شرایط فروش',
        'path' => '/products' . ($cat ? '?cat=' . $cat : ''),
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'محصولات', 'path' => '/products']])],
    ]);

    render_site('products', ['seo' => $seo, 'items' => $items, 'cats' => $cats, 'activeCat' => $activeCat]);
}

function route_product(string $slug): void
{
    $p = one("SELECT p.*, c.name cat_name, c.slug cat_slug FROM products p
              LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ?", [$slug]);
    if (!$p) not_found();

    run('UPDATE products SET views = views + 1 WHERE id = ?', [$p['id']]);
    $coverImg = media($p['cover_id']);
    $galleryIds = json_decode($p['gallery_json'] ?: '[]', true) ?: [];
    $gallery = array_values(array_filter(array_map('media', $galleryIds)));
    $specs = json_decode($p['specs_json'] ?: '[]', true) ?: [];
    $related = array_map(fn($r) => $r + ['coverUrl' => (media($r['cover_id'])['url'] ?? null)],
        all('SELECT name, slug, price, cover_id FROM products WHERE id <> ? ORDER BY featured DESC, sort LIMIT 3', [$p['id']]));

    $seo = seo_build([
        'title' => $p['seo_title'] ?: $p['name'],
        'description' => $p['seo_description'] ?: ($p['short_desc'] ?? ''),
        'seo_keywords' => $p['seo_keywords'],
        'canonical' => $p['canonical'] ?: null,
        'robots' => $p['robots'],
        'path' => '/products/' . $p['slug'],
        'image' => $coverImg['url'] ?? null,
        'ogType' => 'product',
        'updated_at' => $p['updated_at'] ?? null,
        'jsonLd' => [org_jsonld(), product_jsonld($p + ['specs' => $specs], $coverImg['url'] ?? null),
            breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'محصولات', 'path' => '/products'],
                ['title' => $p['name'], 'path' => '/products/' . $p['slug']]])],
    ]);

    render_site('product', [
        'seo' => $seo, 'p' => $p, 'coverImg' => $coverImg, 'gallery' => $gallery,
        'specs' => $specs, 'related' => $related, 'sent' => ($_GET['sent'] ?? '') === '1',
    ]);
}

function route_product_inquiry(string $slug): void
{
    $p = one('SELECT id, slug, name FROM products WHERE slug = ?', [$slug]);
    if (!$p) redirect('/products');
    $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
    $phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 30);
    if ($name === '' || strlen(U::digitsOnly($phone)) < 5) redirect('/products/' . $p['slug'] . '?sent=0');

    $inquiry = [
        'name' => $name,
        'phone' => U::faToEnDigits($phone),
        'email' => mb_substr(trim((string)($_POST['email'] ?? '')), 0, 120),
        'city' => mb_substr(trim((string)($_POST['city'] ?? '')), 0, 80),
        'message' => mb_substr(trim((string)($_POST['message'] ?? '')), 0, 1000),
    ];
    insert('INSERT INTO inquiries (product_id, name, phone, email, city, message) VALUES (?,?,?,?,?,?)',
        [$p['id'], $inquiry['name'], $inquiry['phone'], $inquiry['email'], $inquiry['city'], $inquiry['message']]);
    notify_inquiry($inquiry, $p['name']);
    redirect('/products/' . $p['slug'] . '?sent=1#inquiry');
}

function route_contact(): void
{
    $seo = seo_build([
        'title' => 'تماس با ما',
        'description' => 'راه‌های ارتباط با کوشا خودرو، تلفن فروش و خدمات پس از فروش، آدرس دفتر مرکزی و شبکه نمایندگی‌ها',
        'path' => '/contact',
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'تماس با ما', 'path' => '/contact']])],
    ]);
    render_site('contact', ['seo' => $seo, 'sent' => ($_GET['sent'] ?? '') === '1',
        'sentCode' => (string)($_GET['code'] ?? ''), 'map' => office_map()]);
}

function route_contact_post(): void
{
    $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
    $phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 30);
    if ($name === '' || $phone === '') redirect('/contact?sent=0');
    $inquiry = [
        'name' => $name, 'phone' => U::faToEnDigits($phone),
        'email' => mb_substr(trim((string)($_POST['email'] ?? '')), 0, 120),
        'city' => mb_substr(trim((string)($_POST['city'] ?? '')), 0, 80),
        'message' => mb_substr(trim((string)($_POST['message'] ?? '')), 0, 1000),
    ];
    insert('INSERT INTO inquiries (name, phone, email, city, message) VALUES (?,?,?,?,?)',
        [$inquiry['name'], $inquiry['phone'], $inquiry['email'], $inquiry['city'], $inquiry['message']]);
    notify_inquiry($inquiry);
    redirect('/contact?sent=1#form');
}

/** محدودیت سادهٔ ضداسپم: حداکثر ۸ ارسال در ۱۰ دقیقه از هر نشست */
function form_allowed(): bool
{
    $now = time();
    $hits = array_values(array_filter($_SESSION['form_hits'] ?? [], fn($t) => $now - $t < 600));
    $hits[] = $now;
    $_SESSION['form_hits'] = $hits;
    return count($hits) <= 8;
}

function request_form_options(): array
{
    return [
        'products' => all("SELECT id, name, slug FROM products WHERE status <> 'out' ORDER BY sort, id"),
        'dealers' => all('SELECT id, name, city, phone FROM dealers WHERE active = 1 ORDER BY city, name'),
        'serviceTypes' => req_service_types(),
        'timeSlots' => req_time_slots(),
    ];
}

function request_page(string $kindKey, array $extra = []): void
{
    $K = req_kind($kindKey);
    $seo = seo_build([
        'title' => $K['label'],
        'description' => $K['description'],
        'path' => $K['path'],
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => $K['label'], 'path' => $K['path']]])],
    ]);
    render_site($K['view'], array_merge([
        'seo' => $seo, 'kind' => $K,
        'values' => [], 'errors' => [], 'sentCode' => '',
    ], request_form_options(), $extra));
}

function handle_request(string $kindKey): void
{
    $K = req_kind($kindKey);
    if (trim((string)($_POST['company'] ?? '')) !== '') {
        redirect($K['path'] . '?sent=1'); // هانی‌پات
    }
    [$data, $errors] = req_validate($_POST);

    if (!empty($data['product_id']) && !one('SELECT id FROM products WHERE id = ?', [$data['product_id']])) {
        $data['product_id'] = null;
    }
    if (!empty($data['dealer_id']) && !one('SELECT id FROM dealers WHERE id = ? AND active = 1', [$data['dealer_id']])) {
        $data['dealer_id'] = null;
    }
    if ($kindKey === 'test_drive' && empty($data['product_id'])) {
        $errors[] = 'مدل موردنظر را برای تست رانندگی انتخاب کنید.';
    }
    if ($kindKey === 'service' && $data['service_type'] === '') {
        $data['service_type'] = req_service_types()[0];
    }
    if ($kindKey === 'parts' && $data['part_name'] === '') {
        $errors[] = 'نام قطعهٔ موردنیاز را وارد کنید.';
    }
    if (!form_allowed()) {
        $errors[] = 'تعداد درخواست‌ها زیاد است؛ چند دقیقه بعد دوباره تلاش کنید یا با ما تماس بگیرید.';
    }
    if ($errors) {
        request_page($kindKey, ['values' => $_POST, 'errors' => $errors]);
        return;
    }
    try {
        $row = req_create($kindKey, $data, ['source' => $_SERVER['REQUEST_URI'] ?? '']);
    } catch (Throwable $e) {
        request_page($kindKey, ['values' => $_POST,
            'errors' => ['ثبت درخواست ممکن نشد. لطفاً دوباره تلاش کنید یا با ۰۲۱-۴۹۹۷۰۰۰۰ تماس بگیرید.']]);
        return;
    }
    notify_request($row);
    redirect($K['path'] . '?sent=1&code=' . urlencode($row['code']));
}

function route_track(): void
{
    $code = trim((string)($_GET['code'] ?? ''));
    $rec = $code !== '' ? req_find($code) : null;
    if ($rec) {
        $rec = $rec + [
            'product_name' => val('SELECT name FROM products WHERE id = ?', [$rec['product_id'] ?? 0]),
            'dealer_name' => val('SELECT name FROM dealers WHERE id = ?', [$rec['dealer_id'] ?? 0]),
            'dealer_phone' => val('SELECT phone FROM dealers WHERE id = ?', [$rec['dealer_id'] ?? 0]),
            'dealer_city' => val('SELECT city FROM dealers WHERE id = ?', [$rec['dealer_id'] ?? 0]),
        ];
    }
    $seo = seo_build([
        'title' => 'پیگیری درخواست',
        'description' => 'وضعیت درخواست نوبت سرویس، تست رانندگی یا قطعهٔ یدکی خود را با کد پیگیری بررسی کنید.',
        'path' => '/track',
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'پیگیری درخواست', 'path' => '/track']])],
    ]);
    render_site('track', [
        'seo' => $seo, 'code' => $code, 'rec' => $rec,
        'kind' => $rec ? req_kind($rec['kind']) : null,
        'status' => $rec ? req_status($rec['status']) : null,
        'notFound' => $code !== '' && !$rec,
    ]);
}

function route_search(): void
{
    $q = trim((string)($_GET['q'] ?? ''));
    $news = $circulars = $pages = $products = [];
    if ($q !== '') {
        $like = "%$q%";
        $news = all("SELECT p.slug, p.title, p.excerpt, p.published_at FROM posts p
                     WHERE " . published_sql("AND p.type='news'") . " AND (title LIKE ? OR excerpt LIKE ? OR body LIKE ?) LIMIT 12",
                     [$like, $like, $like]);
        $circulars = all("SELECT p.slug, p.title, p.doc_number, p.doc_date, p.published_at FROM posts p
                          WHERE " . published_sql("AND p.type='circular'") . " AND (title LIKE ? OR body LIKE ? OR doc_number LIKE ?) LIMIT 12",
                          [$like, $like, $like]);
        $pages = all("SELECT p.slug, p.title, p.excerpt FROM posts p
                      WHERE " . published_sql("AND p.type='page'") . " AND (title LIKE ? OR body LIKE ?) LIMIT 8",
                      [$like, $like]);
        $products = array_map(fn($r) => $r + ['coverUrl' => (media($r['cover_id'])['url'] ?? null)],
            all('SELECT slug, name, short_desc, cover_id FROM products
                 WHERE name LIKE ? OR short_desc LIKE ? OR body LIKE ? LIMIT 12', [$like, $like, $like]));
    }
    $seo = seo_build([
        'title' => $q !== '' ? "نتایج جست‌وجو برای «{$q}»" : 'جست‌وجو',
        'description' => 'جست‌وجو در اخبار، بخشنامه‌ها، محصولات و صفحات سایت کوشا خودرو',
        'path' => '/search', 'noindex' => true,
    ]);
    render_site('search', [
        'seo' => $seo, 'q' => $q, 'news' => $news, 'products' => $products,
        'circulars' => $circulars, 'pages' => $pages,
        'total' => count($news) + count($products) + count($circulars) + count($pages),
    ]);
}

function route_article(string $type, string $slug): void
{
    $p = one("SELECT p.*, c.name cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id
              WHERE p.slug = ? AND p.type = ? AND " . published_sql(), [$slug, $type]);
    if (!$p) not_found();

    run('UPDATE posts SET views = views + 1 WHERE id = ?', [$p['id']]);
    $coverImg = cover_media($p);
    $attachment = !empty($p['attachment_id']) ? media($p['attachment_id']) : null;
    $related = array_map(fn($r) => $r + ['coverUrl' => (media($r['cover_id'])['url'] ?? null)],
        all("SELECT p.slug, p.title, p.published_at, p.cover_id, p.type FROM posts p
             WHERE p.type = ? AND p.id <> ? AND " . published_sql() . "
             ORDER BY p.published_at DESC LIMIT 4", [$p['type'], $p['id']]));

    $base = $p['type'] === 'circular' ? '/circulars' : '/news';
    $seo = seo_build([
        'title' => $p['seo_title'] ?: $p['title'],
        'description' => $p['seo_description'] ?: ($p['excerpt'] ?? ''),
        'seo_keywords' => $p['seo_keywords'],
        'canonical' => $p['canonical'] ?: null,
        'robots' => $p['robots'],
        'path' => post_url($p),
        'image' => $coverImg['url'] ?? null,
        'ogType' => 'article',
        'published_at' => $p['published_at'] ?? null,
        'updated_at' => $p['updated_at'] ?? null,
        'jsonLd' => [org_jsonld(),
            article_jsonld($p + ['path' => post_url($p), 'image' => $coverImg['url'] ?? null]),
            breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'],
                ['title' => $p['type'] === 'circular' ? 'بخشنامه‌ها' : 'اخبار', 'path' => $base],
                ['title' => $p['title'], 'path' => post_url($p)]])],
    ]);

    render_site('post', [
        'seo' => $seo, 'p' => $p, 'coverImg' => $coverImg, 'attachment' => $attachment,
        'related' => $related, 'base' => $base, 'readingTime' => U::readingTime($p['body'] ?? ''),
    ]);
}

function route_page(string $slug): void
{
    $p = one("SELECT p.*, c.name cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id
              WHERE p.slug = ? AND p.type = 'page' AND " . published_sql(), [$slug]);
    if (!$p) not_found();
    $coverImg = cover_media($p);
    $seo = seo_build([
        'title' => $p['seo_title'] ?: $p['title'],
        'description' => $p['seo_description'] ?: ($p['excerpt'] ?? ''),
        'path' => '/p/' . $p['slug'],
        'image' => $coverImg['url'] ?? null,
        'robots' => $p['robots'],
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'],
            ['title' => $p['title'], 'path' => '/p/' . $p['slug']]])],
    ]);
    render_site('page', ['seo' => $seo, 'p' => $p, 'coverImg' => $coverImg]);
}

function dealer_cities(): array
{
    return all('SELECT city, COUNT(*) c FROM dealers WHERE active = 1 GROUP BY city ORDER BY c DESC, city');
}

function dealer_services(array $d): array
{
    $list = json_decode($d['services'] ?? '[]', true);
    return is_array($list) ? $list : [];
}

function dealer_route(): void
{
    $city = trim((string)($_GET['city'] ?? ''));
    $type = in_array($_GET['type'] ?? '', ['dealer', 'agency', 'both'], true) ? $_GET['type'] : '';
    $q = trim((string)($_GET['q'] ?? ''));

    $where = ['active = 1'];
    $params = [];
    if ($city !== '') { $where[] = 'city = ?'; $params[] = $city; }
    if ($type !== '') { $where[] = 'type = ?'; $params[] = $type; }
    if ($q !== '') { $where[] = '(name LIKE ? OR address LIKE ? OR phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }

    $rows = array_map(fn($d) => $d + ['servicesList' => dealer_services($d)],
        all('SELECT * FROM dealers WHERE ' . implode(' AND ', $where) . ' ORDER BY sort, id', $params));
    $grouped = [];
    foreach ($rows as $d) $grouped[$d['city']][] = $d;

    $seo = seo_build([
        'title' => $city !== '' ? "نمایندگی‌ها و عاملیت‌های کوشا خودرو در $city" : 'شبکه نمایندگی‌ها و عاملیت‌های کوشا خودرو',
        'description' => $city !== ''
            ? "آدرس، تلفن، ساعات کاری و لیست قیمت نمایندگی‌ها و عاملیت‌های کوشا خودرو در $city."
            : 'فهرست نمایندگی‌های فروش و عاملیت‌های خدمات پس از فروش کوشا خودرو در شهرهای مختلف، به همراه آدرس، تلفن و لیست قیمت.',
        'path' => '/dealers' . ($city !== '' ? '?city=' . urlencode($city) : ''),
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'نمایندگی‌ها', 'path' => '/dealers']])],
    ]);

    $typeLabels = ['dealer' => 'نمایندگی فروش', 'agency' => 'عاملیت خدمات', 'both' => 'نمایندگی و عاملیت'];
    render_site('dealers', [
        'seo' => $seo, 'rows' => $rows, 'grouped' => $grouped, 'cities' => dealer_cities(),
        'allCount' => (int)val('SELECT COUNT(*) FROM dealers WHERE active = 1'),
        'city' => $city, 'type' => $type, 'q' => $q, 'typeLabels' => $typeLabels,
    ]);
}

function dealer_detail(string $slug): void
{
    $d = one('SELECT * FROM dealers WHERE slug = ? AND active = 1', [$slug]);
    if (!$d) not_found();
    $typeLabels = ['dealer' => 'نمایندگی فروش', 'agency' => 'عاملیت خدمات', 'both' => 'نمایندگی و عاملیت'];
    $priceList = null;
    $items = [];
    $plId = (int)($d['price_list_id'] ?? 0);
    if ($plId) $priceList = one("SELECT * FROM price_lists WHERE id = ? AND status = 'published'", [$plId]);
    if (!$priceList) {
        $priceList = one("SELECT * FROM price_lists WHERE dealer_id = ? AND status = 'published' ORDER BY id DESC LIMIT 1", [$d['id']]);
    }
    if ($priceList) $items = price_items((int)$priceList['id']);

    $siblings = all('SELECT name, slug, type FROM dealers WHERE city = ? AND id <> ? AND active = 1 ORDER BY sort LIMIT 6',
        [$d['city'], $d['id']]);
    $nearby = all('SELECT name, slug, city FROM dealers WHERE city <> ? AND active = 1 GROUP BY city ORDER BY sort LIMIT 8',
        [$d['city']]);

    $seo = seo_build([
        'title' => $d['seo_title'] ?: ('نمایندگی ' . $d['name'] . ' — ' . $d['city']),
        'description' => $d['seo_description'] ?: ('آدرس، تلفن، ساعات کاری و لیست قیمت ' . $d['name'] . ' در ' . $d['city'] . '.'),
        'path' => '/dealers/' . $d['slug'],
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'],
            ['title' => 'نمایندگی‌ها', 'path' => '/dealers'],
            ['title' => $d['name'], 'path' => '/dealers/' . $d['slug']]])],
    ]);

    render_site('dealer', [
        'seo' => $seo, 'd' => $d, 'priceList' => $priceList, 'items' => $items,
        'coverImg' => media($d['cover_id']), 'map' => map_for($d['lat'], $d['lng'], $d['map_url'] ?? ''),
        'servicesList' => dealer_services($d), 'siblings' => $siblings, 'nearby' => $nearby,
        'typeLabels' => $typeLabels,
    ]);
}

function price_items(int $listId): array
{
    return all("SELECT pi.*, pr.slug AS product_slug, pr.name AS product_name, pr.model AS product_model,
                       (SELECT url FROM media m WHERE m.id = pr.cover_id) AS cover_url
                  FROM price_items pi LEFT JOIN products pr ON pr.id = pi.product_id
                 WHERE pi.price_list_id = ? ORDER BY pi.sort, pi.id", [$listId]);
}

function prices_route(): void
{
    $lists = array_map(function ($l) {
        $rows = price_items((int)$l['id']);
        return $l + ['items' => array_slice($rows, 0, 4), 'count' => (int)$l['items_count']];
    }, all("SELECT pl.*, d.name AS dealer_name, d.slug AS dealer_slug,
                  (SELECT COUNT(*) FROM price_items pi WHERE pi.price_list_id = pl.id) AS items_count
             FROM price_lists pl LEFT JOIN dealers d ON d.id = pl.dealer_id
            WHERE pl.status = 'published'
            ORDER BY CASE pl.scope WHEN 'general' THEN 0 WHEN 'city' THEN 1 ELSE 2 END, pl.city, pl.id"));

    $general = one("SELECT * FROM price_lists WHERE scope = 'general' AND status = 'published' LIMIT 1");
    $generalItems = $general ? price_items((int)$general['id']) : [];

    $seo = seo_build([
        'title' => 'لیست قیمت محصولات کیا برای عاملیت‌ها و نمایندگی‌ها',
        'description' => 'لیست قیمت رسمی کوشا خودرو برای عاملیت‌ها و نمایندگی‌ها در شهرهای مختلف: قیمت پایه، سهم عاملیت، قیمت پیشنهادی مصرف‌کننده و زمان تحویل.',
        'path' => '/prices',
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'], ['title' => 'لیست قیمت', 'path' => '/prices']])],
    ]);

    render_site('prices', [
        'seo' => $seo, 'lists' => $lists, 'general' => $general,
        'generalItems' => $generalItems, 'cities' => dealer_cities(),
    ]);
}

function price_list_route(string $slug): void
{
    $pl = one('SELECT pl.*, d.name AS dealer_name, d.slug AS dealer_slug, d.city AS dealer_city
                 FROM price_lists pl LEFT JOIN dealers d ON d.id = pl.dealer_id WHERE pl.slug = ?', [$slug]);
    if (!$pl || $pl['status'] !== 'published') not_found();

    $items = price_items((int)$pl['id']);
    $attachment = !empty($pl['attachment_id']) ? media($pl['attachment_id']) : null;
    $otherLists = all("SELECT title, slug, scope, city FROM price_lists WHERE status = 'published' AND id <> ? ORDER BY id LIMIT 6", [$pl['id']]);
    $history = all('SELECT * FROM price_history WHERE price_list_id = ? ORDER BY id DESC LIMIT 8', [$pl['id']]);
    $scopeLabel = $pl['scope'] === 'general' ? 'سراسر کشور'
        : ($pl['scope'] === 'city' ? 'شهر ' . $pl['city'] : ($pl['dealer_name'] ?: 'اختصاصی'));

    $seo = seo_build([
        'title' => $pl['seo_title'] ?: $pl['title'],
        'description' => $pl['seo_description'] ?: ($pl['title'] . ' — ' . $scopeLabel . '. قیمت پایه، سهم عاملیت، قیمت مصرف‌کننده و موجودی.'),
        'path' => '/prices/' . $pl['slug'],
        'jsonLd' => [org_jsonld(), breadcrumb_jsonld([['title' => 'خانه', 'path' => '/'],
            ['title' => 'لیست قیمت', 'path' => '/prices'], ['title' => $pl['title'], 'path' => '/prices/' . $pl['slug']]])],
    ]);

    render_site('price-list', [
        'seo' => $seo, 'pl' => $pl, 'items' => $items, 'attachment' => $attachment,
        'otherLists' => $otherLists, 'history' => array_slice($history, 0, 4), 'scopeLabel' => $scopeLabel,
    ]);
}

function sitemap_xml(): void
{
    $base = rtrim(abs_url('/'), '/');
    $urls = [];
    $push = function ($loc, $lastmod = null, $changefreq = null, $priority = null) use (&$urls, $base) {
        $urls[] = ['loc' => $base . $loc, 'lastmod' => $lastmod, 'changefreq' => $changefreq, 'priority' => $priority];
    };
    $push('/', gmdate('Y-m-d'), 'daily', '1.0');
    $push('/news', null, 'daily', '0.9');
    $push('/circulars', null, 'weekly', '0.9');
    $push('/products', null, 'weekly', '0.9');
    $push('/prices', null, 'weekly', '0.8');
    $push('/dealers', null, 'monthly', '0.8');
    $push('/contact', null, 'yearly', '0.5');

    foreach (all("SELECT slug, type, updated_at FROM posts WHERE status = 'published'") as $p) {
        $push(($p['type'] === 'circular' ? '/circular/' : ($p['type'] === 'page' ? '/p/' : '/news/')) . $p['slug'],
            $p['updated_at'] ? substr($p['updated_at'], 0, 10) : null, null, $p['type'] === 'page' ? '0.6' : '0.7');
    }
    foreach (all('SELECT slug, updated_at FROM products') as $p) {
        $push('/products/' . $p['slug'], $p['updated_at'] ? substr($p['updated_at'], 0, 10) : null, 'weekly', '0.8');
    }
    foreach (all("SELECT slug FROM price_lists WHERE status = 'published'") as $p) $push('/prices/' . $p['slug'], null, 'weekly', '0.6');
    foreach (all('SELECT slug FROM dealers WHERE active = 1') as $d) $push('/dealers/' . $d['slug'], null, 'monthly', '0.6');

    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        echo "  <url><loc>" . U::esc($u['loc']) . "</loc>";
        if ($u['lastmod']) echo '<lastmod>' . $u['lastmod'] . '</lastmod>';
        if ($u['changefreq']) echo '<changefreq>' . $u['changefreq'] . '</changefreq>';
        if ($u['priority']) echo '<priority>' . $u['priority'] . '</priority>';
        echo "</url>\n";
    }
    echo '</urlset>';
    exit;
}

function robots_txt(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    $s = settings();
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin\n";
    echo "Disallow: /api\n";
    echo "Disallow: /search\n\n";
    echo 'Sitemap: ' . rtrim(abs_url('/'), '/') . "/sitemap.xml\n";
    exit;
}

function feed_xml(): void
{
    $posts = all("SELECT p.*, c.name cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id
                  WHERE " . published_sql("AND p.type = 'news'") . " ORDER BY p.published_at DESC LIMIT 20");
    $s = settings();
    header('Content-Type: application/rss+xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0"><channel>' . "\n";
    echo '<title>' . U::esc($s['site_name'] ?? '') . ' — اخبار</title>' . "\n";
    echo '<link>' . U::esc(abs_url('/')) . '</link>' . "\n";
    echo '<description>' . U::esc($s['site_description'] ?? '') . '</description>' . "\n";
    echo '<language>fa</language>' . "\n";
    foreach ($posts as $p) {
        $link = abs_url('/news/' . $p['slug']);
        echo '<item>';
        echo '<title>' . U::esc($p['title']) . '</title>';
        echo '<link>' . U::esc($link) . '</link>';
        echo '<guid>' . U::esc($link) . '</guid>';
        if (!empty($p['published_at'])) {
            echo '<pubDate>' . gmdate('D, d M Y H:i:s', strtotime(str_replace(' ', 'T', $p['published_at']) . 'Z')) . ' +0000</pubDate>';
        }
        echo '<description><![CDATA[' . U::truncate($p['excerpt'] ?? $p['body'] ?? '', 300) . ']]></description>';
        echo '</item>' . "\n";
    }
    echo '</channel></rss>';
    exit;
}
