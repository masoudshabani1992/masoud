<?php
$src = is_array($row) ? $row : [];
$v = fn($k, $d = '') => $src[$k] ?? $d;
$specText = '';
foreach (json_decode((string)$v('specs_json', '[]'), true) ?: [] as $sp) {
    $specText .= ($sp['label'] ?? '') . ' | ' . ($sp['value'] ?? '') . "\n";
}
$gallery = json_decode((string)$v('gallery_json', '[]'), true) ?: [];
?>
<div class="page-head">
  <div>
    <h1><?= $row ? 'ویرایش محصول' : 'محصول جدید' ?></h1>
    <div class="sub"><?= $row ? 'آدرس عمومی: /products/' . U::esc($row['slug']) : 'مشخصات فنی و امکانات را کامل وارد کنید' ?></div>
  </div>
  <div class="actions">
    <?php if ($row): ?><a class="btn btn-ghost" href="/products/<?= U::esc($row['slug']) ?>" target="_blank">مشاهده ↗</a><?php endif; ?>
    <a href="/admin/products" class="btn btn-ghost">بازگشت</a>
  </div>
</div>

<?php if (!empty($errMsg)): ?><div class="alert alert-error"><span>!</span><span><?= U::esc($errMsg) ?></span></div><?php endif; ?>

<form method="post" action="/admin/products/save">
  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
  <div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
    <div>
      <div class="panel">
        <div class="panel-head"><span>مشخصات اصلی</span></div>
        <div style="padding:18px">
          <div class="field"><label for="name">نام محصول *</label><input id="name" name="name" required value="<?= U::esc($v('name')) ?>" maxlength="200"></div>
          <div class="field"><label>اسلاگ</label><input name="slug" dir="ltr" value="<?= U::esc($v('slug')) ?>"></div>
          <div class="field"><label>مدل / نسل</label><input name="model" value="<?= U::esc($v('model')) ?>"></div>
          <div class="field"><label>توضیح کوتاه (کارت محصول)</label><textarea name="short_desc" rows="3" maxlength="400"><?= U::esc($v('short_desc')) ?></textarea></div>
          <div class="field"><label>متن کامل</label><textarea name="body" rows="12" dir="auto"><?= U::esc($v('body')) ?></textarea></div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>مشخصات فنی</span></div>
        <div style="padding:18px">
          <div class="form-grid">
            <div class="field"><label>موتور</label><input name="engine" value="<?= U::esc($v('engine')) ?>"></div>
            <div class="field"><label>گیربکس</label><input name="transmission" value="<?= U::esc($v('transmission')) ?>"></div>
            <div class="field"><label>سوخت</label><input name="fuel" value="<?= U::esc($v('fuel')) ?>"></div>
            <div class="field"><label>قیمت (تومان)</label><input name="price" dir="ltr" value="<?= U::esc($v('price')) ?>" placeholder="خالی = استعلام قیمت"></div>
          </div>
          <div class="field">
            <label>جدول مشخصات</label>
            <textarea name="specs" rows="8" dir="auto" placeholder="حجم موتور | ۱۵۹۸ سی‌سی"><?= U::esc(trim($specText)) ?></textarea>
            <div class="hint">هر خط یک ردیف: <code>برچسب | مقدار</code></div>
          </div>
          <div class="field"><label>یادداشت قیمت</label><input name="price_note" value="<?= U::esc($v('price_note')) ?>" placeholder="مثلاً: قیمت با احتساب عوارض"></div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>سئو</span></div>
        <div style="padding:18px">
          <div class="field"><label>عنوان سئو</label><input name="seo_title" value="<?= U::esc($v('seo_title')) ?>"></div>
          <div class="field"><label>توضیح متا</label><textarea name="seo_description" rows="2"><?= U::esc($v('seo_description')) ?></textarea></div>
          <div class="field"><label>کلمات کلیدی</label><input name="seo_keywords" value="<?= U::esc($v('seo_keywords')) ?>"></div>
        </div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><span>انتشار</span></div>
        <div style="padding:18px">
          <div class="field"><label>وضعیت</label>
            <select name="status">
              <?php foreach (['available' => 'موجود', 'soon' => 'به‌زودی', 'out' => 'ناموجود'] as $k => $lbl): ?>
                <option value="<?= $k ?>" <?= ($v('status', 'available') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>دسته‌بندی</label>
            <select name="category_id">
              <option value="">— بدون دسته —</option>
              <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= ((int)$v('category_id') === (int)$c['id']) ? 'selected' : '' ?>><?= U::esc($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>ترتیب</label><input name="sort" dir="ltr" value="<?= U::esc($v('sort', '0')) ?>"></div>
          <label class="check"><input type="checkbox" name="featured" value="1" <?= $v('featured') ? 'checked' : '' ?>> نمایش در صفحهٔ اصلی</label>
          <div class="field" style="margin-top:12px"><label>تصویر شاخص (شناسهٔ رسانه)</label>
            <input name="cover_id" dir="ltr" value="<?= U::esc($v('cover_id')) ?>">
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:10px">ذخیره</button>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>گالری</span></div>
        <div style="padding:14px 18px">
          <div class="field"><label>شناسه‌های رسانه (هر خط یا با کاما)</label>
            <textarea name="gallery" dir="ltr" rows="4"><?= U::esc(implode(', ', $gallery)) ?></textarea>
          </div>
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px">
            <?php foreach (array_slice($mediaList, 0, 9) as $m): ?>
              <img src="<?= U::esc($m['url']) ?>" alt="" title="#<?= (int)$m['id'] ?>" style="width:100%;height:56px;object-fit:cover;border-radius:6px">
            <?php endforeach; ?>
          </div>
          <div class="hint" style="margin-top:8px"><a href="/admin/media" target="_blank">کتابخانهٔ رسانه ↗</a></div>
        </div>
      </div>
    </div>
  </div>
</form>
