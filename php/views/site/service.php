<section class="req-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>نوبت سرویس دوره‌ای</span></nav>
    <div class="req-hero-grid">
      <div>
        <span class="kicker">خدمات آنلاین</span>
        <h1>نوبت سرویس دوره‌ای</h1>
        <p>فرم زیر را تکمیل کنید؛ کارشناس خدمات پس از فروش کوشا خودرو برای تأیید زمان و هماهنگی با نمایندگی منتخب با شما تماس می‌گیرد.</p>
      </div>
      <ol class="req-steps">
        <li><b>۱</b><span>فرم را تکمیل کنید</span></li>
        <li><b>۲</b><span>تماس کارشناس</span></li>
        <li><b>۳</b><span>تأیید زمان مراجعه</span></li>
      </ol>
    </div>
  </div>
</section>

<div class="container req-wrap">
  <div class="req-layout">
    <div class="req-main">
      <?php if ($sentCode): ?>
        <?= partial('site/partials/request-success', ['sentCode' => $sentCode, 'path' => $kind['path']]) ?>
      <?php else: ?>
        <div class="side-card req-card">
          <h3>فرم درخواست نوبت سرویس</h3>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <?php foreach ($errors as $e): ?><div><?= U::esc($e) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="/service" class="form-grid" novalidate>
            <input type="text" name="company" value="" tabindex="-1" autocomplete="off" class="hp-field" aria-hidden="true">
            <div class="field">
              <label for="sv-name">نام و نام خانوادگی <span class="req">*</span></label>
              <input id="sv-name" type="text" name="name" required maxlength="120" autocomplete="name" value="<?= U::esc($values['name'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="sv-phone">شماره تماس <span class="req">*</span></label>
              <input id="sv-phone" type="tel" name="phone" required maxlength="20" inputmode="tel" dir="ltr" placeholder="09121234567" value="<?= U::esc($values['phone'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="sv-city">شهر</label>
              <input id="sv-city" type="text" name="city" maxlength="80" value="<?= U::esc($values['city'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="sv-dealer">نمایندگی مورد نظر</label>
              <select id="sv-dealer" name="dealer_id">
                <option value="">نزدیک‌ترین نمایندگی را خودتان انتخاب کنید</option>
                <?php foreach ($dealers as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (string)($values['dealer_id'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= U::esc($d['name']) ?> — <?= U::esc($d['city']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="sv-product">خودرو</label>
              <select id="sv-product" name="product_id">
                <option value="">انتخاب کنید</option>
                <?php foreach ($products as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" <?= (string)($values['product_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>><?= U::esc($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="sv-type">نوع خدمت</label>
              <select id="sv-type" name="service_type">
                <?php foreach ($serviceTypes as $t): ?>
                  <option value="<?= U::esc($t) ?>" <?= ($values['service_type'] ?? '') === $t ? 'selected' : '' ?>><?= U::esc($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="sv-vin">شماره شاسی (VIN)</label>
              <input id="sv-vin" type="text" name="vin" maxlength="40" dir="ltr" placeholder="اختیاری" value="<?= U::esc($values['vin'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="sv-mileage">کارکرد (کیلومتر)</label>
              <input id="sv-mileage" type="text" name="mileage" maxlength="12" dir="ltr" inputmode="numeric" value="<?= U::esc($values['mileage'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="sv-date">تاریخ پیشنهادی مراجعه</label>
              <input id="sv-date" type="text" name="preferred_date" maxlength="20" placeholder="مثال: ۱۴۰۵/۰۹/۱۰" value="<?= U::esc($values['preferred_date'] ?? '') ?>">
              <div class="hint">تاریخ شمسی؛ اگر خالی بگذارید، کارشناس هماهنگ می‌کند.</div>
            </div>
            <div class="field">
              <label for="sv-slot">بازهٔ زمانی</label>
              <select id="sv-slot" name="time_slot">
                <?php foreach ($timeSlots as $t): ?>
                  <option value="<?= U::esc($t) ?>" <?= ($values['time_slot'] ?? '') === $t ? 'selected' : '' ?>><?= U::esc($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field" style="grid-column:1/-1">
              <label for="sv-notes">توضیحات</label>
              <textarea id="sv-notes" name="notes" maxlength="1000" placeholder="شرح مشکل یا درخواست خاص (اختیاری)"><?= U::esc($values['notes'] ?? '') ?></textarea>
            </div>
            <div class="field" style="grid-column:1/-1;margin-bottom:0">
              <button class="btn btn-primary" type="submit">ثبت درخواست</button>
              <span class="small muted" style="margin-inline-start:12px">اطلاعات شما فقط برای پیگیری همین درخواست استفاده می‌شود.</span>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <aside class="req-aside">
      <div class="side-card">
        <h3>تماس مستقیم</h3>
        <p class="small muted">اگر درخواست فوری دارید، در ساعات کاری تماس بگیرید:</p>
        <a class="btn btn-ghost" style="width:100%" href="tel:<?= U::esc(U::faToEnDigits($s['support_phone'] ?: ($s['phone'] ?? ''))) ?>" dir="ltr">☎ <?= U::toFa($s['support_phone'] ?: ($s['phone'] ?? '')) ?></a>
      </div>
      <div class="side-card">
        <h3>چه چیزی آماده کنید؟</h3>
        <ul class="req-list">
          <li>کارت خودرو یا شمارهٔ شاسی (VIN)</li>
          <li>کارکرد فعلی خودرو</li>
          <li>شرح کوتاه مشکل یا صدای غیرعادی</li>
        </ul>
      </div>
      <div class="side-card req-note">
        <h3>پیگیری بعدی</h3>
        <p class="small">پس از ثبت، یک <b>کد پیگیری</b> دریافت می‌کنید. وضعیت درخواست را هر زمان از صفحهٔ <a href="/track">پیگیری درخواست</a> ببینید.</p>
      </div>
    </aside>
  </div>
</div>
