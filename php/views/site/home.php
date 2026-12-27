<?php if (!empty($slides)): ?>
<section class="slider" id="heroSlider"
         data-autoplay="<?= (($s['slider_autoplay'] ?? '1') === '1') ? '1' : '0' ?>"
         data-interval="<?= (int)($s['slider_interval'] ?? 6) ?: 6 ?>"
         style="--dot-duration: <?= (int)($s['slider_interval'] ?? 6) ?: 6 ?>s"
         tabindex="0"
         aria-roledescription="carousel" aria-label="اسلایدهای معرفی کوشا خودرو">
  <div class="slider-track">
    <?php foreach ($slides as $i => $sl): ?>
      <div class="slide<?= $i === 0 ? ' is-active' : '' ?><?= ($sl['align'] ?? '') === 'center' ? ' slide-center' : '' ?>"
           role="group" aria-roledescription="slide"
           aria-label="<?= U::toFa($i + 1) ?> از <?= U::toFa(count($slides)) ?>"
           <?= $i === 0 ? '' : 'aria-hidden="true"' ?>>
        <?php if (!empty($sl['image_url'])): ?>
          <img class="slide-bg" src="<?= U::esc($sl['image_url']) ?>" alt="<?= U::esc($sl['image_alt'] ?? '') ?>"
               <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
        <?php else: ?>
          <span class="slide-bg slide-bg-plain"></span>
        <?php endif; ?>
        <span class="slide-scrim"></span>
        <div class="container">
          <div class="slide-content">
            <?php if (!empty($sl['kicker'])): ?><span class="slide-kicker"><?= U::esc($sl['kicker']) ?></span><?php endif; ?>
            <?= $i === 0 ? '<h1 class="slide-title">' : '<h2 class="slide-title">' ?><?= U::esc($sl['title'] ?? '') ?><?= $i === 0 ? '</h1>' : '</h2>' ?>
            <?php if (!empty($sl['subtitle'])): ?><p class="slide-sub"><?= U::esc($sl['subtitle']) ?></p><?php endif; ?>
            <?php if (!empty($sl['btn1_label']) || !empty($sl['btn2_label'])): ?>
              <div class="slide-actions">
                <?php if (!empty($sl['btn1_label'])): ?>
                  <a class="btn btn-primary" href="<?= U::esc($sl['btn1_url'] ?: '#') ?>"><?= U::esc($sl['btn1_label']) ?></a>
                <?php endif; ?>
                <?php if (!empty($sl['btn2_label'])): ?>
                  <a class="btn btn-light" href="<?= U::esc($sl['btn2_url'] ?: '#') ?>"><?= U::esc($sl['btn2_label']) ?></a>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="slider-ui">
    <div class="container slider-ui-inner">
      <div class="slider-dots" role="tablist" aria-label="انتخاب اسلاید">
        <?php foreach ($slides as $i => $sl): ?>
          <button type="button" class="slider-dot<?= $i === 0 ? ' is-active' : '' ?>" role="tab"
                  aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                  aria-label="اسلاید <?= U::toFa($i + 1) ?>" data-goto="<?= $i ?>"><span></span></button>
        <?php endforeach; ?>
      </div>
      <div class="slider-controls">
        <button type="button" class="slider-arrow" data-prev aria-label="اسلاید قبلی">‹</button>
        <span class="slider-count"><b>۱</b> / <?= U::toFa(count($slides)) ?></span>
        <button type="button" class="slider-arrow" data-next aria-label="اسلاید بعدی">›</button>
      </div>
    </div>
  </div>

  <div class="slider-hero-badges container">
    <div><b><?= U::toFa('25,000') ?>+</b> خودروی واردشده</div>
    <div><b><?= U::toFa('30') ?>+</b> نمایندگی فعال</div>
    <div><b><?= U::toFa('18') ?></b> سال تجربه</div>
    <div><b>ISQI</b> رتبه نخست فروش ۱۴۰۳</div>
  </div>
</section>
<?php else: ?>
<section class="hero">
  <div class="container">
    <div class="hero-grid">
      <div>
        <span class="kicker" style="color:#ffd1d9">نماینده رسمی کیا در ایران</span>
        <h1>کیا را با خیال راحت از کوشا خودرو بخرید</h1>
        <p>
          از سال ۱۳۸۷ در کنار شما هستیم؛ واردات رسمی محصولات کیا، تأمین قطعات اصلی و شبکه گسترده
          خدمات پس از فروش در سراسر کشور.
        </p>
        <div class="hero-actions">
          <a href="/products" class="btn btn-primary">مشاهده محصولات</a>
          <a href="/circulars" class="btn btn-light">بخشنامه‌ها و اطلاعیه‌ها</a>
        </div>
        <div class="hero-badges">
          <div><b><?= U::toFa('25,000') ?>+</b> خودروی واردشده</div>
          <div><b><?= U::toFa('30') ?>+</b> نمایندگی فعال</div>
          <div><b><?= U::toFa('18') ?></b> سال تجربه</div>
        </div>
      </div>
      <aside class="hero-card">
        <h3>دسترسی سریع</h3>
        <div class="quick-links">
          <a href="<?= U::esc($s['sale_url'] ?? '#') ?>" target="_blank" rel="noopener">ثبت‌نام سامانه فروش <span>←</span></a>
          <a href="/circulars">آخرین بخشنامه‌های فروش <span>←</span></a>
          <a href="/news">اخبار کوشا خودرو <span>←</span></a>
          <a href="/contact">شبکه نمایندگی‌ها و پشتیبانی <span>←</span></a>
        </div>
      </aside>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="stats">
  <div class="container" style="padding:0">
    <div class="stats-grid">
      <div><b><?= U::toFa('18') ?></b><span>سال حضور در بازار خودرو</span></div>
      <div><b><?= U::toFa($productsCount) ?></b><span>مدل خودروی کیا</span></div>
      <div><b><?= U::toFa('30') ?>+</b><span>نمایندگی فروش و خدمات</span></div>
      <div><b>ISQI</b><span>رتبه نخست ارزیابی فروش ۱۴۰۳</span></div>
    </div>
  </div>
</section>

<section class="services-band">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="kicker">خدمات آنلاین</span>
        <h2>بدون تماس، درخواستت را ثبت کن</h2>
        <p>نوبت سرویس، تست رانندگی و قطعهٔ یدکی — همه از همین‌جا</p>
      </div>
      <a class="more" href="/track">پیگیری درخواست ←</a>
    </div>
    <div class="services-grid">
      <a class="service-card" href="/service">
        <span class="service-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M21.7 6.3a5 5 0 0 1-6.6 6.6l-6.9 6.9a2.5 2.5 0 0 1-3.5-3.5l6.9-6.9a5 5 0 0 1 6.6-6.6l-3 3 .4 2.7 2.7.4 3-3z"/></svg>
        </span>
        <b>نوبت سرویس دوره‌ای</b>
        <span>زمان مراجعه را آنلاین رزرو کنید</span>
      </a>
      <a class="service-card" href="/test-drive">
        <span class="service-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 0 1 8 8h-8V4zm-2 1.3A8 8 0 0 0 4 12h6V5.3zM4 14a8 8 0 0 0 6 7.7V14H4zm8 7.7A8 8 0 0 0 20 14h-8v7.7z"/></svg>
        </span>
        <b>تست رانندگی</b>
        <span>پشت فرمان کیا را امتحان کنید</span>
      </a>
      <a class="service-card" href="/parts">
        <span class="service-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm9 4a9 9 0 0 1-.1 1.3l2 1.6-2 3.4-2.4-1a9 9 0 0 1-2.2 1.3L16 21h-4l-.3-2.4a9 9 0 0 1-2.2-1.3l-2.4 1-2-3.4 2-1.6A9 9 0 0 1 7 12a9 9 0 0 1 .1-1.3l-2-1.6 2-3.4 2.4 1a9 9 0 0 1 2.2-1.3L12 3h4l.3 2.4a9 9 0 0 1 2.2 1.3l2.4-1 2 3.4-2 1.6c.1.4.1.9.1 1.3z"/></svg>
        </span>
        <b>قطعهٔ یدکی</b>
        <span>استعلام موجودی با شماره شاسی</span>
      </a>
      <a class="service-card" href="/track">
        <span class="service-ico" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M10 3a7 7 0 0 1 5.6 11.2l5.1 5.1-1.4 1.4-5.1-5.1A7 7 0 1 1 10 3zm0 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>
        </span>
        <b>پیگیری درخواست</b>
        <span>وضعیت را با کد پیگیری ببینید</span>
      </a>
    </div>
  </div>
</section>

<section class="block">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="kicker">محصولات</span>
        <h2>محصولات کیا</h2>
        <p>مشخصات فنی، امکانات و شرایط فروش محصولات وارداتی</p>
      </div>
      <a class="more" href="/products">همه محصولات ←</a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($featuredProducts as $p): ?>
        <article class="card product-card">
          <a href="/products/<?= U::esc($p['slug']) ?>" class="card-thumb">
            <?php if (!empty($p['coverUrl'])): ?>
              <img src="<?= U::esc($p['coverUrl']) ?>" alt="<?= U::esc($p['name']) ?>" loading="lazy">
            <?php else: ?>
              <div class="placeholder">🚗</div>
            <?php endif; ?>
          </a>
          <div class="card-body">
            <div class="card-meta">
              <span class="tag"><?= U::esc($p['model'] ?: 'KIA') ?></span>
              <span class="badge badge-<?= U::esc($p['status']) ?>"><?= status_label($p['status']) ?></span>
            </div>
            <h3><a href="/products/<?= U::esc($p['slug']) ?>"><?= U::esc($p['name']) ?></a></h3>
            <p><?= U::truncate($p['short_desc'] ?? '', 88) ?></p>
            <div class="foot">
              <span class="price">
                <?php if (!empty($p['price'])): ?><?= U::money($p['price']) ?> <small>تومان</small><?php else: ?>استعلام قیمت<?php endif; ?>
              </span>
              <a href="/products/<?= U::esc($p['slug']) ?>" class="btn btn-ghost btn-sm">جزئیات</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!empty($latestNews)): ?>
<section class="block alt">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="kicker">اخبار</span>
        <h2>آخرین اخبار</h2>
        <p>خبرهای کوشا خودرو و صنعت خودرو</p>
      </div>
      <a class="more" href="/news">آرشیو اخبار ←</a>
    </div>
    <div class="grid grid-3">
      <?php foreach (array_slice($latestNews, 0, 3) as $n): ?>
        <article class="card">
          <a href="/news/<?= U::esc($n['slug']) ?>" class="card-thumb">
            <?php if (!empty($n['coverUrl'])): ?><img src="<?= U::esc($n['coverUrl']) ?>" alt="<?= U::esc($n['title']) ?>" loading="lazy">
            <?php else: ?><div class="placeholder">📰</div><?php endif; ?>
          </a>
          <div class="card-body">
            <div class="card-meta">
              <?php if (!empty($n['cat_name'])): ?><span class="tag"><?= U::esc($n['cat_name']) ?></span><?php endif; ?>
              <span><?= U::faDate($n['published_at'] ?? '') ?></span>
            </div>
            <h3><a href="/news/<?= U::esc($n['slug']) ?>"><?= U::esc($n['title']) ?></a></h3>
            <p><?= U::truncate($n['excerpt'] ?? $n['body'] ?? '', 110) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if (count($latestNews) > 3): ?>
      <div class="grid grid-3" style="margin-top:24px">
        <?php foreach (array_slice($latestNews, 3, 3) as $n): ?>
          <a href="/news/<?= U::esc($n['slug']) ?>" style="display:flex;gap:14px;align-items:flex-start;background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px 16px">
            <span style="flex:0 0 auto;width:72px;height:56px;border-radius:8px;overflow:hidden;background:#eef4fb;display:grid;place-items:center">
              <?php if (!empty($n['coverUrl'])): ?><img src="<?= U::esc($n['coverUrl']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>📄<?php endif; ?>
            </span>
            <span>
              <b style="display:block;font-size:14px;color:var(--ink);line-height:1.7"><?= U::esc($n['title']) ?></b>
              <small style="color:var(--muted)"><?= U::faDate($n['published_at'] ?? '') ?></small>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($latestCirculars)): ?>
<section class="block">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="kicker">بخشنامه‌ها</span>
        <h2>بخشنامه‌ها و اطلاعیه‌های رسمی</h2>
        <p>دستورالعمل‌های فروش و خدمات پس از فروش برای مشتریان و نمایندگی‌ها</p>
      </div>
      <a class="more" href="/circulars">آرشیو بخشنامه‌ها ←</a>
    </div>
    <div class="grid grid-2">
      <?php foreach ($latestCirculars as $c): $dshort = U::faDateShort($c['doc_date'] ?: $c['published_at']); $dparts = explode('/', $dshort); $day = $dparts[2] ?? '—'; $mon = implode(' ', array_slice(explode(' ', U::faDate($c['doc_date'] ?: $c['published_at'])), 0, 2)); ?>
        <a class="circular-item" href="/circular/<?= U::esc($c['slug']) ?>">
          <span class="circular-date">
            <b><?= U::esc($day) ?></b>
            <span><?= U::esc($mon) ?></span>
          </span>
          <span>
            <?php if (!empty($c['doc_number'])): ?><span class="circular-num">شماره <?= U::toFa($c['doc_number']) ?></span><?php endif; ?>
            <h3><?= U::esc($c['title']) ?></h3>
            <p><?= U::truncate($c['excerpt'] ?? $c['body'] ?? '', 110) ?></p>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="dealers-band">
  <div class="container">
    <div class="dealers-band-inner">
      <span class="db-kicker">در سراسر کشور</span>
      <h2>عاملیت‌ها و نمایندگی‌های کوشا خودرو</h2>
      <p>شبکه فروش و خدمات پس از فروش کوشا خودرو در شهرهای مختلف ایران آماده ارائه خدمات به مشتریان است.</p>

      <div class="db-chips">
        <?php foreach (array_slice($homeCities, 0, 12) as $c): ?>
          <a class="db-chip" href="/dealers?city=<?= urlencode($c['city']) ?>"><?= U::esc($c['city']) ?></a>
        <?php endforeach; ?>
      </div>

      <a class="db-btn" href="/dealers">مشاهده همه عاملیت‌ها</a>
    </div>
  </div>
</section>

<section class="block alt">
  <div class="container">
    <div class="grid grid-2" style="align-items:center;gap:44px">
      <div>
        <span class="kicker">درباره کوشا خودرو</span>
        <h2 style="font-size:28px;margin-top:10px">بیش از یک دهه تجربه در واردات خودرو</h2>
        <p style="color:var(--muted)">
          کوشا خودرو از سال ۱۳۸۷ فعالیت خود را آغاز کرد و امروز به‌عنوان نماینده رسمی فروش و خدمات پس از فروش
          محصولات کیا در ایران شناخته می‌شود. تأمین قطعات اصلی، شبکه گسترده نمایندگی و خدمات پس از فروش،
          سه ستون اصلی تعهد ما به مشتریان است.
        </p>
        <ul style="color:#2c3e52;line-height:2.2;padding-inline-start:1.2em">
          <li>واردات رسمی محصولات کیا با گارانتی معتبر</li>
          <li>تأمین قطعات اصلی از کره جنوبی</li>
          <li>خدمات پس از فروش در بیش از ۳۰ نمایندگی</li>
          <li>رتبه نخست ارزیابی فروش ISQI در سال ۱۴۰۳</li>
        </ul>
        <a href="/p/about" class="btn btn-ghost" style="margin-top:12px">درباره ما بیشتر بدانید</a>
      </div>
      <div class="cta-band" style="flex-direction:column;align-items:flex-start;padding:36px">
        <h2 style="font-size:22px">مشاوره خرید خودرو</h2>
        <p>کارشناسان ما آماده پاسخگویی به سؤالات شما درباره محصولات، شرایط فروش و خدمات پس از فروش هستند.</p>
        <a href="/contact" class="btn btn-light" style="margin-top:14px">تماس با کارشناسان</a>
      </div>
    </div>
  </div>
</section>
