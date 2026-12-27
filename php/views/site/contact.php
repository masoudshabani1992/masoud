<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>تماس با ما</span></nav>
    <h1 style="font-size:32px;margin:0 0 8px">تماس با ما</h1>
    <p class="muted" style="margin:0">کارشناسان کوشا خودرو در روزهای کاری آماده پاسخگویی هستند</p>
  </div>
</section>

<div class="container">
  <div class="article-layout">
    <article>
      <div class="grid grid-3" style="margin-bottom:30px">
        <div class="side-card" style="margin:0;text-align:center">
          <div style="font-size:26px">☎</div>
          <h3 style="font-size:14px">تلفن مرکزی</h3>
          <a href="tel:<?= U::esc(U::faToEnDigits($s['phone'] ?? '')) ?>" style="font-weight:800;font-size:16px"><?= U::toFa($s['phone'] ?? '') ?></a>
        </div>
        <div class="side-card" style="margin:0;text-align:center">
          <div style="font-size:26px">🛠</div>
          <h3 style="font-size:14px">خدمات پس از فروش</h3>
          <a href="tel:<?= U::esc(U::faToEnDigits($s['support_phone'] ?? '')) ?>" style="font-weight:800;font-size:16px"><?= U::toFa($s['support_phone'] ?? '') ?></a>
        </div>
        <div class="side-card" style="margin:0;text-align:center">
          <div style="font-size:26px">✉</div>
          <h3 style="font-size:14px">ایمیل</h3>
          <a href="mailto:<?= U::esc($s['email'] ?? '') ?>" style="font-weight:700;font-size:13.5px"><?= U::esc($s['email'] ?? '') ?></a>
        </div>
      </div>

      <?php if (!empty($map['has'])): ?>
        <div class="map-card">
          <div class="map-card-head">
            <h3>موقعیت دفتر مرکزی روی نقشه</h3>
            <div class="map-actions">
              <a class="btn btn-ghost btn-sm" href="<?= U::esc($map['directions']) ?>" target="_blank" rel="noopener">مسیریابی</a>
              <a class="btn btn-ghost btn-sm" href="<?= U::esc($map['link']) ?>" target="_blank" rel="noopener">نقشهٔ بزرگ</a>
            </div>
          </div>
          <iframe class="map-embed" src="<?= U::esc($map['embed']) ?>" title="نقشهٔ دفتر مرکزی کوشا خودرو"
                  loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      <?php elseif (!empty($map['link'])): ?>
        <div class="map-card">
          <div class="map-card-head"><h3>موقعیت دفتر مرکزی</h3>
            <a class="btn btn-ghost btn-sm" href="<?= U::esc($map['link']) ?>" target="_blank" rel="noopener">مشاهده روی نقشه</a></div>
        </div>
      <?php endif; ?>

      <div id="form" class="side-card">
        <h3 style="font-size:18px">ارسال پیام</h3>
        <?php if (!empty($sent)): ?>
          <div class="alert alert-success">
            پیام شما با موفقیت ثبت شد. به‌زودی با شما تماس می‌گیریم.
            <?php if (!empty($sentCode)): ?><br><span class="small">کد پیگیری شما: <b class="mono"><?= U::esc($sentCode) ?></b> — <a href="/track?code=<?= urlencode($sentCode) ?>">مشاهده وضعیت</a></span><?php endif; ?>
          </div>
        <?php elseif (($_GET['sent'] ?? '') === '0'): ?>
          <div class="alert alert-error">نام و شماره تماس الزامی است.</div>
        <?php endif; ?>
        <form id="contact-form" method="post" action="/contact" class="form-grid">
          <div class="field"><label>نام و نام خانوادگی *</label><input type="text" name="name" required maxlength="120"></div>
          <div class="field"><label>شماره تماس *</label><input type="tel" name="phone" required maxlength="30"></div>
          <div class="field"><label>ایمیل</label><input type="email" name="email" maxlength="120"></div>
          <div class="field"><label>شهر</label><input type="text" name="city" maxlength="80"></div>
          <div class="field" style="grid-column:1/-1"><label>متن پیام</label><textarea name="message" maxlength="1000"></textarea></div>
          <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit">ارسال پیام</button></div>
        </form>
      </div>
    </article>

    <aside>
      <div class="side-card">
        <h3>دفتر مرکزی</h3>
        <p style="font-size:14px;color:var(--muted);line-height:2"><?= U::esc($s['address'] ?? '') ?></p>
        <ul class="side-list">
          <li><b>ساعت کاری:</b> شنبه تا چهارشنبه ۸:۰۰ تا ۱۷:۰۰</li>
          <li><b>پنجشنبه:</b> ۸:۰۰ تا ۱۳:۰۰</li>
        </ul>
      </div>
      <div class="side-card" style="background:linear-gradient(150deg,var(--brand-dark),var(--brand));color:#fff;border:0">
        <h3 style="color:#fff;border-bottom-color:rgba(255,255,255,.2)">سامانه فروش</h3>
        <p style="color:#d6e6f7;font-size:13.5px">ثبت‌نام و مشاهده شرایط فروش محصولات کیا</p>
        <a href="<?= U::esc($s['sale_url'] ?? '#') ?>" target="_blank" rel="noopener" class="btn btn-light btn-sm" style="width:100%">ورود به سامانه</a>
      </div>
    </aside>
  </div>
</div>
