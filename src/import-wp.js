'use strict';
/**
 * انتقال محتوا از وردپرس (فایل خروجی WXR / Tools → Export)
 * ----------------------------------------------------------
 * • نوشته‌ها → اخبار (یا بخشنامه، اگر دسته «بخشنامه» داشته باشند)
 * • برگه‌ها → صفحات
 * • محصولات ووکامرس → محصولات (قیمت، SKU، گالری)
 * • پیوست‌ها → کتابخانه رسانه (دانلود تصاویر و PDF)
 * • آدرس‌های قدیمی → ریدایرکت ۳۰۱ خودکار
 * • تکرارپذیر: با wp_map هر آیتم فقط یک بار ساخته می‌شود و اجرای دوباره همان را به‌روز می‌کند
 */
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const sanitizeHtml = require('sanitize-html');
const { XMLParser } = require('fast-xml-parser');

const { all, get, run, tx } = require('./db');
const U = require('./util');
const { UPLOAD_DIR, imageSize } = require('./upload');

const MAX_MEDIA_BYTES = 20 * 1024 * 1024;
const DEFAULT_OPTIONS = {
  posts: true,
  pages: true,
  products: true,
  media: true,
  redirects: true,
  draft: false,
  dryRun: false,
  limit: 0,
  uploadsDir: '',   // پوشهٔ محلی wp-content/uploads برای سایت‌های آفلاین
};

/* ---------------- ابزارهای XML ---------------- */

function text(v) {
  if (v == null) return '';
  if (typeof v === 'string' || typeof v === 'number') return String(v);
  if (Array.isArray(v)) return text(v[0]);
  if (v.__cdata != null) return String(v.__cdata);
  if (v['#text'] != null) return String(v['#text']);
  return '';
}

function arr(v) {
  if (v == null) return [];
  return Array.isArray(v) ? v : [v];
}

function parseWxr(xml) {
  const parser = new XMLParser({
    ignoreAttributes: false,
    attributeNamePrefix: '@_',
    cdataPropName: '__cdata',
    textNodeName: '#text',
    trimValues: false,
  });
  let doc;
  try {
    doc = parser.parse(xml);
  } catch (e) {
    throw new Error('فایل XML قابل خواندن نیست: ' + e.message);
  }
  const channel = doc.rss && doc.rss.channel;
  if (!channel) {
    throw new Error('این فایل خروجی وردپرس (WXR) نیست؛ تگ <channel> پیدا نشد.');
  }
  const baseUrl = text(channel['wp:base_blog_url']) || text(channel['wp:base_site_url']) || text(channel.link);
  let host = '';
  try { host = new URL(baseUrl).hostname.replace(/^www\./, ''); } catch (e) { host = ''; }

  const items = arr(channel.item).map(normalizeItem);
  return {
    title: text(channel.title),
    baseUrl,
    host,
    items,
    counts: countByType(items),
  };
}

function countByType(items) {
  const c = {};
  items.forEach((it) => { c[it.type || 'unknown'] = (c[it.type || 'unknown'] || 0) + 1; });
  return c;
}

function normalizeItem(item) {
  const meta = {};
  arr(item['wp:postmeta']).forEach((m) => {
    const k = text(m['wp:meta_key']).trim();
    if (k) meta[k] = text(m['wp:meta_value']);
  });
  const cats = arr(item.category).map((c) => ({
    domain: (c && c['@_domain']) || '',
    name: text(c).trim(),
    slug: (c && c['@_nicename']) || '',
  }));
  return {
    id: Number(text(item['wp:post_id'])) || 0,
    type: text(item['wp:post_type']).trim(),
    status: text(item['wp:status']).trim(),
    title: text(item.title).trim(),
    slug: text(item['wp:post_name']).trim(),
    content: text(item['content:encoded']),
    excerpt: text(item['excerpt:encoded']),
    date: (text(item['wp:post_date']) || text(item['wp:post_date_gmt']) || '').trim(),
    link: text(item.link).trim(),
    parent: Number(text(item['wp:post_parent'])) || 0,
    menuOrder: Number(text(item['wp:menu_order'])) || 0,
    attachmentUrl: text(item['wp:attachment_url']).trim(),
    mime: text(item['wp:post_mime_type']).trim(),
    categories: cats.filter((c) => c.domain === 'category' && c.name),
    tags: cats.filter((c) => c.domain === 'post_tag' && c.name),
    meta,
  };
}

/* ---------------- HTML ---------------- */

const SANITIZE = {
  allowedTags: sanitizeHtml.defaults.allowedTags.concat([
    'img', 'figure', 'figcaption', 'h2', 'h3', 'h4', 'span', 'iframe', 'video', 'source',
    'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr', 'u', 's', 'picture',
  ]),
  allowedAttributes: {
    a: ['href', 'title', 'target', 'rel'],
    img: ['src', 'alt', 'title', 'width', 'height', 'loading'],
    iframe: ['src', 'width', 'height', 'allowfullscreen', 'frameborder', 'title'],
    video: ['src', 'poster', 'controls', 'width', 'height'],
    source: ['src', 'type', 'srcset'],
    picture: [],
    '*': ['class', 'id'],
  },
  allowedSchemes: ['http', 'https', 'mailto', 'tel'],
  transformTags: {
    a: sanitizeHtml.simpleTransform('a', { rel: 'noopener' }),
    iframe: (tagName, attribs) => {
      const src = attribs.src || '';
      if (!/^https:\/\/(www\.)?(youtube\.com|youtu\.be|aparat\.com|player\.|vimeo\.com)/.test(src)) {
        return { tagName: 'span', text: '' };
      }
      return { tagName: 'iframe', attribs: { ...attribs, loading: 'lazy' } };
    },
  },
  disallowedTagsMode: 'discard',
};

function escapeRe(s) {
  return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/** پاکسازی HTML وردپرس و تبدیل آدرس‌های قدیمی به آدرس‌های داخلی */
function cleanHtml(html, ctx) {
  let out = String(html || '');
  // حذف کامنت‌های بلوک گوتنبرگ
  out = out.replace(/<!--\s*\/?wp:[\s\S]*?-->/g, '');
  // شورت‌کدهای وردپرس/افزونه‌ها
  out = out.replace(/\[caption[^\]]*\]/gi, '').replace(/\[\/caption\]/gi, '');
  out = out.replace(/\[(?:\/)?[a-zA-Z_][a-zA-Z0-9_-]{0,40}[^\]]{0,300}\]/g, '');
  // srcset/sizes وردپرس به فایل‌های اندازه‌های مختلف اشاره می‌کند که منتقل نشده‌اند
  out = out.replace(/\s(?:srcset|sizes|data-srcset|data-sizes)="[^"]*"/gi, '');
  // نگه‌داشتن تصویر واقعی وقتی از lazy-load استفاده شده
  out = out.replace(/<img([^>]*?)\sdata-src="([^"]+)"([^>]*)>/gi, (m, a, src, b) => `<img${a} src="${src}"${b}>`);
  // آدرس‌های مطلق سایت قدیمی → نسبی
  if (ctx.host) {
    out = out.replace(new RegExp(`https?://(?:www\\.)?${escapeRe(ctx.host)}(?=[/"'\\s)>])`, 'gi'), '');
  }
  // آدرس فایل‌های رسانه‌ای که دانلود شده‌اند
  ctx.urlMap.forEach((to, from) => {
    if (from && to) out = out.split(from).join(to);
  });
  return sanitizeHtml(out, SANITIZE);
}

/* ---------------- رسانه ---------------- */

function extFromUrl(url, mime) {
  const byMime = {
    'image/jpeg': '.jpg', 'image/png': '.png', 'image/webp': '.webp', 'image/gif': '.gif',
    'image/svg+xml': '.svg', 'image/avif': '.avif', 'application/pdf': '.pdf',
  };
  if (byMime[mime]) return byMime[mime];
  let p = '';
  try { p = new URL(url).pathname; } catch (e) { p = url; }
  const ext = path.extname(p).toLowerCase();
  return /^\.[a-z0-9]{2,5}$/.test(ext) ? ext : '';
}

/**
 * اگر پوشهٔ wp-content/uploads وردپرس به‌صورت محلی در دسترس باشد، فایل از دیسک خوانده می‌شود
 * (برای سایت‌هایی که دیگر آنلاین نیستند و تصاویرشان قابل دانلود نیست)
 */
function localMediaPath(uploadsDir, url) {
  if (!uploadsDir) return null;
  const m = /\/wp-content\/uploads\/(.+)$/i.exec(String(url || '').split('?')[0]);
  if (!m) return null;
  const rel = decodeURIComponent(m[1]);
  const base = path.resolve(uploadsDir);
  const p = path.resolve(base, rel);
  if (p !== base && !p.startsWith(base + path.sep)) return null; // جلوگیری از خروج از پوشه
  return fs.existsSync(p) ? p : null;
}

async function downloadMedia(url) {
  const res = await fetch(url, {
    headers: { 'user-agent': 'KooshaCMS-Importer/1.0' },
    signal: AbortSignal.timeout(25000),
  });
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const buf = Buffer.from(await res.arrayBuffer());
  if (!buf.length) throw new Error('فایل خالی است');
  if (buf.length > MAX_MEDIA_BYTES) throw new Error('حجم فایل بیش از ۲۰ مگابایت');
  return buf;
}

function existingWpMap(wpType, wpId) {
  return get('SELECT * FROM wp_map WHERE wp_type = ? AND wp_id = ?', [wpType, wpId]);
}

function saveWpMap(wpType, wpId, localTable, localId, oldUrl, newUrl) {
  run(
    `INSERT INTO wp_map (wp_type, wp_id, local_table, local_id, old_url, new_url, updated_at)
     VALUES (?,?,?,?,?,?, datetime('now'))
     ON CONFLICT(wp_type, wp_id) DO UPDATE SET
       local_table = excluded.local_table, local_id = excluded.local_id,
       old_url = excluded.old_url, new_url = excluded.new_url, updated_at = datetime('now')`,
    [wpType, wpId, localTable, localId, oldUrl || '', newUrl || '']
  );
}

/* ---------------- کمکی‌های محتوا ---------------- */

function uniqueSlug(base, existsFn) {
  let slug = (base || 'item').slice(0, 170) || 'item';
  if (!existsFn(slug)) return slug;
  for (let i = 2; i < 200; i += 1) {
    const candidate = `${slug}-${i}`;
    if (!existsFn(candidate)) return candidate;
  }
  return `${slug}-${crypto.randomBytes(3).toString('hex')}`;
}

function mapStatus(it, opts) {
  if (opts.draft) return { status: 'draft', published_at: null };
  const s = it.status;
  if (s === 'future') return { status: 'scheduled', published_at: it.date || null };
  if (s === 'publish') return { status: 'published', published_at: it.date || null };
  if (s === 'draft' || s === 'pending' || s === 'private') return { status: 'draft', published_at: null };
  return { status: 'draft', published_at: null };
}

function isCircular(it) {
  if (/circular|bakhshname|bakhshnameh|bakhshname-ha/i.test(it.type)) return true;
  return it.categories.some((c) => /بخشنامه|circular|bakhshname/i.test(c.name + ' ' + c.slug));
}

function catTypeFor(kind) {
  return kind === 'circular' ? 'circular' : 'news';
}

function mapCategory(name, type) {
  if (!name) return null;
  const row = get('SELECT id FROM categories WHERE type = ? AND (name = ? OR slug = ?)', [type, name, name]);
  if (row) return row.id;
  const base = U.slugify(name) || `cat-${Date.now().toString(36)}`;
  const slug = uniqueSlug(base, (s) => !!get('SELECT id FROM categories WHERE type = ? AND slug = ?', [type, s]));
  const r = run(
    'INSERT INTO categories (type, name, slug, sort) VALUES (?,?,?,?)',
    [type, name, slug, 99]
  );
  return Number(r.lastInsertRowid);
}

function yoast(it) {
  const m = it.meta || {};
  return {
    seo_title: m._yoast_wpseo_title || m.rank_math_title || '',
    seo_description: m._yoast_wpseo_metadesc || m.rank_math_description || '',
    seo_keywords: m._yoast_wpseo_focuskw || m.rank_math_focus_keyword || '',
  };
}

function oldPathOf(link) {
  if (!link) return '';
  try {
    const u = new URL(link);
    return decodeURIComponent(u.pathname) + (u.search || '');
  } catch (e) {
    return '';
  }
}

/* ---------------- فرایند اصلی ---------------- */

/**
 * @param {string} xml محتوای فایل WXR
 * @param {object} options گزینه‌های انتقال
 * @param {(msg:string)=>void} onLog گزارش زنده
 */
async function importWxr(xml, options = {}, onLog = () => {}) {
  const opts = { ...DEFAULT_OPTIONS, ...options };
  const parsed = parseWxr(xml);
  const stats = {
    baseUrl: parsed.baseUrl,
    items: parsed.items.length,
    news: 0, circulars: 0, pages: 0, products: 0,
    media: 0, mediaSkipped: 0, redirects: 0, skipped: 0,
    updated: 0, errors: [],
    byType: parsed.counts,
    dryRun: !!opts.dryRun,
  };

  const ctx = { host: parsed.host, urlMap: new Map() };
  const attachments = new Map();
  parsed.items.filter((i) => i.type === 'attachment').forEach((a) => attachments.set(a.id, a));

  onLog(`فایل خوانده شد: ${parsed.items.length} آیتم، دامنهٔ قبلی: ${parsed.host || 'نامشخص'}`);

  /* --- ۱) رسانه: دانلود پیوست‌های مرتبط --- */
  // نقشهٔ پیوست‌های هر نوشته (گالری محصول و تصاویر داخل محتوا)
  const childrenOf = new Map();
  parsed.items.forEach((a) => {
    if (a.type !== 'attachment') return;
    if (!childrenOf.has(a.parent)) childrenOf.set(a.parent, []);
    childrenOf.get(a.parent).push(a);
  });

  const needed = [];
  parsed.items.forEach((it) => {
    const isContent = (it.type === 'post' && opts.posts) || (it.type === 'page' && opts.pages)
      || (it.type === 'product' && opts.products);
    if (!isContent) return;
    const thumb = Number(it.meta._thumbnail_id) || 0;
    if (thumb && attachments.has(thumb)) needed.push(attachments.get(thumb));
    (childrenOf.get(it.id) || []).forEach((a) => needed.push(a));
  });

  const uniqueNeeded = [...new Map(needed.map((a) => [a.id, a])).values()];
  onLog(`پیوست‌های مرتبط: ${uniqueNeeded.length}`);

  for (const att of uniqueNeeded) {
    if (!att.attachmentUrl) { stats.mediaSkipped += 1; continue; }
    const prev = existingWpMap('attachment', att.id);
    if (prev && prev.local_table === 'media') {
      const m = get('SELECT * FROM media WHERE id = ?', [prev.local_id]);
      if (m) {
        ctx.urlMap.set(att.attachmentUrl, m.url);
        ctx.urlMap.set(oldPathOf(att.attachmentUrl), m.url);
        stats.mediaSkipped += 1;
        continue;
      }
    }
    if (!opts.media || opts.dryRun) { stats.mediaSkipped += 1; continue; }
    try {
      const localPath = localMediaPath(opts.uploadsDir, att.attachmentUrl);
      const buf = localPath ? fs.readFileSync(localPath) : await downloadMedia(att.attachmentUrl);
      const ext = extFromUrl(att.attachmentUrl, att.mime);
      const filename = 'wp-' + crypto.createHash('sha1').update(att.attachmentUrl).digest('hex').slice(0, 12) + ext;
      const dest = path.join(UPLOAD_DIR, filename);
      if (!fs.existsSync(dest)) fs.writeFileSync(dest, buf);
      const dim = att.mime.startsWith('image/') ? imageSize(dest) : {};
      const localUrl = '/uploads/' + filename;
      const alt = (att.meta._wp_attachment_image_alt || att.title || '').slice(0, 200);
      const r = run(
        `INSERT INTO media (filename, original_name, url, mime, size, width, height, alt, created_by)
         VALUES (?,?,?,?,?,?,?,?,?)`,
        [filename, att.attachmentUrl.split('/').pop() || filename, localUrl, att.mime || 'application/octet-stream',
          buf.length, dim.width || null, dim.height || null, alt, opts.userId || null]
      );
      const mediaId = Number(r.lastInsertRowid);
      saveWpMap('attachment', att.id, 'media', mediaId, att.attachmentUrl, localUrl);
      ctx.urlMap.set(att.attachmentUrl, localUrl);
      ctx.urlMap.set(oldPathOf(att.attachmentUrl), localUrl);
      stats.media += 1;
    } catch (e) {
      stats.errors.push(`رسانه ${att.attachmentUrl}: ${e.message}`);
    }
  }

  /* --- ۲) نوشته‌ها، برگه‌ها و محصولات --- */
  let counter = 0;
  const limit = Number(opts.limit) || 0;

  const job = () => {
    for (const it of parsed.items) {
      if (limit && counter >= limit) break;
      if (it.type === 'attachment' || it.type === 'nav_menu_item' || it.type === 'custom_css'
        || it.type === 'customize_changeset' || it.type === 'oembed_cache' || it.type === 'wp_block') continue;

      try {
        if (it.type === 'post' && opts.posts) {
          importPost(it, ctx, opts, stats);
          counter += 1;
        } else if (it.type === 'page' && opts.pages) {
          importPage(it, ctx, opts, stats);
          counter += 1;
        } else if (it.type === 'product' && opts.products) {
          importProduct(it, ctx, opts, stats, parsed.items, attachments);
          counter += 1;
        } else {
          stats.skipped += 1;
        }
      } catch (e) {
        stats.errors.push(`${it.title || it.id}: ${e.message}`);
      }
    }
  };

  if (opts.dryRun) {
    // پیش‌نمایش: همهٔ نوشتن‌ها انجام می‌شود و در پایان تراکنش برگشت می‌خورد
    const ROLLBACK = new Error('__dry_run_rollback__');
    try {
      tx(() => { job(); throw ROLLBACK; });
    } catch (e) {
      if (e !== ROLLBACK) throw e;
    }
  } else {
    tx(job);
  }

  onLog(`اخبار: ${stats.news} · بخشنامه: ${stats.circulars} · صفحات: ${stats.pages} · محصولات: ${stats.products}`);

  /* --- ۳) ریدایرکت آدرس‌های قدیمی --- */
  if (opts.redirects && !opts.dryRun) {
    const maps = all(
      "SELECT old_url, new_url, local_table, local_id FROM wp_map WHERE old_url <> '' AND new_url <> '' AND local_table <> 'media'"
    ).filter((m) => {
      // فقط مقصدهای منتشرشده ریدایرکت می‌شوند (پیش‌نویس نباید آدرس بگیرد)
      if (m.local_table === 'posts') {
        const p = get('SELECT status FROM posts WHERE id = ?', [m.local_id]);
        return p && p.status === 'published';
      }
      return true;
    });
    maps.forEach((m) => {
      const from = oldPathOf(m.old_url);
      if (!from || from === '/' || from === m.new_url) return;
      const r = run(
        'INSERT OR IGNORE INTO redirects (from_path, to_path, code) VALUES (?,?,301)',
        [from, m.new_url]
      );
      if (r.changes > 0) stats.redirects += 1;
    });
    // آدرس‌های ?p=123 هم ریدایرکت شوند
    maps.forEach((m) => {
      const idMatch = /[?&]p=(\d+)/.exec(m.old_url || '');
      if (!idMatch) return;
      const r = run('INSERT OR IGNORE INTO redirects (from_path, to_path, code) VALUES (?,?,301)',
        [`/?p=${idMatch[1]}`, m.new_url]);
      if (r.changes > 0) stats.redirects += 1;
    });
  }

  onLog(`ریدایرکت‌های ساخته‌شده: ${stats.redirects}`);
  return stats;
}

/* ---------------- هر نوع محتوا ---------------- */

function importPost(it, ctx, opts, stats) {
  if (!it.title && !it.content) { stats.skipped += 1; return; }
  const kind = isCircular(it) ? 'circular' : 'news';
  const prev = existingWpMap('post', it.id);
  const prevRow = prev && prev.local_id ? get('SELECT * FROM posts WHERE id = ?', [prev.local_id]) : null;

  const slug = uniqueSlug(it.slug || U.slugify(it.title), (s) =>
    !!get('SELECT id FROM posts WHERE type = ? AND slug = ? AND id <> ?', [kind, s, prevRow ? prevRow.id : 0]));

  const { status, published_at } = mapStatus(it, opts);
  const seo = yoast(it);
  const catId = it.categories.length ? mapCategory(it.categories[0].name, catTypeFor(kind)) : null;
  const thumbId = Number(it.meta._thumbnail_id) || 0;
  const coverId = thumbId ? mediaIdForWp(thumbId) : null;
  const body = cleanHtml(it.content, ctx).trim();
  const excerpt = U.truncate(U.stripTags(it.excerpt || it.content), 220).trim();

  const docNumber = kind === 'circular'
    ? ((/شماره[^\d۰-۹]{0,10}([۰-۹0-9]+[/-][۰-۹0-9]+)/.exec(it.title) || [])[1] || '')
    : '';

  if (prevRow) {
    run(
      `UPDATE posts SET type=?, title=?, slug=?, excerpt=?, body=?, cover_id=?, category_id=?, status=?,
         published_at=?, seo_title=?, seo_description=?, seo_keywords=?, doc_number=?, doc_date=?,
         updated_at=datetime('now') WHERE id=?`,
      [kind, it.title || prevRow.title, slug, excerpt, body, coverId, catId, status, published_at,
        seo.seo_title, seo.seo_description, seo.seo_keywords,
        kind === 'circular' ? docNumber : prevRow.doc_number,
        kind === 'circular' ? (it.date || prevRow.doc_date) : prevRow.doc_date,
        prevRow.id]
    );
    stats.updated += 1;
  } else {
    run(
      `INSERT INTO posts (type, title, slug, excerpt, body, cover_id, category_id, status, published_at,
         seo_title, seo_description, seo_keywords, canonical, robots, doc_number, doc_date, created_at, author_id)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
      [kind, it.title || 'بدون عنوان', slug, excerpt, body, coverId, catId, status, published_at,
        seo.seo_title, seo.seo_description, seo.seo_keywords, '', 'index,follow',
        kind === 'circular' ? docNumber : null,
        kind === 'circular' ? (it.date || null) : null,
        it.date || null, opts.userId || null]
    );
  }

  const row = get('SELECT * FROM posts WHERE type = ? AND slug = ?', [kind, slug]);
  const newUrl = kind === 'circular' ? `/circular/${slug}` : `/news/${slug}`;
  saveWpMap('post', it.id, 'posts', row.id, it.link || '', newUrl);
  if (kind === 'circular') stats.circulars += 1; else stats.news += 1;
}

function importPage(it, ctx, opts, stats) {
  if (!it.title) { stats.skipped += 1; return; }
  const prev = existingWpMap('page', it.id);
  const prevRow = prev && prev.local_id ? get('SELECT * FROM posts WHERE id = ?', [prev.local_id]) : null;
  const slug = uniqueSlug(it.slug || U.slugify(it.title), (s) =>
    !!get('SELECT id FROM posts WHERE type = ? AND slug = ? AND id <> ?', ['page', s, prevRow ? prevRow.id : 0]));
  const { status } = mapStatus(it, opts);
  const seo = yoast(it);
  const body = cleanHtml(it.content, ctx).trim();
  const thumbId = Number(it.meta._thumbnail_id) || 0;
  const coverId = thumbId ? mediaIdForWp(thumbId) : null;

  if (prevRow) {
    run(
      `UPDATE posts SET title=?, slug=?, excerpt=?, body=?, cover_id=?, status=?, seo_title=?,
         seo_description=?, seo_keywords=?, updated_at=datetime('now') WHERE id=?`,
      [it.title, slug, U.truncate(U.stripTags(it.excerpt || it.content), 220), body, coverId, status,
        seo.seo_title, seo.seo_description, seo.seo_keywords, prevRow.id]
    );
    stats.updated += 1;
  } else {
    run(
      `INSERT INTO posts (type, title, slug, excerpt, body, cover_id, status, published_at,
         seo_title, seo_description, seo_keywords, robots, template, created_at, author_id)
       VALUES ('page',?,?,?,?,?,?,?,?,?,?, 'index,follow', 'standard', ?, ?)`,
      [it.title, slug, U.truncate(U.stripTags(it.excerpt || it.content), 220), body, coverId, status,
        it.date || null, seo.seo_title, seo.seo_description, seo.seo_keywords, it.date || null, opts.userId || null]
    );
  }
  const row = get("SELECT id FROM posts WHERE type = 'page' AND slug = ?", [slug]);
  saveWpMap('page', it.id, 'posts', row.id, it.link || '', `/p/${slug}`);
  stats.pages += 1;
}

function mediaIdForWp(wpThumbId) {
  const m = get("SELECT local_id FROM wp_map WHERE wp_type = 'attachment' AND wp_id = ?", [wpThumbId]);
  return m ? m.local_id : null;
}

function importProduct(it, ctx, opts, stats, allItems, attachments) {
  if (!it.title) { stats.skipped += 1; return; }
  const prev = existingWpMap('product', it.id);
  const prevRow = prev && prev.local_id ? get('SELECT * FROM products WHERE id = ?', [prev.local_id]) : null;
  const slug = uniqueSlug(it.slug || U.slugify(it.title), (s) =>
    !!get('SELECT id FROM products WHERE slug = ? AND id <> ?', [s, prevRow ? prevRow.id : 0]));

  const m = it.meta;
  const priceRaw = Number(String(m._price || m._regular_price || '').replace(/[^\d.]/g, ''));
  const price = Number.isFinite(priceRaw) && priceRaw > 0 ? Math.round(priceRaw) : null;
  const coverId = Number(m._thumbnail_id) ? mediaIdForWp(Number(m._thumbnail_id)) : null;

  const galleryIds = [];
  allItems.forEach((a) => {
    if (a.type !== 'attachment' || a.parent !== it.id) return;
    if (!String(a.mime).startsWith('image/')) return;
    const g = mediaIdForWp(a.id);
    if (g && g !== coverId) galleryIds.push(g);
  });

  const status = it.status === 'publish' ? 'available' : 'soon';
  const seo = yoast(it);
  const body = cleanHtml(it.content, ctx).trim();

  if (prevRow) {
    run(
      `UPDATE products SET name=?, slug=?, short_desc=?, body=?, price=?, cover_id=?, gallery_json=?,
         status=?, seo_title=?, seo_description=?, seo_keywords=?, updated_at=datetime('now') WHERE id=?`,
      [it.title, slug, U.truncate(U.stripTags(it.excerpt), 200), body, price, coverId,
        JSON.stringify(galleryIds), status, seo.seo_title, seo.seo_description, seo.seo_keywords, prevRow.id]
    );
    stats.updated += 1;
  } else {
    run(
      `INSERT INTO products (name, slug, model, short_desc, body, price, status, gallery_json, cover_id,
         seo_title, seo_description, seo_keywords, sort, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
      [it.title, slug, m._sku || '', U.truncate(U.stripTags(it.excerpt), 200), body, price, status,
        JSON.stringify(galleryIds), coverId, seo.seo_title, seo.seo_description, seo.seo_keywords,
        100, it.date || null]
    );
  }
  const row = get('SELECT id FROM products WHERE slug = ?', [slug]);
  saveWpMap('product', it.id, 'products', row.id, it.link || '', `/products/${slug}`);
  stats.products += 1;
}

/* ---------------- پیش‌نمایش بدون تغییر دیتابیس ---------------- */

function previewWxr(xml) {
  const parsed = parseWxr(xml);
  const items = parsed.items.filter((i) => !['attachment', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'wp_block'].includes(i.type));
  const sample = (type) => items.filter((i) => i.type === type).slice(0, 5).map((i) => i.title);
  return {
    title: parsed.title,
    baseUrl: parsed.baseUrl,
    host: parsed.host,
    total: parsed.items.length,
    attachments: parsed.items.filter((i) => i.type === 'attachment').length,
    posts: items.filter((i) => i.type === 'post').length,
    circulars: items.filter((i) => i.type === 'post' && isCircular(i)).length,
    pages: items.filter((i) => i.type === 'page').length,
    products: items.filter((i) => i.type === 'product').length,
    categories: [...new Set(items.flatMap((i) => i.categories.map((c) => c.name)))].slice(0, 30),
    samplePosts: sample('post'),
    samplePages: sample('page'),
    sampleProducts: sample('product'),
    counts: parsed.counts,
  };
}

module.exports = { importWxr, parseWxr, previewWxr, DEFAULT_OPTIONS };
