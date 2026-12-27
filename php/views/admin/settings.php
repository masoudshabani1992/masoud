<?php
$groups = [
    'اطلاعات سایت' => [
        'site_name' => 'نام سایت', 'site_tagline' => 'شعار', 'site_description' => 'توضیح کوتاه سایت',
        'site_url' => 'آدرس کامل سایت', 'logo_url' => 'آدرس لوگو',
    ],
    'تماس' => [
        'phone' => 'تلفن فروش', 'phone_service' => 'تلفن خدمات پس از فروش', 'mobile' => 'موبایل',
        'email' => 'ایمیل', 'address' => 'آدرس دفتر مرکزی', 'hours' => 'ساعات کاری',
    ],
    'سئو' => [
        'seo_title_template' => 'قالب عنوان سئو ({title})', 'seo_description_max' => 'حداکثر طول توضیح متا',
        'robots_global' => 'robots پیش‌فرض', 'default_og_image' => 'تصویر پیش‌فرض اشتراک‌گذاری',
        'google_analytics' => 'شناسهٔ Google Analytics', 'google_site_verification' => 'کد تأیید گوگل',
    ],
    'سامانه‌ها' => [
        'sale_url' => 'آدرس سامانه فروش', 'parts_url' => 'آدرس سامانه قطعات',
        'telegram_token' => 'توکن تلگرام', 'telegram_chat_id' => 'چت‌آیدی تلگرام',
        'notify_email' => 'ایمیل دریافت اعلان‌ها',
    ],
];
$known = [];
foreach ($groups as $items) foreach ($items as $k => $l) $known[] = $k;
$others = array_diff(array_keys($all), $known);
?>
<div class="page-head">
  <div>
    <h1>تنظیمات</h1>
    <div class="sub">اطلاعات پایه، تماس، سئو و اعلان‌ها — تغییرات بلافاصله روی سایت اعمال می‌شود</div>
  </div>
</div>

<form method="post" action="/admin/settings" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
  <div class="split" style="grid-template-columns:minmax(0,1fr) 380px">
    <div>
      <?php foreach ($groups as $gTitle => $fields): ?>
        <div class="panel">
          <div class="panel-head"><span><?= U::esc($gTitle) ?></span></div>
          <div style="padding:18px">
            <div class="form-grid">
              <?php foreach ($fields as $k => $label): ?>
                <div class="field">
                  <label for="s-<?= $k ?>"><?= U::esc($label) ?></label>
                  <input id="s-<?= $k ?>" name="<?= $k ?>" dir="<?= preg_match('/url|token|analytics|verification|email/i', $k) ? 'ltr' : 'auto' ?>"
                         value="<?= U::esc($all[$k] ?? '') ?>">
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($others): ?>
        <div class="panel">
          <div class="panel-head"><span>سایر کلیدها</span></div>
          <div style="padding:18px">
            <div class="form-grid">
              <?php foreach ($others as $k): ?>
                <div class="field"><label><?= U::esc($k) ?></label><input name="<?= U::esc($k) ?>" dir="auto" value="<?= U::esc($all[$k]) ?>"></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><span>فایل‌ها</span></div>
        <div style="padding:18px">
          <div class="field"><label>لوگوی جدید</label><input type="file" name="logo" accept="image/*">
            <?php if (!empty($all['logo_url'])): ?><img src="<?= U::esc($all['logo_url']) ?>" alt="لوگو" style="max-height:56px;margin-top:8px"><?php endif; ?>
          </div>
          <div class="field"><label>تصویر پیش‌فرض اشتراک‌گذاری</label><input type="file" name="og_image" accept="image/*">
            <?php if (!empty($all['default_og_image'])): ?><img src="<?= U::esc($all['default_og_image']) ?>" alt="" style="max-height:80px;margin-top:8px"><?php endif; ?>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:12px">ذخیرهٔ تنظیمات</button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><span>راهنما</span></div>
        <div style="padding:16px 18px;font-size:12.5px;line-height:2;color:var(--muted)">
          <p>پوشهٔ <code>data/</code> باید قابل نوشتن باشد (chmod 755).</p>
          <p>پس از هر تغییر در پیوندهای یکتا، آدرس‌های قدیمی را در بخش «ریدایرکت‌ها» ثبت کنید.</p>
          <p>برای پشتیبان‌گیری، فایل <code>data/cms.db</code> و پوشهٔ <code>uploads/</code> را دانلود کنید.</p>
        </div>
      </div>
    </div>
  </div>
</form>
