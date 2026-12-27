<div class="page-head">
  <div>
    <h1>کتابخانهٔ رسانه</h1>
    <div class="sub"><?= U::toFa(count($rows)) ?> فایل — تصاویر JPG/PNG/WebP/SVG و PDF (حداکثر ۸ مگابایت)</div>
  </div>
</div>

<form method="post" action="/admin/media" enctype="multipart/form-data" class="panel">
  <div class="panel-head"><span>آپلود فایل جدید</span></div>
  <div style="padding:18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
    <div class="field" style="flex:1;min-width:220px;margin:0"><label>فایل</label><input type="file" name="file" accept="image/*,application/pdf" required></div>
    <div class="field" style="flex:1;min-width:200px;margin:0"><label>متن جایگزین (alt)</label><input name="alt" placeholder="توضیح تصویر برای سئو"></div>
    <button class="btn btn-primary" type="submit">آپلود</button>
  </div>
</form>

<div class="panel">
  <div class="panel-head"><span>فایل‌ها</span></div>
  <div style="padding:18px;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px">
    <?php foreach ($rows as $m): $isImg = str_starts_with((string)$m['mime'], 'image/'); ?>
      <div style="border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff">
        <?php if ($isImg): ?>
          <img src="<?= U::esc($m['url']) ?>" alt="<?= U::esc($m['alt']) ?>" style="width:100%;height:110px;object-fit:cover;display:block">
        <?php else: ?>
          <div style="height:110px;display:grid;place-items:center;background:#f3f7fb;font-size:30px">📄</div>
        <?php endif; ?>
        <div style="padding:8px 10px;font-size:11.5px">
          <div style="display:flex;justify-content:space-between;gap:6px">
            <b class="mono">#<?= (int)$m['id'] ?></b>
            <span class="muted"><?= U::faBytes((int)$m['size']) ?></span>
          </div>
          <div class="muted" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= U::esc($m['original_name']) ?></div>
          <div style="display:flex;gap:6px;margin-top:6px">
            <button type="button" class="btn btn-ghost btn-sm" onclick="copyText('<?= (int)$m['id'] ?>');this.textContent='کپی شد'">کپی شناسه</button>
            <form method="post" action="/admin/media/<?= (int)$m['id'] ?>/delete" style="margin:0" data-confirm="فایل حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="muted">هنوز فایلی آپلود نشده است.</p><?php endif; ?>
  </div>
</div>
