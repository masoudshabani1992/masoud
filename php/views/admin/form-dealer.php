<?php
$src = is_array($row) ? $row : [];
$v = fn($k, $d = '') => $src[$k] ?? $d;
$chosen = $dealerServices ?? [];
?>
<div class="page-head">
  <div>
    <h1><?= $row ? 'ویرایش نمایندگی' : 'نمایندگی جدید' ?></h1>
    <div class="sub"><?= $row ? 'آدرس عمومی: /dealers/' . U::esc($row['slug']) : 'اطلاعات تماس و موقعیت مکانی را کامل کنید' ?></div>
  </div>
  <div class="actions">
    <?php if ($row): ?><a class="btn btn-ghost" href="/dealers/<?= U::esc(rawurlencode($row['slug'])) ?>" target="_blank">مشاهده ↗</a><?php endif; ?>
    <a href="/admin/dealers" class="btn btn-ghost">بازگشت</a>
  </div>
</div>

<?php if (!empty($errMsg)): ?><div class="alert alert-error"><span>!</span><span><?= U::esc($errMsg) ?></span></div><?php endif; ?>

<form method="post" action="/admin/dealers/save">
  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
  <div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
    <div>
      <div class="panel">
        <div class="panel-head"><span>مشخصات</span></div>
        <div style="padding:18px">
          <div class="form-grid">
            <div class="field"><label>نام *</label><input name="name" required value="<?= U::esc($v('name')) ?>"></div>
            <div class="field"><label>کد عاملیت</label><input name="code" dir="ltr" value="<?= U::esc($v('code')) ?>"></div>
            <div class="field"><label>شهر *</label><input name="city" required value="<?= U::esc($v('city')) ?>"></div>
            <div class="field"><label>استان</label><input name="province" value="<?= U::esc($v('province')) ?>"></div>
            <div class="field"><label>نوع</label>
              <select name="type">
                <?php foreach (['dealer' => 'نمایندگی فروش', 'agency' => 'عاملیت خدمات', 'both' => 'نمایندگی و عاملیت'] as $k => $lbl): ?>
                  <option value="<?= $k ?>" <?= ($v('type', 'dealer') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>مدیر</label><input name="manager" value="<?= U::esc($v('manager')) ?>"></div>
          </div>
          <div class="field"><label>آدرس</label><textarea name="address" rows="2"><?= U::esc($v('address')) ?></textarea></div>
          <div class="form-grid">
            <div class="field"><label>تلفن</label><input name="phone" dir="ltr" value="<?= U::esc($v('phone')) ?>"></div>
            <div class="field"><label>موبایل</label><input name="mobile" dir="ltr" value="<?= U::esc($v('mobile')) ?>"></div>
            <div class="field"><label>ایمیل</label><input name="email" dir="ltr" type="email" value="<?= U::esc($v('email')) ?>"></div>
            <div class="field"><label>ساعات کاری</label><input name="hours" value="<?= U::esc($v('hours')) ?>"></div>
          </div>
          <div class="field"><label>اسلاگ</label><input name="slug" dir="ltr" value="<?= U::esc($v('slug')) ?>" placeholder="خالی = ساختهٔ خودکار از نام و شهر"></div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>موقعیت مکانی</span></div>
        <div style="padding:18px">
          <div class="form-grid">
            <div class="field"><label>عرض جغرافیایی (lat)</label><input name="lat" dir="ltr" value="<?= U::esc($v('lat')) ?>"></div>
            <div class="field"><label>طول جغرافیایی (lng)</label><input name="lng" dir="ltr" value="<?= U::esc($v('lng')) ?>"></div>
          </div>
          <div class="field"><label>لینک نقشه (اختیاری)</label><input name="map_url" dir="ltr" value="<?= U::esc($v('map_url')) ?>" placeholder="https://neshan.org/maps/..."></div>
        </div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><span>انتشار</span></div>
        <div style="padding:18px">
          <label class="check"><input type="checkbox" name="active" value="1" <?= ($row ? $v('active') : 1) ? 'checked' : '' ?>> فعال در سایت</label>
          <div class="field" style="margin-top:12px"><label>ترتیب</label><input name="sort" dir="ltr" value="<?= U::esc($v('sort', '0')) ?>"></div>
          <div class="field"><label>لیست قیمت مرتبط</label>
            <select name="price_list_id">
              <option value="">— ندارد —</option>
              <?php foreach ($priceLists as $pl): ?>
                <option value="<?= (int)$pl['id'] ?>" <?= ((int)$v('price_list_id') === (int)$pl['id']) ? 'selected' : '' ?>><?= U::esc($pl['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:12px">ذخیره</button>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>خدمات</span></div>
        <div style="padding:18px">
          <?php foreach ($servicesList as $srvName): ?>
            <label class="check"><input type="checkbox" name="services[]" value="<?= U::esc($srvName) ?>" <?= in_array($srvName, $chosen, true) ? 'checked' : '' ?>> <?= U::esc($srvName) ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head"><span>تصویر و سئو</span></div>
        <div style="padding:18px">
          <div class="field"><label>تصویر (شناسهٔ رسانه)</label><input name="cover_id" dir="ltr" value="<?= U::esc($v('cover_id')) ?>"></div>
          <div class="field"><label>عنوان سئو</label><input name="seo_title" value="<?= U::esc($v('seo_title')) ?>"></div>
          <div class="field"><label>توضیح متا</label><textarea name="seo_description" rows="2"><?= U::esc($v('seo_description')) ?></textarea></div>
        </div>
      </div>
    </div>
  </div>
</form>
