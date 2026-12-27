<?php
/** پنل مدیریت — مسیرها و پردازش فرم‌ها */
require_once BASE_DIR . '/app/upload.php';
require_once BASE_DIR . '/app/import-wp.php';

function post_str(string $k, int $max = 0): string
{
    $v = trim((string)($_POST[$k] ?? ''));
    return $max > 0 ? mb_substr($v, 0, $max) : $v;
}

function post_int(string $k): ?int
{
    $v = U::faToEnDigits((string)($_POST[$k] ?? ''));
    $v = preg_replace('/[^\d-]/', '', $v);
    return $v === '' ? null : (int)$v;
}

function post_bool(string $k): int
{
    return !empty($_POST[$k]) ? 1 : 0;
}

function post_date(string $k): ?string
{
    $v = U::faToEnDigits(post_str($k));
    if ($v === '') return null;
    $v = str_replace('T', ' ', $v);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v . ' ' . date('H:i:s');
    return $v;
}

function back_with_err(string $url, string $msg): void
{
    $_SESSION['flash_err'] = $msg;
    redirect($url);
}

function admin_take_err(): ?string
{
    $m = $_SESSION['flash_err'] ?? null;
    unset($_SESSION['flash_err']);
    return $m;
}

function admin_dispatch(string $path, string $method): void
{
    $path = rtrim($path, '/') ?: '/admin';

    if ($path === '/admin/login') {
        if ($method === 'POST') {
            csrf_check();
            if (auth_attempt(post_str('email'), (string)($_POST['password'] ?? ''))) {
                redirect('/admin');
            }
            render_admin('login', ['title' => 'ورود', 'error' => 'ایمیل یا رمز عبور نادرست است.', 'csrf' => csrf_token()]);
            return;
        }
        if (auth_user()) redirect('/admin');
        render_admin('login', ['title' => 'ورود', 'error' => null]);
        return;
    }
    if ($path === '/admin/logout') { auth_logout(); redirect('/admin/login'); }

    require_admin();
    $me = auth_user();

    /* ---------- داشبورد ---------- */
    if ($path === '/admin') {
        $counts = [
            'posts' => (int)val("SELECT COUNT(*) FROM posts WHERE type = 'news'"),
            'circulars' => (int)val("SELECT COUNT(*) FROM posts WHERE type = 'circular'"),
            'pages' => (int)val("SELECT COUNT(*) FROM posts WHERE type = 'page'"),
            'products' => (int)val('SELECT COUNT(*) FROM products'),
            'dealers' => (int)val('SELECT COUNT(*) FROM dealers WHERE active = 1'),
            'media' => (int)val('SELECT COUNT(*) FROM media'),
            'requests_new' => (int)val("SELECT COUNT(*) FROM requests WHERE status = 'new'"),
            'inquiries_new' => (int)val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'"),
        ];
        render_admin('dashboard', [
            'title' => 'داشبورد', 'active' => 'dashboard', 'counts' => $counts,
            'requests' => all('SELECT * FROM requests ORDER BY id DESC LIMIT 6'),
            'inquiries' => all('SELECT * FROM inquiries ORDER BY id DESC LIMIT 5'),
            'logs' => all('SELECT * FROM notifications ORDER BY id DESC LIMIT 5'),
            'topPosts' => all("SELECT title, slug, type, views FROM posts WHERE status='published' ORDER BY views DESC LIMIT 5"),
        ]);
        return;
    }

    /* ---------- نوشته‌ها ---------- */
    if ($path === '/admin/posts') {
        $type = in_array($_GET['type'] ?? '', ['news', 'circular', 'page'], true) ? $_GET['type'] : 'news';
        $q = trim((string)($_GET['q'] ?? ''));
        $sql = 'SELECT p.*, c.name cat_name, m.url cover_url FROM posts p
                LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN media m ON m.id = p.cover_id
                WHERE p.type = ?';
        $params = [$type];
        if ($q !== '') { $sql .= ' AND (p.title LIKE ? OR p.slug LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
        $sql .= ' ORDER BY p.id DESC LIMIT 200';
        render_admin('list-posts', ['title' => 'محتوا', 'active' => 'posts', 'type' => $type,
            'rows' => all($sql, $params), 'q' => $q]);
        return;
    }
    if (preg_match('#^/admin/posts/(new|\d+)$#', $path, $m)) {
        $row = null;
        if ($m[1] !== 'new') {
            $row = one('SELECT * FROM posts WHERE id = ?', [(int)$m[1]]);
            if (!$row) { http_response_code(404); echo 'نوشته پیدا نشد.'; return; }
        }
        $type = $row['type'] ?? (in_array($_GET['type'] ?? '', ['news', 'circular', 'page'], true) ? $_GET['type'] : 'news');
        render_admin('form-post', ['title' => $row ? 'ویرایش نوشته' : 'نوشتهٔ جدید', 'active' => 'posts',
            'row' => $row, 'type' => $type, 'post' => $row,
            'cats' => all('SELECT * FROM categories WHERE type = ? ORDER BY sort, id', [$type === 'page' ? 'page' : $type]),
            'mediaList' => all('SELECT id, url, original_name FROM media ORDER BY id DESC LIMIT 60'),
            'errMsg' => admin_take_err()]);
        return;
    }
    if ($path === '/admin/posts/save' && $method === 'POST') {
        csrf_check();
        $id = post_int('id');
        $type = in_array(post_str('type'), ['news', 'circular', 'page'], true) ? post_str('type') : 'news';
        $title = post_str('title', 200);
        if ($title === '') back_with_err($id ? "/admin/posts/$id" : "/admin/posts/new?type=$type", 'عنوان الزامی است.');
        $slug = post_str('slug') !== '' ? U::slugify(post_str('slug')) : U::slugify($title);
        if ($slug === '') $slug = 'post-' . time();
        $slug = unique_post_slug($slug, $type, $id);
        $body = (string)($_POST['body'] ?? '');
        $excerpt = post_str('excerpt', 400) ?: U::truncate(U::stripTags($body), 180);
        $status = in_array(post_str('status'), ['draft', 'published', 'scheduled'], true) ? post_str('status') : 'draft';
        $publishedAt = post_date('published_at') ?: ($status === 'published' ? date('Y-m-d H:i:s') : null);
        $params = [
            $type, $title, $slug, $excerpt, $body,
            post_int('cover_id'), post_int('category_id'), $status,
            post_bool('featured'), post_bool('pinned'), $publishedAt,
            post_str('seo_title', 200), post_str('seo_description', 300), post_str('seo_keywords', 300),
            post_str('canonical', 300), post_str('robots', 60) ?: 'index,follow',
            $type === 'circular' ? post_str('doc_number', 60) : null,
            $type === 'circular' ? post_date('doc_date') : null,
            $type === 'circular' ? post_int('attachment_id') : null,
        ];
        if ($id) {
            $params[] = $id;
            run("UPDATE posts SET type=?, title=?, slug=?, excerpt=?, body=?, cover_id=?, category_id=?, status=?,
                 featured=?, pinned=?, published_at=?, seo_title=?, seo_description=?, seo_keywords=?, canonical=?, robots=?,
                 doc_number=?, doc_date=?, attachment_id=?, updated_at=datetime('now') WHERE id=?", $params);
            flash('نوشته به‌روزرسانی شد.');
        } else {
            $params[] = $me['id'];
            $id = insert("INSERT INTO posts (type, title, slug, excerpt, body, cover_id, category_id, status, featured, pinned,
                 published_at, seo_title, seo_description, seo_keywords, canonical, robots, doc_number, doc_date, attachment_id, author_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", $params);
            flash('نوشته ایجاد شد.');
        }
        redirect('/admin/posts/' . $id);
    }
    if (preg_match('#^/admin/posts/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM posts WHERE id = ?', [(int)$m[1]]);
        flash('نوشته حذف شد.');
        redirect('/admin/posts');
    }

    /* ---------- محصولات ---------- */
    if ($path === '/admin/products') {
        render_admin('list-products', ['title' => 'محصولات', 'active' => 'products',
            'rows' => all('SELECT p.*, m.url cover_url FROM products p LEFT JOIN media m ON m.id = p.cover_id ORDER BY p.sort, p.id')]);
        return;
    }
    if (preg_match('#^/admin/products/(new|\d+)$#', $path, $m)) {
        $row = $m[1] === 'new' ? null : one('SELECT * FROM products WHERE id = ?', [(int)$m[1]]);
        if ($m[1] !== 'new' && !$row) { http_response_code(404); echo 'محصول پیدا نشد.'; return; }
        render_admin('form-product', ['title' => $row ? 'ویرایش محصول' : 'محصول جدید', 'active' => 'products',
            'row' => $row, 'post' => $row,
            'mediaList' => all('SELECT id, url, original_name FROM media ORDER BY id DESC LIMIT 60'),
            'cats' => all("SELECT * FROM categories WHERE type = 'product' ORDER BY sort, id"),
            'errMsg' => admin_take_err()]);
        return;
    }
    if ($path === '/admin/products/save' && $method === 'POST') {
        csrf_check();
        $id = post_int('id');
        $name = post_str('name', 200);
        if ($name === '') back_with_err($id ? "/admin/products/$id" : '/admin/products/new', 'نام محصول الزامی است.');
        $slug = post_str('slug') !== '' ? U::slugify(post_str('slug')) : U::slugify($name);
        $slug = U::uniqueSlug('products', $slug, $id);

        $specs = [];
        foreach (preg_split('/\r?\n/', (string)($_POST['specs'] ?? '')) as $line) {
            if (trim($line) === '' || !str_contains($line, '|')) continue;
            [$k, $v] = array_map('trim', explode('|', $line, 2));
            if ($k !== '' && $v !== '') $specs[] = ['label' => $k, 'value' => $v];
        }
        $gallery = array_values(array_filter(array_map('intval', (array)($_POST['gallery'] ?? []))));
        $params = [
            $name, $slug, post_str('model', 80), post_int('category_id'),
            post_str('short_desc', 400), (string)($_POST['body'] ?? ''),
            post_int('price'), post_str('price_note', 120), post_str('engine', 80),
            post_str('transmission', 80), post_str('fuel', 80),
            in_array(post_str('status'), ['available', 'soon', 'out'], true) ? post_str('status') : 'available',
            json_encode($specs, JSON_UNESCAPED_UNICODE), json_encode($gallery),
            post_int('cover_id'), post_bool('featured'), post_int('sort') ?? 0,
            post_str('seo_title', 200), post_str('seo_description', 300), post_str('seo_keywords', 300),
            post_str('canonical', 300), post_str('robots', 60) ?: 'index,follow',
        ];
        if ($id) {
            $params[] = $id;
            run("UPDATE products SET name=?, slug=?, model=?, category_id=?, short_desc=?, body=?, price=?, price_note=?,
                 engine=?, transmission=?, fuel=?, status=?, specs_json=?, gallery_json=?, cover_id=?, featured=?, sort=?,
                 seo_title=?, seo_description=?, seo_keywords=?, canonical=?, robots=?, updated_at=datetime('now') WHERE id=?", $params);
            flash('محصول به‌روزرسانی شد.');
        } else {
            $id = insert('INSERT INTO products (name, slug, model, category_id, short_desc, body, price, price_note,
                 engine, transmission, fuel, status, specs_json, gallery_json, cover_id, featured, sort,
                 seo_title, seo_description, seo_keywords, canonical, robots)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            flash('محصول ایجاد شد.');
        }
        redirect('/admin/products/' . $id);
    }
    if (preg_match('#^/admin/products/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM products WHERE id = ?', [(int)$m[1]]);
        flash('محصول حذف شد.');
        redirect('/admin/products');
    }

    /* ---------- نمایندگی‌ها ---------- */
    if ($path === '/admin/dealers') {
        render_admin('list-dealers', ['title' => 'شبکه نمایندگی', 'active' => 'dealers',
            'rows' => all('SELECT * FROM dealers ORDER BY sort, id'),
            'cities' => dealer_cities()]);
        return;
    }
    if (preg_match('#^/admin/dealers/(new|\d+)$#', $path, $m)) {
        $row = $m[1] === 'new' ? null : one('SELECT * FROM dealers WHERE id = ?', [(int)$m[1]]);
        if ($m[1] !== 'new' && !$row) { http_response_code(404); echo 'نمایندگی پیدا نشد.'; return; }
        render_admin('form-dealer', ['title' => $row ? 'ویرایش نمایندگی' : 'نمایندگی جدید', 'active' => 'dealers',
            'row' => $row, 'post' => $row,
            'priceLists' => all('SELECT id, title FROM price_lists ORDER BY id DESC'),
            'mediaList' => all('SELECT id, url, original_name FROM media ORDER BY id DESC LIMIT 40'),
            'servicesList' => ['فروش', 'خدمات پس از فروش', 'قطعات یدکی'],
            'errMsg' => admin_take_err(), 'dealerServices' => $row ? dealer_services($row) : []]);
        return;
    }
    if ($path === '/admin/dealers/save' && $method === 'POST') {
        csrf_check();
        $id = post_int('id');
        $name = post_str('name', 200);
        $city = post_str('city', 80);
        if ($name === '' || $city === '') back_with_err($id ? "/admin/dealers/$id" : '/admin/dealers/new', 'نام و شهر الزامی است.');
        $slug = post_str('slug') !== '' ? U::slugify(post_str('slug')) : U::slugify($name . '-' . $city);
        $slug = U::uniqueSlug('dealers', $slug, $id);
        $srv = array_values(array_intersect((array)($_POST['services'] ?? []), ['فروش', 'خدمات پس از فروش', 'قطعات یدکی']));
        $params = [$name, $slug, post_str('code', 40),
            in_array(post_str('type'), ['dealer', 'agency', 'both'], true) ? post_str('type') : 'dealer',
            $city, post_str('province', 80), post_str('address', 300), post_str('phone', 40),
            post_str('mobile', 40), post_str('email', 120), post_str('hours', 120),
            U::faToEnDigits(post_str('lat', 30)) ?: null, U::faToEnDigits(post_str('lng', 30)) ?: null,
            post_str('map_url', 300), post_str('manager', 120), post_int('cover_id'),
            json_encode($srv, JSON_UNESCAPED_UNICODE), post_int('price_list_id'),
            post_bool('active'), post_int('sort') ?? 0, post_str('seo_title', 200), post_str('seo_description', 300)];
        if ($id) {
            $params[] = $id;
            run("UPDATE dealers SET name=?, slug=?, code=?, type=?, city=?, province=?, address=?, phone=?, mobile=?,
                 email=?, hours=?, lat=?, lng=?, map_url=?, manager=?, cover_id=?, services=?, price_list_id=?,
                 active=?, sort=?, seo_title=?, seo_description=?, updated_at=datetime('now') WHERE id=?", $params);
            flash('نمایندگی به‌روزرسانی شد.');
        } else {
            $id = insert('INSERT INTO dealers (name, slug, code, type, city, province, address, phone, mobile,
                 email, hours, lat, lng, map_url, manager, cover_id, services, price_list_id,
                 active, sort, seo_title, seo_description)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            flash('نمایندگی ایجاد شد.');
        }
        redirect('/admin/dealers/' . $id);
    }
    if (preg_match('#^/admin/dealers/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM dealers WHERE id = ?', [(int)$m[1]]);
        flash('نمایندگی حذف شد.');
        redirect('/admin/dealers');
    }

    /* ---------- لیست قیمت ---------- */
    if ($path === '/admin/price-lists') {
        render_admin('list-price-lists', ['title' => 'لیست قیمت', 'active' => 'prices',
            'rows' => all('SELECT pl.*, d.name dealer_name,
                    (SELECT COUNT(*) FROM price_items pi WHERE pi.price_list_id = pl.id) items_count
                    FROM price_lists pl LEFT JOIN dealers d ON d.id = pl.dealer_id ORDER BY pl.id DESC')]);
        return;
    }
    if (preg_match('#^/admin/price-lists/(new|\d+)$#', $path, $m)) {
        $row = $m[1] === 'new' ? null : one('SELECT * FROM price_lists WHERE id = ?', [(int)$m[1]]);
        if ($m[1] !== 'new' && !$row) { http_response_code(404); echo 'لیست قیمت پیدا نشد.'; return; }
        render_admin('form-price-list', ['title' => $row ? 'ویرایش لیست قیمت' : 'لیست قیمت جدید', 'active' => 'prices',
            'row' => $row, 'post' => $row,
            'items' => $row ? price_items((int)$row['id']) : [],
            'productsList' => all('SELECT id, name FROM products ORDER BY sort, id'),
            'dealersList' => all('SELECT id, name, city FROM dealers ORDER BY city, name'),
            'mediaList' => all('SELECT id, url, original_name FROM media WHERE mime = ? ORDER BY id DESC LIMIT 30', ['application/pdf']),
            'errMsg' => admin_take_err()]);
        return;
    }
    if ($path === '/admin/price-lists/save' && $method === 'POST') {
        csrf_check();
        $id = post_int('id');
        $title = post_str('title', 200);
        if ($title === '') back_with_err($id ? "/admin/price-lists/$id" : '/admin/price-lists/new', 'عنوان الزامی است.');
        $slug = post_str('slug') !== '' ? U::slugify(post_str('slug')) : U::slugify($title);
        $slug = U::uniqueSlug('price_lists', $slug, $id);
        $scope = in_array(post_str('scope'), ['general', 'city', 'dealer', 'agency'], true) ? post_str('scope') : 'general';
        $params = [$title, $slug, $scope, post_str('city', 80), post_int('dealer_id'),
            in_array(post_str('customer_type'), ['dealer', 'agency', 'public'], true) ? post_str('customer_type') : 'dealer',
            post_date('effective_from'), post_date('effective_to'), post_str('notes', 1000),
            in_array(post_str('status'), ['draft', 'published'], true) ? post_str('status') : 'published',
            post_int('attachment_id'), post_str('seo_title', 200), post_str('seo_description', 300)];

        if ($id) {
            $params[] = $id;
            run("UPDATE price_lists SET title=?, slug=?, scope=?, city=?, dealer_id=?, customer_type=?, effective_from=?,
                 effective_to=?, notes=?, status=?, attachment_id=?, seo_title=?, seo_description=?,
                 updated_at=datetime('now') WHERE id=?", $params);
        } else {
            $id = insert('INSERT INTO price_lists (title, slug, scope, city, dealer_id, customer_type, effective_from,
                 effective_to, notes, status, attachment_id, seo_title, seo_description)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
        }

        // آیتم‌های قیمت
        $oldFinal = [];
        foreach (all('SELECT product_id, label, final_price FROM price_items WHERE price_list_id = ?', [$id]) as $r) {
            $oldFinal[($r['product_id'] ?? 0) . '|' . $r['label']] = (int)$r['final_price'];
        }
        run('DELETE FROM price_items WHERE price_list_id = ?', [$id]);
        $pids = (array)($_POST['item_product'] ?? []);
        foreach ($pids as $i => $pid) {
            $label = trim((string)($_POST['item_label'][$i] ?? ''));
            $pid = (int)$pid;
            if (!$pid && $label === '') continue;
            $final = post_int_arr('item_final', $i);
            $base = post_int_arr('item_base', $i);
            insert('INSERT INTO price_items (price_list_id, product_id, label, model_year, color, base_price,
                    dealer_discount, final_price, public_price, stock, delivery, note, sort)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $id, $pid ?: null, $label ?: null,
                trim((string)($_POST['item_year'][$i] ?? '')) ?: null,
                trim((string)($_POST['item_color'][$i] ?? '')) ?: null,
                $base, post_int_arr('item_discount', $i) ?? 0, $final, post_int_arr('item_public', $i),
                post_int_arr('item_stock', $i), trim((string)($_POST['item_delivery'][$i] ?? '')) ?: null,
                trim((string)($_POST['item_note'][$i] ?? '')) ?: null, $i,
            ]);
            $key = ($pid ?: 0) . '|' . ($label ?: '');
            if ($pid && isset($oldFinal[$key]) && $final !== null && (int)$oldFinal[$key] !== $final) {
                insert('INSERT INTO price_history (price_list_id, product_id, label, old_price, new_price, changed_by)
                        VALUES (?,?,?,?,?,?)', [$id, $pid, $label ?: null, $oldFinal[$key], $final, $me['id']]);
            }
        }
        flash('لیست قیمت و اقلام آن ذخیره شد.');
        redirect('/admin/price-lists/' . $id);
    }
    if (preg_match('#^/admin/price-lists/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM price_lists WHERE id = ?', [(int)$m[1]]);
        flash('لیست قیمت حذف شد.');
        redirect('/admin/price-lists');
    }

    /* ---------- اسلایدر ---------- */
    if ($path === '/admin/slides') {
        if ($method === 'POST') {
            csrf_check();
            $id = post_int('id');
            $params = [post_str('kicker', 80), post_str('title', 200), post_str('subtitle', 300), post_int('image_id'),
                min(90, max(0, post_int('overlay') ?? 55)),
                in_array(post_str('align'), ['right', 'center'], true) ? post_str('align') : 'right',
                post_str('btn1_label', 60), post_str('btn1_url', 200), post_str('btn2_label', 60), post_str('btn2_url', 200),
                post_bool('active'), post_int('sort') ?? 0];
            if ($id) {
                $params[] = $id;
                run("UPDATE slides SET kicker=?, title=?, subtitle=?, image_id=?, overlay=?, align=?, btn1_label=?, btn1_url=?,
                     btn2_label=?, btn2_url=?, active=?, sort=?, updated_at=datetime('now') WHERE id=?", $params);
                flash('اسلاید به‌روزرسانی شد.');
            } else {
                insert('INSERT INTO slides (kicker, title, subtitle, image_id, overlay, align, btn1_label, btn1_url,
                       btn2_label, btn2_url, active, sort) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $params);
                flash('اسلاید اضافه شد.');
            }
            redirect('/admin/slides');
        }
        $edit = isset($_GET['edit']) ? one('SELECT * FROM slides WHERE id = ?', [(int)$_GET['edit']]) : null;
        render_admin('slides', ['title' => 'اسلایدر صفحهٔ اصلی', 'active' => 'slides', 'slides' => all('SELECT * FROM slides ORDER BY sort, id'),
            'edit' => $edit, 'mediaList' => all('SELECT id, url, original_name FROM media ORDER BY id DESC LIMIT 40')]);
        return;
    }
    if (preg_match('#^/admin/slides/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM slides WHERE id = ?', [(int)$m[1]]);
        flash('اسلاید حذف شد.');
        redirect('/admin/slides');
    }
    if (preg_match('#^/admin/slides/(\d+)/toggle$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('UPDATE slides SET active = CASE active WHEN 1 THEN 0 ELSE 1 END WHERE id = ?', [(int)$m[1]]);
        redirect('/admin/slides');
    }

    /* ---------- رسانه ---------- */
    if ($path === '/admin/media') {
        if ($method === 'POST') {
            csrf_check();
            $res = upload_store($_FILES['file'] ?? [], post_str('alt', 200), true);
            flash($res['ok'] ? 'فایل آپلود شد.' : $res['error']);
            redirect('/admin/media');
        }
        render_admin('media', ['title' => 'کتابخانهٔ رسانه', 'active' => 'media',
            'rows' => all('SELECT * FROM media ORDER BY id DESC LIMIT 120')]);
        return;
    }
    if (preg_match('#^/admin/media/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        media_delete((int)$m[1]);
        flash('فایل حذف شد.');
        redirect('/admin/media');
    }

    /* ---------- درخواست‌ها ---------- */
    if ($path === '/admin/requests') {
        $kind = in_array($_GET['kind'] ?? '', ['service', 'test_drive', 'parts'], true) ? $_GET['kind'] : '';
        $status = isset(REQ_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
        $sql = 'SELECT r.*, p.name product_name, d.name dealer_name FROM requests r
                LEFT JOIN products p ON p.id = r.product_id LEFT JOIN dealers d ON d.id = r.dealer_id WHERE 1=1';
        $params = [];
        if ($kind) { $sql .= ' AND r.kind = ?'; $params[] = $kind; }
        if ($status) { $sql .= ' AND r.status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY r.id DESC LIMIT 200';
        render_admin('requests', ['title' => 'درخواست‌ها', 'active' => 'requests', 'rows' => all($sql, $params),
            'kind' => $kind, 'status' => $status]);
        return;
    }
    if (preg_match('#^/admin/requests/(\d+)$#', $path, $m)) {
        $row = one('SELECT * FROM requests WHERE id = ?', [(int)$m[1]]);
        if (!$row) { http_response_code(404); echo 'درخواست پیدا نشد.'; return; }
        render_admin('request-detail', ['title' => 'درخواست ' . $row['code'], 'active' => 'requests', 'row' => $row,
            'kind' => req_kind($row['kind']), 'statusInfo' => req_status($row['status']),
            'product' => $row['product_id'] ? one('SELECT name, slug FROM products WHERE id = ?', [$row['product_id']]) : null,
            'dealer' => $row['dealer_id'] ? one('SELECT name, city, phone, slug FROM dealers WHERE id = ?', [$row['dealer_id']]) : null,
            'logs' => all('SELECT * FROM notifications WHERE request_id = ? ORDER BY id DESC', [(int)$row['id']])]);
        return;
    }
    if (preg_match('#^/admin/requests/(\d+)/update$#', $path, $m) && $method === 'POST') {
        csrf_check();
        $status = isset(REQ_STATUSES[post_str('status')]) ? post_str('status') : 'new';
        run("UPDATE requests SET status = ?, admin_note = ?, updated_at = datetime('now') WHERE id = ?",
            [$status, post_str('admin_note', 1000), (int)$m[1]]);
        flash('وضعیت درخواست به‌روزرسانی شد.');
        redirect('/admin/requests/' . (int)$m[1]);
    }
    if (preg_match('#^/admin/requests/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM requests WHERE id = ?', [(int)$m[1]]);
        flash('درخواست حذف شد.');
        redirect('/admin/requests');
    }

    /* ---------- استعلام‌ها ---------- */
    if ($path === '/admin/inquiries') {
        render_admin('inquiries', ['title' => 'استعلام‌های خرید', 'active' => 'inquiries',
            'rows' => all('SELECT i.*, p.name product_name FROM inquiries i LEFT JOIN products p ON p.id = i.product_id ORDER BY i.id DESC LIMIT 200')]);
        return;
    }
    if (preg_match('#^/admin/inquiries/(\d+)/(done|delete)$#', $path, $m) && $method === 'POST') {
        csrf_check();
        if ($m[2] === 'done') {
            run("UPDATE inquiries SET status = CASE status WHEN 'new' THEN 'done' ELSE 'new' END WHERE id = ?", [(int)$m[1]]);
        } else {
            run('DELETE FROM inquiries WHERE id = ?', [(int)$m[1]]);
        }
        redirect('/admin/inquiries');
    }

    /* ---------- تنظیمات ---------- */
    if ($path === '/admin/settings') {
        if ($method === 'POST') {
            csrf_check();
            $skip = ['_csrf'];
            foreach ($_POST as $k => $v) {
                if (in_array($k, $skip, true) || !is_string($v)) continue;
                if (!preg_match('/^[a-z0-9_]{2,50}$/', $k)) continue;
                setting_set($k, trim($v));
            }
            if (!empty($_FILES['logo']['name'])) {
                $res = upload_store($_FILES['logo'], 'لوگوی سایت');
                if ($res['ok']) setting_set('logo_url', $res['media']['url']);
                else flash($res['error']);
            }
            if (!empty($_FILES['og_image']['name'])) {
                $res = upload_store($_FILES['og_image'], 'تصویر اشتراک‌گذاری');
                if ($res['ok']) setting_set('default_og_image', $res['media']['url']);
            }
            flash('تنظیمات ذخیره شد.');
            redirect('/admin/settings');
        }
        render_admin('settings', ['title' => 'تنظیمات', 'active' => 'settings', 'all' => settings(true)]);
        return;
    }

    /* ---------- ایمپورت وردپرس ---------- */
    if ($path === '/admin/import') {
        $dir = DATA_DIR . '/imports';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        if ($method === 'POST' && ($_POST['action'] ?? '') === 'upload') {
            csrf_check();
            $f = $_FILES['xml'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) { flash('فایل XML انتخاب نشده است.'); redirect('/admin/import'); }
            $name = 'wp-' . date('Ymd-His') . '.xml';
            if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { flash('ذخیرهٔ فایل ممکن نشد.'); redirect('/admin/import'); }
            redirect('/admin/import?file=' . urlencode($name) . '&preview=1');
        }

        if ($method === 'POST' && ($_POST['action'] ?? '') === 'run') {
            csrf_check();
            $file = basename(post_str('file'));
            $path2 = $dir . '/' . $file;
            if (!is_file($path2)) { flash('فایل ایمپورت پیدا نشد.'); redirect('/admin/import'); }
            $opts = [
                'posts' => !empty($_POST['posts']), 'pages' => !empty($_POST['pages']),
                'products' => !empty($_POST['products']), 'media' => !empty($_POST['media']),
                'redirects' => !empty($_POST['redirects']), 'draft' => !empty($_POST['draft']),
                'limit' => (int)($_POST['limit'] ?? 0), 'uploads_dir' => post_str('uploads_dir', 300),
                'fetch' => !empty($_POST['fetch']),
            ];
            try {
                $doc = wp_parse($path2);
                $res = wp_import($doc, $opts);
                $stats = $res['stats'];
                $msg = sprintf('ایمپورت انجام شد: %d خبر، %d بخشنامه/نوشته، %d برگه، %d محصول، %d رسانه، %d ریدایرکت.',
                    $stats['posts'], 0, $stats['pages'], $stats['products'], $stats['media'], $stats['redirects']);
                flash($msg);
                $_SESSION['import_logs'] = $res['logs'];
            } catch (Throwable $e) {
                flash('خطا در ایمپورت: ' . $e->getMessage());
            }
            redirect('/admin/import?file=' . urlencode($file));
        }

        $file = isset($_GET['file']) ? basename((string)$_GET['file']) : '';
        $preview = null;
        $error = null;
        if ($file !== '' && is_file($dir . '/' . $file)) {
            try {
                $doc = wp_parse($dir . '/' . $file);
                $preview = wp_preview($doc);
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
        render_admin('import', ['title' => 'انتقال از وردپرس', 'active' => 'import',
            'file' => $file, 'preview' => $preview, 'error' => $error,
            'files' => array_values(array_diff(scandir($dir) ?: [], ['.', '..'])),
            'logs' => $_SESSION['import_logs'] ?? []]);
        unset($_SESSION['import_logs']);
        return;
    }

    /* ---------- ریدایرکت‌ها ---------- */
    if ($path === '/admin/redirects') {
        if ($method === 'POST') {
            csrf_check();
            $from = post_str('from_path', 300);
            $to = post_str('to_path', 300);
            if ($from === '' || $to === '') flash('مبدأ و مقصد الزامی است.');
            else {
                if ($from[0] !== '/') $from = '/' . $from;
                run('INSERT INTO redirects (from_path, to_path, code) VALUES (?,?,301)
                     ON CONFLICT(from_path) DO UPDATE SET to_path = excluded.to_path', [$from, $to]);
                flash('ریدایرکت ذخیره شد.');
            }
            redirect('/admin/redirects');
        }
        render_admin('redirects', ['title' => 'ریدایرکت‌ها', 'active' => 'redirects',
            'rows' => all('SELECT * FROM redirects ORDER BY id DESC LIMIT 300')]);
        return;
    }
    if (preg_match('#^/admin/redirects/(\d+)/delete$#', $path, $m) && $method === 'POST') {
        csrf_check();
        run('DELETE FROM redirects WHERE id = ?', [(int)$m[1]]);
        redirect('/admin/redirects');
    }

    /* ---------- کاربران ---------- */
    if ($path === '/admin/users') {
        if ($method === 'POST') {
            csrf_check();
            $email = post_str('email', 120);
            $pass = (string)($_POST['password'] ?? '');
            $name = post_str('name', 120);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pass) < 8) {
                flash('ایمیل معتبر و رمز حداقل ۸ نویسه لازم است.');
            } elseif (one('SELECT id FROM users WHERE email = ?', [$email])) {
                flash('این ایمیل قبلاً ثبت شده است.');
            } else {
                insert('INSERT INTO users (name, email, password_hash, role, active) VALUES (?,?,?,?,1)',
                    [$name ?: $email, $email, password_hash($pass, PASSWORD_DEFAULT),
                     in_array(post_str('role'), ['admin', 'editor'], true) ? post_str('role') : 'editor']);
                flash('کاربر ساخته شد.');
            }
            redirect('/admin/users');
        }
        render_admin('users', ['title' => 'کاربران', 'active' => 'users',
            'rows' => all('SELECT id, name, email, role, active, last_login_at FROM users ORDER BY id')]);
        return;
    }
    if (preg_match('#^/admin/users/(\d+)/toggle$#', $path, $m) && $method === 'POST') {
        csrf_check();
        if ((int)$m[1] !== (int)$me['id']) {
            run('UPDATE users SET active = CASE active WHEN 1 THEN 0 ELSE 1 END WHERE id = ?', [(int)$m[1]]);
        }
        redirect('/admin/users');
    }

    http_response_code(404);
    render_admin('404', ['title' => 'صفحه پیدا نشد']);
}

function unique_post_slug(string $slug, string $type, ?int $ignoreId): string
{
    $base = $slug;
    $i = 2;
    while (true) {
        $row = $ignoreId
            ? one('SELECT id FROM posts WHERE slug = ? AND type = ? AND id <> ?', [$slug, $type, $ignoreId])
            : one('SELECT id FROM posts WHERE slug = ? AND type = ?', [$slug, $type]);
        if (!$row) return $slug;
        $slug = $base . '-' . $i++;
    }
}

function post_int_arr(string $key, int $i): ?int
{
    $arr = (array)($_POST[$key] ?? []);
    $v = U::faToEnDigits((string)($arr[$i] ?? ''));
    $v = preg_replace('/[^\d-]/', '', $v);
    return $v === '' ? null : (int)$v;
}
