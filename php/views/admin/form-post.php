<?php
$src = is_array($row) ? $row : [];
$val = function ($k, $d = '') use ($src) { return $src[$k] ?? $d; };
$extra = $val;
$isCirc = $type === 'circular';
?>
<div class="page-head">
  <div>
    <h1><?= $row ? 'ویرایش' : 'ایجاد' ?> <?= $isCirc ? 'بخشنامه' : ($type === 'page' ? 'صفحه' : 'خبر') ?></h1>
    <div class="sub">
      <?= $row ? 'آخرین ویرایش: ' . U::faDateTime($row['updated_at']) : 'مورد جدید' ?>
      <?php if ($row && $row['status'] === 'published'): ?>
        · <a href="<?= U::esc(post_url($row)) ?>" target="_blank">مشاهده در سایت ↗</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="actions">
    <a href="/admin/posts?type=<?= U::esc($type) ?>" class="btn btn-ghost">بازگشت</a>
  </div>
</div>

<?php if (!empty($errMsg)): ?><div class="alert alert-error"><span>!</span><span><?= U::esc($errMsg) ?></span></div><?php endif; ?>

<form method="post" action="/admin/posts/save">
  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
  <input type="hidden" name="type" value="<?= U::esc($type) ?>">

  <div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
    <div>
      <div class="panel">
        <div class="panel-head"><span>محتوای اصلی</span></div>
        <div style="padding:18px">
          <div class="field">
            <label for="title">عنوان *</label>
            <input id="title" name="title" required value="<?= U::esc($extra('title')) ?>" maxlength="200">
          </div>
          <div class="field">
            <label for="slug">اسلاگ (آدرس)</label>
            <input id="slug" name="slug" dir="ltr" value="<?= U::esc($val('slug')) ?>" placeholder="خالی بگذارید تا از عنوان ساخته شود">
          </div>
          <div class="field">
            <label for="excerpt">خلاصه</label>
            <textarea id="excerpt" name="excerpt" rows="3" maxlength="400"><?= U::esc($extra('excerpt')) ?></textarea>
            <div class="hint">خالی بماند، از ابتدای متن ساخته می‌شود.</div>
          </div>
          <div class="field">
            <label for="body">متن</label>
            <textarea id="body" name="body" rows="20" dir="auto" style="font-family:inherit"><?= U::esc($extra('body')) ?></textarea>
            <div class="hint">HTML ساده مجاز است: &lt;p&gt;، &lt;h2&gt;، &lt;ul&gt;، &lt;img&gt;، &lt;a&gt;.</div>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>سئو</span></div>
        <div style="padding:18px">
          <div class="field"><label>عنوان سئو</label><input name="seo_title" value="<?= U::esc($val('seo_title')) ?>" maxlength="200"></div>
          <div class="field"><label>توضیح متا</label><textarea name="seo_description" rows="2" maxlength="300"><?= U::esc($val('seo_description')) ?></textarea></div>
          <div class="field"><label>کلمات کلیدی</label><input name="seo_keywords" value="<?= U::esc($val('seo_keywords')) ?>" maxlength="300"></div>
          <div class="field"><label>Canonical</label><input name="canonical" dir="ltr" value="<?= U::esc($val('canonical')) ?>"></div>
          <div class="field"><label>Robots</label>
            <select name="robots">
              <?php foreach (['index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow'] as $opt): ?>
                <option value="<?= $opt ?>" <?= ($val('robots', 'index,follow') === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><span>انتشار</span></div>
        <div style="padding:18px">
          <div class="field"><label>وضعیت</label>
            <select name="status">
              <?php foreach (['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'] as $k => $lbl): ?>
                <option value="<?= $k ?>" <?= ($val('status', 'draft') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>تاریخ انتشار</label>
            <input name="published_at" dir="ltr" placeholder="YYYY-MM-DD HH:MM:SS"
                   value="<?= U::esc(substr((string)$val('published_at'), 0, 19)) ?>">
          </div>
          <label class="check"><input type="checkbox" name="featured" value="1" <?= $val('featured') ? 'checked' : '' ?>> ویژه</label>
          <label class="check"><input type="checkbox" name="pinned" value="1" <?= $val('pinned') ? 'checked' : '' ?>> سنجاق‌شده در بالای فهرست</label>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:14px">ذخیره</button>
        </div>
      </div>

      <?php if ($type !== 'page'): ?>
      <div class="panel">
        <div class="panel-head"><span>دسته و تصویر</span></div>
        <div style="padding:18px">
          <div class="field"><label>دسته‌بندی</label>
            <select name="category_id">
              <option value="">— بدون دسته —</option>
              <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= ((int)$val('category_id') === (int)$c['id']) ? 'selected' : '' ?>><?= U::esc($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>تصویر شاخص (شناسهٔ رسانه)</label>
            <input name="cover_id" dir="ltr" value="<?= U::esc($val('cover_id')) ?>" placeholder="مثلاً 12">
            <div class="hint"><a href="/admin/media" target="_blank">کتابخانهٔ رسانه</a> — شناسهٔ فایل را اینجا وارد کنید.</div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($isCirc): ?>
      <div class="panel">
        <div class="panel-head"><span>اطلاعات بخشنامه</span></div>
        <div style="padding:18px">
          <div class="field"><label>شمارهٔ بخشنامه</label><input name="doc_number" dir="ltr" value="<?= U::esc($val('doc_number')) ?>"></div>
          <div class="field"><label>تاریخ بخشنامه</label><input name="doc_date" dir="ltr" placeholder="YYYY-MM-DD" value="<?= U::esc(substr((string)$val('doc_date'), 0, 10)) ?>"></div>
          <div class="field"><label>پیوست PDF (شناسهٔ رسانه)</label><input name="attachment_id" dir="ltr" value="<?= U::esc($val('attachment_id')) ?>"></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</form>
