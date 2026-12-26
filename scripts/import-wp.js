#!/usr/bin/env node
'use strict';
/**
 * انتقال محتوا از وردپرس در خط فرمان (برای فایل‌های بزرگ)
 *
 *   node scripts/import-wp.js wordpress.xml
 *   node scripts/import-wp.js wordpress.xml --dry            # فقط پیش‌نمایش
 *   node scripts/import-wp.js wordpress.xml --no-media       # بدون دانلود تصاویر
 *   node scripts/import-wp.js wordpress.xml --draft          # همه پیش‌نویس
 *   node scripts/import-wp.js wordpress.xml --no-redirects --limit=20
 *   node scripts/import-wp.js wordpress.xml --uploads-dir=./data/wp-uploads   # سایت قدیمی آفلاین است
 *
 * پیش‌نیاز: دیتابیس ساخته شده باشد (node server.js یک بار اجرا شود یا seedAll در این اسکریپت انجام می‌شود)
 */
const fs = require('fs');
const path = require('path');

const args = process.argv.slice(2);
const file = args.find((a) => !a.startsWith('--'));
if (!file) {
  console.error('استفاده: node scripts/import-wp.js <file.xml> [--dry] [--no-media] [--no-redirects] [--draft] [--limit=N] [--uploads-dir=./data/wp-uploads]');
  process.exit(1);
}
const full = path.resolve(file);
if (!fs.existsSync(full)) {
  console.error('فایل پیدا نشد:', full);
  process.exit(1);
}

const flag = (name) => args.includes('--' + name);
const value = (name) => {
  const hit = args.find((a) => a.startsWith('--' + name + '='));
  return hit ? hit.split('=')[1] : '';
};

// ساخت جداول و داده‌های پایه در صورت نبود
require('../src/schema').seedAll();

const { importWxr } = require('../src/import-wp');

(async () => {
  const xml = fs.readFileSync(full, 'utf8');
  const opts = {
    posts: !flag('no-posts'),
    pages: !flag('no-pages'),
    products: !flag('no-products'),
    media: !flag('no-media'),
    redirects: !flag('no-redirects'),
    draft: flag('draft'),
    dryRun: flag('dry'),
    limit: Number(value('limit')) || 0,
    uploadsDir: value('uploads-dir') || '',
  };
  console.log('→ شروع انتقال:', full);
  console.log('  گزینه‌ها:', JSON.stringify(opts));
  try {
    const stats = await importWxr(xml, opts, (msg) => console.log('  ' + msg));
    console.log('\n✔ پایان انتقال');
    console.log(JSON.stringify({
      news: stats.news, circulars: stats.circulars, pages: stats.pages, products: stats.products,
      media: stats.media, redirects: stats.redirects, updated: stats.updated,
      skipped: stats.skipped, errors: stats.errors.length,
    }, null, 2));
    if (stats.errors.length) {
      console.log('\nهشدارها:');
      stats.errors.slice(0, 30).forEach((e) => console.log('  •', e));
    }
  } catch (e) {
    console.error('✖ خطا:', e.message);
    process.exit(1);
  }
})();
