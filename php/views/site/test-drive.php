<section class="req-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>تست رانندگی</span></nav>
    <div class="req-hero-grid">
      <div>
        <span class="kicker">خدمات آنلاین</span>
        <h1>درخواست تست رانندگی</h1>
        <p>مدل موردنظر و نمایندگی نزدیک خود را انتخاب کنید؛ برای هماهنگی زمان تست رانندگی با شما تماس می‌گیریم.</p>
      </div>
      <ol class="req-steps">
        <li><b>۱</b><span>انتخاب مدل</span></li>
        <li><b>۲</b><span>هماهنگی تلفنی</span></li>
        <li><b>۳</b><span>تست رانندگی</span></li>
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
          <h3>فرم درخواست تست رانندگی</h3>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <?php foreach ($errors as $e): ?><div><?= U::esc($e) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="/test-drive" class="form-grid" novalidate>
            <input type="text" name="company" value="" tabindex="-1" autocomplete="off" class="hp-field" aria-hidden="true">
            <div class="field">
              <label for="td-name">نام و نام خانوادگی <span class="req">*</span></label>
              <input id="td-name" type="text" name="name" required maxlength="120" autocomplete="name" value="<?= U::esc($values['name'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="td-phone">شماره تماس <span class="req">*</span></label>
              <input id="td-phone" type="tel" name="phone" required maxlength="20" inputmode="tel" dir="ltr" placeholder="09121234567" value="<?= U::esc($values['phone'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="td-product">مدل موردنظر <span class="req">*</span></label>
              <select id="td-product" name="product_id" required>
                <option value="">انتخاب مدل</option>
                <?php foreach ($products as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" <?= (string)($values['product_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>><?= U::esc($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="td-dealer">نمایندگی</label>
              <select id="td-dealer" name="dealer_id">
                <option value="">نزدیک‌ترین نمایندگی را انتخاب کنید</option>
                <?php foreach ($dealers as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (string)($values['dealer_id'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= U::esc($d['name']) ?> — <?= U::esc($d['city']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="td-city">شهر</label>
              <input id="td-city" type="text" name="city" maxlength="80" value="<?= U::esc($values['city'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="td-date">تاریخ پیشنهادی</label>
              <input id="td-date" type="text" name="preferred_date" maxlength="20" placeholder="مثال: ۱۴۰۵/۰۹/۱۰" value="<?= U::esc($values['preferred_date'] ?? '') ?>">
              <div class="hint">تاریخ شمسی؛ کارشناس برای هماهنگی نهایی تماس می‌گیرد.</div>
            </div>
            <div class="field">
              <label for="td-slot">بازهٔ زمانی</label>
              <select id="td-slot" name="time_slot">
                <?php foreach ($timeSlots as $t): ?>
                  <option value="<?= U::esc($t) ?>" <?= ($values['time_slot'] ?? '') === $t ? 'selected' : '' ?>><?= U::esc($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="td-notes">توضیحات</label>
              <input id="td-notes" type="text" name="notes" maxlength="1000" placeholder="مثلاً رنگ یا آپشن خاص (اختیاری)" value="<?= U::esc($values['notes'] ?? '') ?>">
            </div>
            <div class="field" style="grid-column:1/-1;margin-bottom:0">
              <button class="btn btn-primary" type="submit">ثبت درخواست تست رانندگی</button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <aside class="req-aside">
      <div class="side-card">
        <h3>قبل از تست رانندگی</h3>
        <ul class="req-list">
          <li>گواهینامهٔ معتبر همراه داشته باشید</li>
          <li>تست رانندگی در ساعات کاری نمایندگی انجام می‌شود</li>
          <li>برای مدل‌های خاص ممکن است خودروی تست موجود نباشد</li>
        </ul>
      </div>
      <div class="side-card">
        <h3>سؤالی دارید؟</h3>
        <a class="btn btn-ghost" style="width:100%" href="tel:<?= U::esc(U::faToEnDigits($s['sales_phone'] ?: ($s['phone'] ?? ''))) ?>" dir="ltr">☎ <?= U::toFa($s['sales_phone'] ?: ($s['phone'] ?? '')) ?></a>
        <p class="small muted" style="margin:12px 0 0">یا در صفحهٔ <a href="/contact">تماس با ما</a> پیام بگذارید.</p>
      </div>
    </aside>
  </div>
</div>
