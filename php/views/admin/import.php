<div class="page-head">
  <div>
    <h1>انتقال از وردپرس</h1>
    <div class="sub">فایل خروجی WXR (ابزارها → خروجی) را آپلود کنید؛ ابتدا پیش‌نمایش، بعد اجرا</div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><span>۱) آپلود فایل XML</span></div>
  <div style="padding:18px">
    <form method="post" action="/admin/import" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
      <input type="hidden" name="action" value="upload">
      <div class="field" style="flex:1;min-width:260px;margin:0"><label>فایل WXR</label><input type="file" name="xml" accept=".xml,text/xml" required></div>
      <button class="btn btn-primary" type="submit">آپلود و پیش‌نمایش</button>
    </form>
    <?php if ($files): ?>
      <div class="hint" style="margin-top:12px">
        فایل‌های موجود:
        <?php foreach ($files as $f): ?>
          <a href="/admin/import?file=<?= U::esc(rawurlencode($f)) ?>&preview=1" class="mono" style="margin-inline-start:8px"><?= U::esc($f) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-error"><span>!</span><span><?= U::esc($error) ?></span></div>
<?php endif; ?>

<?php if ($preview): ?>
  <div class="panel">
    <div class="panel-head"><span>۲) پیش‌نمایش «<?= U::esc($preview['doc']['title'] ?: $file) ?>»</span></div>
    <div style="padding:18px">
      <div class="stat-grid" style="grid-template-columns:repeat(5,1fr)">
        <div class="stat"><div class="ico">📰</div><div><b><?= U::toFa($preview['stats']['posts'] ?? 0) ?></b><span>خبر/بخشنامه</span></div></div>
        <div class="stat"><div class="ico">📄</div><div><b><?= U::toFa($preview['stats']['pages'] ?? 0) ?></b><span>برگه</span></div></div>
        <div class="stat"><div class="ico">🚗</div><div><b><?= U::toFa($preview['stats']['products'] ?? 0) ?></b><span>محصول</span></div></div>
        <div class="stat"><div class="ico">🖼</div><div><b><?= U::toFa($preview['stats']['media'] ?? 0) ?></b><span>رسانه</span></div></div>
        <div class="stat"><div class="ico">↪</div><div><b><?= U::toFa($preview['stats']['skipped'] ?? 0) ?></b><span>رد‌شده</span></div></div>
      </div>
      <p class="muted" style="font-size:12.5px">
        دامنهٔ سایت مبدأ: <span class="mono"><?= U::esc($preview['doc']['host'] ?: '—') ?></span> ·
        آدرس پایه: <span class="mono"><?= U::esc($preview['doc']['baseUrl'] ?: '—') ?></span>
      </p>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>#</th><th>نوع</th><th>عنوان</th><th>مقصد</th><th>وضعیت</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($preview['rows'], 0, 400) as $r): ?>
          <tr>
            <td class="muted"><?= U::toFa($r['id']) ?></td>
            <td><?= U::esc($r['type']) ?></td>
            <td class="title-cell"><?= U::esc(U::truncate($r['title'], 70)) ?>
              <div class="muted" style="font-size:11px" dir="ltr"><?= U::esc($r['link']) ?></div>
            </td>
            <td class="mono" dir="ltr"><?= U::esc($r['target']) ?></td>
            <td>
              <?php if ($r['exists']): ?><span class="status-pill status-done">قبلاً منتقل شده</span>
              <?php elseif (!$r['enabled']): ?><span class="status-pill status-new">رد می‌شود</span>
              <?php else: ?><span class="status-pill status-new">جدید</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <form method="post" action="/admin/import" class="panel">
    <div class="panel-head"><span>۳) اجرای ایمپورت</span></div>
    <div style="padding:18px">
      <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
      <input type="hidden" name="action" value="run">
      <input type="hidden" name="file" value="<?= U::esc($file) ?>">
      <div class="form-grid">
        <label class="check"><input type="checkbox" name="posts" value="1" checked> نوشته‌ها → اخبار/بخشنامه</label>
        <label class="check"><input type="checkbox" name="pages" value="1" checked> برگه‌ها → صفحات</label>
        <label class="check"><input type="checkbox" name="products" value="1" checked> محصولات</label>
        <label class="check"><input type="checkbox" name="media" value="1" checked> رسانه‌ها</label>
        <label class="check"><input type="checkbox" name="redirects" value="1" checked> ریدایرکت ۳۰۱ آدرس‌های قدیمی</label>
        <label class="check"><input type="checkbox" name="draft" value="1"> انتقال به‌صورت پیش‌نویس</label>
        <label class="check"><input type="checkbox" name="fetch" value="1"> دانلود تصاویر از سایت قدیمی (نیازمند اینترنت)</label>
      </div>
      <div class="form-grid" style="margin-top:12px">
        <div class="field"><label>محدودیت تعداد آیتم (۰ = همه)</label><input name="limit" dir="ltr" value="0"></div>
        <div class="field"><label>پوشهٔ محلی wp-content/uploads (اختیاری)</label><input name="uploads_dir" dir="ltr" placeholder="/home/user/public_html/wp-content/uploads"></div>
      </div>
      <button class="btn btn-primary" type="submit" style="margin-top:12px" data-confirm="ایمپورت اجرا شود؟">اجرای ایمپورت</button>
      <p class="hint">ایمپورت تکرارپذیر است؛ اجرای دوباره همان آیتم‌ها را به‌روزرسانی می‌کند و محتوای تکراری نمی‌سازد.</p>
    </div>
  </form>
<?php endif; ?>

<?php if (!empty($logs)): ?>
  <div class="panel">
    <div class="panel-head"><span>گزارش</span></div>
    <div style="padding:16px 18px;font-size:12.5px;line-height:2">
      <?php foreach ($logs as $l): ?><div>• <?= U::esc($l) ?></div><?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
