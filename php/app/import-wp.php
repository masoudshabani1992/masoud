<?php
/**
 * ایمپورت محتوای وردپرس از فایل WXR (ابزارها → خروجی)
 * نوشته‌ها → اخبار/بخشنامه، برگه‌ها → صفحات، محصولات ووکامرس → محصولات،
 * پیوست‌ها → کتابخانه رسانه، آدرس‌های قدیمی → ریدایرکت ۳۰۱.
 * تکرارپذیر: با جدول wp_map هر آیتم فقط یک بار ساخته و بار بعد به‌روز می‌شود.
 */
const WP_MAX_MEDIA = 20 * 1024 * 1024;

function wp_default_options(): array
{
    return ['posts' => true, 'pages' => true, 'products' => true, 'media' => true,
            'redirects' => true, 'draft' => false, 'limit' => 0, 'uploads_dir' => ''];
}

function wx_text(?SimpleXMLElement $node): string
{
    return $node === null ? '' : trim((string)$node);
}

function wp_parse(string $xmlPath): array
{
    if (!is_file($xmlPath)) throw new RuntimeException('فایل XML پیدا نشد.');
    $raw = (string)file_get_contents($xmlPath);
    if (trim($raw) === '') throw new RuntimeException('فایل XML خالی است.');
    // حذف کامنت‌های XML (بیرون از CDATA) — بعضی خروجی‌ها کامنت‌های نامعتبر دارند
    $chunks = preg_split('/(<!\[CDATA\[.*?\]\]>)/s', $raw, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$raw];
    foreach ($chunks as $i => $chunk) {
        if (str_starts_with($chunk, '<![CDATA[')) continue;
        $chunks[$i] = preg_replace('/<!--.*?-->/s', '', $chunk);
    }
    $raw = implode('', $chunks);
    // حذف نویسه‌های کنترلی غیرمجاز
    $raw = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $raw);
    libxml_use_internal_errors(true);
    $doc = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_PARSEHUGE);
    if (!$doc) {
        $e = libxml_get_last_error();
        throw new RuntimeException('فایل XML قابل خواندن نیست' . ($e ? ': ' . trim($e->message) : '.'));
    }
    $doc->registerXPathNamespace('wp', 'http://wordpress.org/export/1.2/');
    $doc->registerXPathNamespace('content', 'http://purl.org/rss/1.0/modules/content/');
    $doc->registerXPathNamespace('excerpt', 'http://wordpress.org/export/1.2/excerpt/');
    $channel = $doc->channel;
    if (!$channel) throw new RuntimeException('این فایل خروجی وردپرس (WXR) نیست؛ تگ channel پیدا نشد.');

    $baseUrl = wx_text($channel->children('wp', true)->base_blog_url)
        ?: wx_text($channel->children('wp', true)->base_site_url) ?: wx_text($channel->link);
    $host = '';
    if ($baseUrl && preg_match('#^https?://([^/]+)#i', $baseUrl, $m)) $host = preg_replace('/^www\./i', '', $m[1]);

    $items = [];
    foreach ($channel->item as $it) {
        $wp = $it->children('wp', true);
        $meta = [];
        foreach ($wp->postmeta as $pm) {
            $k = trim((string)$pm->meta_key);
            if ($k !== '') $meta[$k] = (string)$pm->meta_value;
        }
        $cats = [];
        foreach ($it->category as $c) {
            $attrs = $c->attributes();
            if ((string)$attrs['domain'] !== 'category') continue;
            $name = trim((string)$c);
            if ($name === '') continue;
            $cats[] = ['name' => $name, 'slug' => (string)$attrs['nicename']];
        }
        $items[] = [
            'id' => (int)$wp->post_id,
            'type' => trim((string)$wp->post_type),
            'status' => trim((string)$wp->status),
            'title' => trim((string)$it->title),
            'slug' => trim((string)$wp->post_name),
            'content' => (string)$it->children('content', true)->encoded,
            'excerpt' => (string)$it->children('excerpt', true)->encoded,
            'date' => trim((string)$wp->post_date) ?: trim((string)$wp->post_date_gmt),
            'link' => trim((string)$it->link),
            'parent' => (int)$wp->post_parent,
            'attachmentUrl' => trim((string)$wp->attachment_url),
            'mime' => trim((string)$wp->post_mime_type),
            'categories' => $cats,
            'meta' => $meta,
        ];
    }
    $counts = [];
    foreach ($items as $it) $counts[$it['type'] ?: 'unknown'] = ($counts[$it['type'] ?: 'unknown'] ?? 0) + 1;

    return ['title' => wx_text($channel->title), 'baseUrl' => $baseUrl, 'host' => $host,
            'items' => $items, 'counts' => $counts];
}

function wp_preview(array $doc, array $opts = []): array
{
    $opts = $opts + wp_default_options();
    $rows = [];
    $stats = ['posts' => 0, 'pages' => 0, 'products' => 0, 'media' => 0, 'skipped' => 0];
    foreach ($doc['items'] as $it) {
        if ($it['type'] === 'attachment') {
            $kind = 'media';
            $target = '/uploads/…' . wp_ext($it['attachmentUrl'], $it['mime']);
        } elseif ($it['type'] === 'product' || $it['type'] === 'product_variation') {
            $kind = 'products';
            $target = '/products/' . ($it['slug'] ?: U::slugify($it['title']));
        } elseif ($it['type'] === 'page') {
            $kind = 'pages';
            $target = '/p/' . ($it['slug'] ?: U::slugify($it['title']));
        } elseif ($it['type'] === 'post') {
            $kind = wp_is_circular($it) ? 'circulars' : 'posts';
            $target = wp_is_circular($it) ? '/circular/' . ($it['slug'] ?: U::slugify($it['title'])) : '/news/' . ($it['slug'] ?: U::slugify($it['title']));
        } else {
            $kind = 'skipped'; $target = '';
        }
        $enabled = $kind === 'skipped' ? false : (bool)($opts[$kind === 'circulars' ? 'posts' : $kind] ?? true);
        $exists = wp_find_map($it['type'], $it['id']);
        if (!$enabled) $stats['skipped']++; else $stats[$kind === 'circulars' ? 'posts' : $kind] = ($stats[$kind === 'circulars' ? 'posts' : $kind] ?? 0) + 1;
        $rows[] = ['id' => $it['id'], 'type' => $it['type'], 'title' => $it['title'], 'slug' => $it['slug'],
                   'date' => $it['date'], 'link' => $it['link'], 'kind' => $kind, 'target' => $target,
                   'enabled' => $enabled, 'exists' => (bool)$exists];
    }
    return ['doc' => $doc, 'rows' => $rows, 'stats' => $stats, 'counts' => $doc['counts']];
}

function wp_is_circular(array $it): bool
{
    foreach ($it['categories'] as $c) {
        if (mb_strpos($c['name'], 'بخشنامه') !== false) return true;
    }
    return false;
}

function wp_ext(string $url, string $mime): string
{
    $byMime = ['image/jpeg' => '.jpg', 'image/png' => '.png', 'image/webp' => '.webp', 'image/gif' => '.gif',
               'image/svg+xml' => '.svg', 'image/avif' => '.avif', 'application/pdf' => '.pdf'];
    if (isset($byMime[$mime])) return $byMime[$mime];
    $p = parse_url($url, PHP_URL_PATH) ?: '';
    $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
    return preg_match('/^[a-z0-9]{2,5}$/', $ext) ? '.' . $ext : '';
}

function wp_find_map(string $wpType, int $wpId)
{
    return one('SELECT * FROM wp_map WHERE wp_type = ? AND wp_id = ?', [$wpType, $wpId]);
}

function wp_save_map(string $wpType, int $wpId, string $table, int $localId, string $oldUrl, string $newUrl): void
{
    run("INSERT INTO wp_map (wp_type, wp_id, local_table, local_id, old_url, new_url, updated_at)
         VALUES (?,?,?,?,?,?, datetime('now'))
         ON CONFLICT(wp_type, wp_id) DO UPDATE SET local_table=excluded.local_table, local_id=excluded.local_id,
             old_url=excluded.old_url, new_url=excluded.new_url, updated_at=datetime('now')",
        [$wpType, $wpId, $table, $localId, $oldUrl, $newUrl]);
}

function wp_category_id(string $type, string $name, string $slug): int
{
    $slug = $slug !== '' ? $slug : U::slugify($name);
    $row = one('SELECT id FROM categories WHERE type = ? AND slug = ?', [$type, $slug]);
    if ($row) return (int)$row['id'];
    return insert('INSERT INTO categories (type, name, slug, sort) VALUES (?,?,?,?)', [$type, $name, $slug, 0]);
}

/** پاکسازی HTML: حذف کامنت‌های گوتنبرگ، شورت‌کدها و اسکریپت‌ها و نسبی‌کردن آدرس‌های سایت قدیمی */
function wp_clean_html(string $html, string $host, array $urlMap = []): string
{
    $out = $html;
    $out = preg_replace('/<!--\s*\/?wp:[\s\S]*?-->/', '', $out);
    $out = preg_replace('/\[caption[^\]]*\]/i', '', $out);
    $out = preg_replace('/\[\/?caption\]/i', '', $out);
    $out = preg_replace('/\[(\/?)[a-zA-Z_][a-zA-Z0-9_-]{0,40}[^\]]{0,300}\]/', '', $out);
    $out = preg_replace('/\s(?:srcset|sizes|data-srcset|data-sizes)="[^"]*"/i', '', $out);
    $out = preg_replace_callback('/<img([^>]*?)\sdata-src="([^"]+)"([^>]*)>/i', fn($m) => '<img' . $m[1] . ' src="' . $m[2] . '"' . $m[3] . '>', $out);
    if ($host !== '') {
        $out = preg_replace('#https?://(?:www\.)?' . preg_quote($host, '#') . '(?=[/"\'\s)>])#i', '', $out);
    }
    foreach ($urlMap as $from => $to) {
        if ($from !== '' && $to !== '') $out = str_replace($from, $to, $out);
    }
    $out = preg_replace('#<\s*(script|style|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $out);
    $out = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $out);
    $out = preg_replace('/javascript:/i', '', $out);
    if (mb_strpos($out, '<figure') === false && mb_strpos($out, '<p') === false) {
        $out = '<p>' . nl2br(U::esc(trim($out))) . '</p>';
    }
    return trim($out);
}

function wp_download(string $url): ?string
{
    try {
        $ctx = stream_context_create(['http' => ['timeout' => 20, 'user_agent' => 'KooshaCMS-Importer/1.0'],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $data = @file_get_contents($url, false, $ctx);
        if ($data === false || $data === '') return null;
        if (strlen($data) > WP_MAX_MEDIA) return null;
        return $data;
    } catch (Throwable $e) {
        return null;
    }
}

/** ذخیرهٔ پیوست وردپرس؛ اگر دانلود ممکن نبود، آدرس اصلی در کتابخانهٔ رسانه ثبت می‌شود */
function wp_media(array $it, array $opts, array &$logs): ?int
{
    $existing = wp_find_map('attachment', $it['id']);
    if ($existing) return (int)$existing['local_id'];
    $url = $it['attachmentUrl'];
    if ($url === '') return null;

    $bytes = null;
    $local = wp_local_media($opts['uploads_dir'] ?? '', $url);
    if ($local) $bytes = @file_get_contents($local);
    elseif (!empty($opts['fetch'])) $bytes = wp_download($url);

    $sub = gmdate('Y/m');
    $dir = rtrim(UPLOAD_DIR, '/') . '/' . $sub;
    $ext = wp_ext($url, $it['mime']);
    $mime = $it['mime'] ?: 'image/jpeg';
    $width = $height = null;
    $size = 0;

    if ($bytes !== null && $bytes !== '') {
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = bin2hex(random_bytes(8)) . $ext;
        $path = $dir . '/' . $name;
        @file_put_contents($path, $bytes);
        $size = strlen($bytes);
        $storedUrl = uploads_url($sub . '/' . $name);
        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($path);
            if ($info) { $width = (int)$info[0]; $height = (int)$info[1]; }
        }
    } else {
        $name = basename((string)parse_url($url, PHP_URL_PATH)) ?: ('wp-' . $it['id'] . $ext);
        $storedUrl = $url; // نمایش از سایت قدیمی تا زمانی که فایل جایگزین نشود
        $logs[] = 'رسانهٔ «' . $it['title'] . '» دانلود نشد؛ آدرس اصلی ثبت شد: ' . $url;
    }

    $id = insert('INSERT INTO media (filename, original_name, url, mime, size, width, height, alt, created_by)
                  VALUES (?,?,?,?,?,?,?,?,?)',
        [$name, $it['title'] ?: $name, $storedUrl, $mime, $size, $width, $height, $it['title'] ?: null, auth_user()['id'] ?? null]);
    wp_save_map('attachment', $it['id'], 'media', $id, $url, $storedUrl);
    return $id;
}

function wp_local_media(string $dir, string $url): ?string
{
    if ($dir === '') return null;
    if (!preg_match('#/wp-content/uploads/(.+)$#i', (string)parse_url($url, PHP_URL_PATH), $m)) return null;
    $rel = rawurldecode($m[1]);
    $base = realpath($dir);
    if (!$base) return null;
    $path = realpath($base . '/' . $rel);
    if (!$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) return null;
    return $path;
}

function wp_import(array $doc, array $opts = []): array
{
    $opts = $opts + wp_default_options();
    $logs = [];
    $stats = ['posts' => 0, 'pages' => 0, 'products' => 0, 'media' => 0, 'mediaSkipped' => 0,
              'redirects' => 0, 'skipped' => 0, 'updated' => 0];

    $host = (string)($doc['host'] ?? '');
    $atts = [];
    $items = [];
    foreach ($doc['items'] as $it) {
        if ($it['type'] === 'attachment') $atts[$it['id']] = $it; else $items[] = $it;
    }
    if ($opts['limit'] > 0) $items = array_slice($items, 0, (int)$opts['limit']);

    tx(function () use ($items, $atts, $opts, $host, &$stats, &$logs) {
        $urlMap = [];
        foreach ($atts as $aid => $a) {
            if (!$opts['media']) { $stats['mediaSkipped']++; continue; }
            if (wp_find_map('attachment', (int)$aid)) { $stats['mediaSkipped']++; continue; }
            $mid = wp_media($a, $opts, $logs);
            if ($mid) { $stats['media']++; $urlMap[$a['attachmentUrl']] = (string)val('SELECT url FROM media WHERE id = ?', [$mid]); }
            else $stats['mediaSkipped']++;
        }

        foreach ($items as $it) {
            $type = $it['type'];
            if ($type === 'post' && $opts['posts']) {
                $isCirc = wp_is_circular($it);
                $stats['posts']++;
                $slug = $it['slug'] ?: U::slugify($it['title']);
                $postType = $isCirc ? 'circular' : 'news';
                $catId = null;
                if (!empty($it['categories'])) {
                    $catType = $isCirc ? 'circular' : 'news';
                    $catId = wp_category_id($catType, $it['categories'][0]['name'], $it['categories'][0]['slug']);
                }
                $thumbId = null;
                $thumbKey = $it['meta']['_thumbnail_id'] ?? '';
                if ($thumbKey !== '' && isset($atts[(int)$thumbKey])) {
                    $mapped = wp_find_map('attachment', (int)$thumbKey);
                    if ($mapped) $thumbId = (int)$mapped['local_id'];
                }
                $body = wp_clean_html($it['content'], $host, $urlMap);
                $excerpt = wp_clean_html($it['excerpt'], $host, $urlMap);
                $status = $opts['draft'] ? 'draft' : (in_array($it['status'], ['publish', 'future'], true) ? 'published' : 'draft');
                $date = $it['date'] ?: date('Y-m-d H:i:s');
                $docNumber = ($it['meta']['_circular_number'] ?? '') ?: (($it['meta']['doc_number'] ?? '') ?: null);
                $existing = wp_find_map('post', $it['id']);
                if ($existing) {
                    run('UPDATE posts SET title=?, slug=?, excerpt=?, body=?, cover_id=?, category_id=?, status=?,
                                published_at=?, doc_number=?, updated_at=datetime(\'now\') WHERE id=?',
                        [$it['title'], $slug, $excerpt, $body, $thumbId, $catId, $status, $date, $docNumber, (int)$existing['local_id']]);
                    $pid = (int)$existing['local_id'];
                    $stats['updated']++;
                } else {
                    $pid = insert('INSERT INTO posts (type, title, slug, excerpt, body, cover_id, category_id, status, published_at, doc_number, author_id)
                                   VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                        [$postType, $it['title'], $slug, $excerpt, $body, $thumbId, $catId, $status, $date, $docNumber, auth_user()['id'] ?? null]);
                }
                wp_save_map('post', $it['id'], 'posts', $pid, $it['link'], post_url(['type' => $postType, 'slug' => $slug]));
            } elseif ($type === 'page' && $opts['pages']) {
                $stats['pages']++;
                $slug = $it['slug'] ?: U::slugify($it['title']);
                $body = wp_clean_html($it['content'], $host, $urlMap);
                $status = $opts['draft'] ? 'draft' : 'published';
                $existing = wp_find_map('post', $it['id']);
                if ($existing) {
                    run("UPDATE posts SET title=?, slug=?, body=?, status=?, updated_at=datetime('now') WHERE id=?",
                        [$it['title'], $slug, $body, $status, (int)$existing['local_id']]);
                    $pid = (int)$existing['local_id'];
                    $stats['updated']++;
                } else {
                    $pid = insert("INSERT INTO posts (type, title, slug, body, status, published_at, author_id)
                                   VALUES ('page',?,?,?,?,?,?)",
                        [$it['title'], $slug, $body, $status, $it['date'] ?: date('Y-m-d H:i:s'), auth_user()['id'] ?? null]);
                }
                wp_save_map('post', $it['id'], 'posts', $pid, $it['link'], '/p/' . $slug);
            } elseif (in_array($type, ['product', 'product_variation'], true) && $opts['products']) {
                if ($type === 'product_variation') { $stats['skipped']++; continue; }
                $stats['products']++;
                $slug = $it['slug'] ?: U::slugify($it['title']);
                $price = (int)($it['meta']['_regular_price'] ?? ($it['meta']['_price'] ?? 0));
                $body = wp_clean_html($it['content'], $host, $urlMap);
                $thumbId = null;
                $thumbKey = $it['meta']['_thumbnail_id'] ?? '';
                if ($thumbKey !== '' && isset($atts[(int)$thumbKey])) {
                    $mapped = wp_find_map('attachment', (int)$thumbKey);
                    if ($mapped) $thumbId = (int)$mapped['local_id'];
                }
                $gallery = [];
                $gids = $it['meta']['_product_image_gallery'] ?? '';
                foreach (array_filter(array_map('trim', explode(',', $gids))) as $g) {
                    $mapped = wp_find_map('attachment', (int)$g);
                    if ($mapped) $gallery[] = (int)$mapped['local_id'];
                }
                $existing = wp_find_map('product', $it['id']) ?: one('SELECT * FROM wp_map WHERE wp_type = ? AND wp_id = ?', ['post', $it['id']]);
                $pid = $existing ? (int)$existing['local_id'] : null;
                if ($pid) {
                    run("UPDATE products SET name=?, slug=?, model=?, body=?, short_desc=?, price=?, cover_id=?,
                                gallery_json=?, updated_at=datetime('now') WHERE id=?",
                        [$it['title'], $slug, ($it['meta']['_model'] ?? '') ?: null, $body,
                         U::truncate(U::stripTags($body), 160), $price ?: null, $thumbId,
                         json_encode($gallery, JSON_UNESCAPED_UNICODE), $pid]);
                    $stats['updated']++;
                } else {
                    $pid = insert('INSERT INTO products (name, slug, model, body, short_desc, price, cover_id, gallery_json, status)
                                   VALUES (?,?,?,?,?,?,?,?,?)',
                        [$it['title'], $slug, ($it['meta']['_model'] ?? '') ?: null, $body,
                         U::truncate(U::stripTags($body), 160), $price ?: null, $thumbId,
                         json_encode($gallery, JSON_UNESCAPED_UNICODE), 'available']);
                }
                wp_save_map('product', $it['id'], 'products', $pid, $it['link'], '/products/' . $slug);
            } else {
                $stats['skipped']++;
            }
        }

        if ($opts['redirects']) {
            $rows = all("SELECT old_url, new_url FROM wp_map WHERE old_url <> '' AND new_url <> '' AND local_table <> 'media'");
            foreach ($rows as $r) {
                $from = parse_url($r['old_url'], PHP_URL_PATH) ?: '';
                if ($from === '' || $from === '/') continue;
                $n = run('INSERT OR IGNORE INTO redirects (from_path, to_path, code) VALUES (?,?,301)', [$from, $r['new_url']]);
                if ($n > 0) $stats['redirects']++;
            }
        }
    });

    return ['stats' => $stats, 'logs' => $logs];
}
