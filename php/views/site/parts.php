<section class="req-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>قطعات یدکی</span></nav>
    <div class="req-hero-grid">
      <div>
        <span class="kicker">خدمات آنلاین</span>
        <h1>درخواست قطعهٔ یدکی</h1>
        <p>قطعهٔ موردنیاز خود را با شمارهٔ شاسی (VIN) ثبت کنید؛ کارشناس قطعات موجودی، قیمت و زمان ارسال را اعلام می‌کند.</p>
      </div>
      <ol class="req-steps">
        <li><b>۱</b><span>ثبت قطعه و VIN</span></li>
        <li><b>۲</b><span>استعلام موجودی و قیمت</span></li>
        <li><b>۳</b><span>ارسال به سراسر کشور</span></li>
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
          <h3>فرم درخواست قطعه</h3>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
              <?php foreach ($errors as $e): ?><div><?= U::esc($e) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="/parts" class="form-grid" novalidate>
            <input type="text" name="company" value="" tabindex="-1" autocomplete="off" class="hp-field" aria-hidden="true">
            <div class="field">
              <label for="pt-name">نام و نام خانوادگی <span class="req">*</span></label>
              <input id="pt-name" type="text" name="name" required maxlength="120" autocomplete="name" value="<?= U::esc($values['name'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="pt-phone">شماره تماس <span class="req">*</span></label>
              <input id="pt-phone" type="tel" name="phone" required maxlength="20" inputmode="tel" dir="ltr" placeholder="09121234567" value="<?= U::esc($values['phone'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="pt-product">خودرو</label>
              <select id="pt-product" name="product_id">
                <option value="">انتخاب کنید</option>
                <?php foreach ($products as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" <?= (string)($values['product_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>><?= U::esc($p['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="pt-vin">شماره شاسی (VIN)</label>
              <input id="pt-vin" type="text" name="vin" maxlength="40" dir="ltr" placeholder="مثال: KNAGN418..." value="<?= U::esc($values['vin'] ?? '') ?>">
              <div class="hint">برای اطمینان از تطابق قطعه، VIN دقیق خودرو لازم است.</div>
            </div>
            <div class="field">
              <label for="pt-part">نام قطعه <span class="req">*</span></label>
              <input id="pt-part" type="text" name="part_name" required maxlength="160" placeholder="مثال: لنت ترمز جلو" value="<?= U::esc($values['part_name'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="pt-code">کد قطعه (در صورت داشتن)</label>
              <input id="pt-code" type="text" name="part_number" maxlength="60" dir="ltr" value="<?= U::esc($values['part_number'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="pt-qty">تعداد</label>
              <input id="pt-qty" type="number" name="quantity" min="1" max="99" value="<?= U::esc($values['quantity'] ?? 1) ?>">
            </div>
            <div class="field">
              <label for="pt-city">شهر</label>
              <input id="pt-city" type="text" name="city" maxlength="80" value="<?= U::esc($values['city'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="pt-dealer">تحویل از نمایندگی</label>
              <select id="pt-dealer" name="dealer_id">
                <option value="">ارسال با پست/باربری به آدرس من</option>
                <?php foreach ($dealers as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (string)($values['dealer_id'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= U::esc($d['name']) ?> — <?= U::esc($d['city']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field" style="grid-column:1/-1">
              <label for="pt-notes">توضیحات</label>
              <textarea id="pt-notes" name="notes" maxlength="1000" placeholder="توضیح تکمیلی (اختیاری)"><?= U::esc($values['notes'] ?? '') ?></textarea>
            </div>
            <div class="field" style="grid-column:1/-1;margin-bottom:0">
              <button class="btn btn-primary" type="submit">ثبت درخواست قطعه</button>
            </div>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <aside class="req-aside">
      <div class="side-card">
        <h3>قطعات اصلی کیا</h3>
        <p class="small muted">تمام قطعات از شبکهٔ رسمی تأمین می‌شوند و دارای گارانتی اصالت هستند.</p>
        <ul class="req-list">
          <li>استعلام موجودی در همان روز کاری</li>
          <li>ارسال به سراسر کشور</li>
          <li>امکان تحویل حضوری در نمایندگی</li>
        </ul>
      </div>
      <div class="side-card">
        <h3>تماس با واحد قطعات</h3>
        <a class="btn btn-ghost" style="width:100%" href="tel:<?= U::esc(U::faToEnDigits($s['support_phone'] ?: ($s['phone'] ?? ''))) ?>" dir="ltr">☎ <?= U::toFa($s['support_phone'] ?: ($s['phone'] ?? '')) ?></a>
      </div>
    </aside>
  </div>
</div>
