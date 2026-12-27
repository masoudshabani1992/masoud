<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= U::esc($seo['title']) ?></title>
  <meta name="description" content="<?= U::esc($seo['description']) ?>">
  <?php if (!empty($seo['keywords'])): ?><meta name="keywords" content="<?= U::esc($seo['keywords']) ?>"><?php endif; ?>
  <meta name="robots" content="<?= U::esc($seo['robots']) ?>">
  <link rel="canonical" href="<?= U::esc($seo['canonical']) ?>">
  <?php if (!empty($seo['prev'])): ?><link rel="prev" href="<?= U::esc($seo['prev']) ?>"><?php endif; ?>
  <?php if (!empty($seo['next'])): ?><link rel="next" href="<?= U::esc($seo['next']) ?>"><?php endif; ?>

  <meta property="og:type" content="<?= U::esc($seo['ogType']) ?>">
  <meta property="og:site_name" content="<?= U::esc($seo['siteName']) ?>">
  <meta property="og:locale" content="fa_IR">
  <meta property="og:title" content="<?= U::esc($seo['title']) ?>">
  <meta property="og:description" content="<?= U::esc($seo['description']) ?>">
  <meta property="og:url" content="<?= U::esc($seo['canonical']) ?>">
  <?php if (!empty($seo['image'])): ?>
    <meta property="og:image" content="<?= U::esc($seo['image']) ?>">
    <meta name="twitter:image" content="<?= U::esc($seo['image']) ?>">
    <meta name="twitter:card" content="summary_large_image">
  <?php else: ?>
    <meta name="twitter:card" content="summary">
  <?php endif; ?>
  <meta name="twitter:title" content="<?= U::esc($seo['title']) ?>">
  <meta name="twitter:description" content="<?= U::esc($seo['description']) ?>">
  <?php if (!empty($seo['publishedTime'])): ?><meta property="article:published_time" content="<?= U::esc($seo['publishedTime']) ?>"><?php endif; ?>
  <?php if (!empty($seo['updatedTime'])): ?><meta property="article:modified_time" content="<?= U::esc($seo['updatedTime']) ?>"><?php endif; ?>
  <?php if (!empty($s['google_site_verification'])): ?><meta name="google-site-verification" content="<?= U::esc($s['google_site_verification']) ?>"><?php endif; ?>

  <?php if (!empty($s['favicon_url'])): ?><link rel="icon" href="<?= U::esc($s['favicon_url']) ?>"><?php else: ?><link rel="icon" href="/favicon.svg" type="image/svg+xml"><?php endif; ?>
  <link rel="preload" href="/fonts/Vazirmatn.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/css/site.css">
  <link rel="alternate" type="application/rss+xml" title="<?= U::esc($s['site_name'] ?? '') ?> — اخبار" href="/feed.xml">
  <?php foreach (($seo['jsonLd'] ?? []) as $ld): ?>
  <script type="application/ld+json"><?= str_replace('<', '\u003c', json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script>
  <?php endforeach; ?>
  <?php if (!empty($s['google_analytics_id'])): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= U::esc($s['google_analytics_id']) ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= U::esc($s['google_analytics_id']) ?>');</script>
  <?php endif; ?>
  <?= $extraHead ?? '' ?>
</head>
<body class="<?= U::esc($bodyClass ?? '') ?>">
<a href="#main" class="sr-only">پرش به محتوا</a>

<div class="topbar">
  <div class="container">
    <div class="topbar-links">
      <span class="tb-hours">شنبه تا چهارشنبه ۸ تا ۱۷ &middot; پنجشنبه ۸ تا ۱۳</span>
      <span class="sep">|</span>
      <a href="tel:<?= U::esc(U::faToEnDigits($s['phone'] ?? '')) ?>" class="tb-phone">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.5.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.9 21 3 13.1 3 3.9 3 3.4 3.4 3 4 3h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.5.1.4 0 .8-.3 1l-2.2 2.3z"/></svg>
        <?= U::toFa($s['phone'] ?? '') ?>
      </a>
    </div>
    <div class="topbar-links">
      <a href="/dealers">شبکه نمایندگی‌ها</a>
      <span class="sep">|</span>
      <a href="/track">پیگیری درخواست</a>
      <span class="sep">|</span>
      <a href="/p/about">درباره کوشا خودرو</a>
    </div>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="container">
    <a class="brand" href="/">
      <?php if (!empty($s['logo_url'])): ?>
        <img src="<?= U::esc($s['logo_url']) ?>" alt="<?= U::esc($s['site_name'] ?? '') ?>">
      <?php else: ?>
        <span class="brand-mark">ک</span>
      <?php endif; ?>
      <span class="brand-text">
        <b><?= U::esc($s['site_name'] ?? '') ?></b>
        <small><?= U::esc($s['site_tagline'] ?? '') ?></small>
      </span>
    </a>

    <nav class="nav" aria-label="منوی اصلی" id="mainNav">
      <?php foreach ($menu as $m): $isActive = $m['url'] === '/' ? $path === '/' : strpos($path, $m['url']) === 0; ?>
        <a href="<?= U::esc($m['url']) ?>" class="<?= $isActive ? 'active' : '' ?>"><?= U::esc($m['title']) ?></a>
      <?php endforeach; ?>
      <div class="nav-drop" id="servicesDrop">
        <button type="button" class="nav-drop-btn" aria-expanded="false" aria-controls="servicesMenu"
                aria-haspopup="true">
          خدمات
          <svg viewBox="0 0 24 24" aria-hidden="true" width="12" height="12"><path d="M7 10l5 5 5-5z" fill="currentColor"/></svg>
        </button>
        <div class="nav-drop-menu" id="servicesMenu" role="menu">
          <?php foreach ($services as $sv): ?>
            <a role="menuitem" href="<?= U::esc($sv['url']) ?>"><?= U::esc($sv['title']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <a href="<?= U::esc($s['sale_url'] ?? '#') ?>" class="nav-sale" target="_blank" rel="noopener">سامانه فروش</a>
    </nav>

    <div class="header-actions">
      <a href="tel:<?= U::esc(U::faToEnDigits($s['phone'] ?? '')) ?>" class="header-call" aria-label="تماس با کوشا خودرو">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.5.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.9 21 3 13.1 3 3.9 3 3.4 3.4 3 4 3h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.5.1.4 0 .8-.3 1l-2.2 2.3z"/></svg>
        <span><small>تماس با ما</small><b><?= U::toFa($s['phone'] ?? '') ?></b></span>
      </a>
      <a href="/contact" class="header-cta">درخواست مشاوره</a>
      <button class="burger" aria-label="منو" aria-expanded="false" aria-controls="mainNav"
              onclick="this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') === 'true' ? 'false' : 'true'); document.getElementById('mainNav').classList.toggle('open'); this.classList.toggle('is-open');">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>

<main id="main">
  <?= $body ?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a class="brand" href="/">
          <span class="brand-mark">ک</span>
          <span><?= U::esc($s['site_name'] ?? '') ?><small><?= U::esc($s['site_tagline'] ?? '') ?></small></span>
        </a>
        <p><?= U::esc($s['footer_about'] ?? '') ?></p>
        <div class="social">
          <?php if (!empty($s['social_instagram'])): ?><a href="<?= U::esc($s['social_instagram']) ?>" target="_blank" rel="noopener" aria-label="اینستاگرام">ig</a><?php endif; ?>
          <?php if (!empty($s['social_telegram'])): ?><a href="<?= U::esc($s['social_telegram']) ?>" target="_blank" rel="noopener" aria-label="تلگرام">tg</a><?php endif; ?>
          <?php if (!empty($s['social_linkedin'])): ?><a href="<?= U::esc($s['social_linkedin']) ?>" target="_blank" rel="noopener" aria-label="لینکدین">in</a><?php endif; ?>
          <?php if (!empty($s['social_aparat'])): ?><a href="<?= U::esc($s['social_aparat']) ?>" target="_blank" rel="noopener" aria-label="آپارات">ap</a><?php endif; ?>
        </div>
      </div>
      <div>
        <h4>دسترسی سریع</h4>
        <ul>
          <?php foreach ($menu as $m): ?><li><a href="<?= U::esc($m['url']) ?>"><?= U::esc($m['title']) ?></a></li><?php endforeach; ?>
          <?php foreach ($services as $sv): ?><li><a href="<?= U::esc($sv['url']) ?>"><?= U::esc($sv['title']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4>محصولات</h4>
        <ul>
          <?php foreach (($footerProducts ?? []) as $p): ?>
            <li><a href="/products/<?= U::esc($p['slug']) ?>"><?= U::esc($p['name']) ?></a></li>
          <?php endforeach; ?>
          <li><a href="/products">همه محصولات</a></li>
        </ul>
      </div>
      <div>
        <h4>تماس با ما</h4>
        <ul>
          <li>تلفن: <a href="tel:<?= U::esc(U::faToEnDigits($s['phone'] ?? '')) ?>"><?= U::toFa($s['phone'] ?? '') ?></a></li>
          <?php if (!empty($s['email'])): ?><li>ایمیل: <a href="mailto:<?= U::esc($s['email']) ?>"><?= U::esc($s['email']) ?></a></li><?php endif; ?>
          <li><?= U::esc($s['address'] ?? '') ?></li>
          <li><a href="<?= U::esc($s['sale_url'] ?? '#') ?>" target="_blank" rel="noopener">سامانه فروش اینترنتی</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom container" style="padding-inline:0">
      <span>© <?= $year ?> <?= U::esc($s['site_name'] ?? '') ?> — تمامی حقوق محفوظ است.</span>
      <span>
        <a href="/p/privacy">حریم خصوصی</a> · <a href="/p/terms">شرایط و قوانین</a> ·
        <a href="/sitemap.xml">نقشه سایت</a>
      </span>
    </div>
  </div>
</footer>

<?php $waDigits = preg_replace('/\D/', '', U::faToEnDigits($s['whatsapp_number'] ?? '')); ?>
<div class="float-cta" aria-label="اقدام سریع">
  <a class="fc-item fc-call" href="tel:<?= U::esc(U::faToEnDigits($s['phone'] ?? '')) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.5.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.9 21 3 13.1 3 3.9 3 3.4 3.4 3 4 3h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.5.1.4 0 .8-.3 1l-2.2 2.3z"/></svg>
    <span>تماس</span>
  </a>
  <?php if ($waDigits): ?>
    <a class="fc-item fc-wa" href="https://wa.me/<?= U::esc($waDigits) ?>" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.2 1.2-1.7 1.2-.4.1-1 .1-1.6-.1a11 11 0 0 1-5.6-4.9c-.6-1-.9-1.9-.9-2.6 0-.7.4-1.2.6-1.4.2-.2.5-.3.7-.3h.5c.2 0 .4 0 .5.4l.7 1.7c.1.2 0 .4-.1.6l-.4.5c-.1.1-.2.3 0 .6.5.9 1.4 1.8 2.4 2.2.3.1.5.1.6-.1l.6-.7c.1-.2.3-.2.5-.1l1.6.8c.2.1.4.2.4.4 0 .1 0 .7-.2 1.3z"/></svg>
      <span>واتساپ</span>
    </a>
  <?php endif; ?>
  <a class="fc-item fc-book" href="/service">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3M17 2v3M3.5 9h17M5 5h14a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 19 21H5a1.5 1.5 0 0 1-1.5-1.5v-13A1.5 1.5 0 0 1 5 5zm3.5 8h3v3h-3z"/></svg>
    <span>نوبت سرویس</span>
  </a>
</div>

<script src="/js/slider.js" defer></script>
<script>
  (function () {
    var h = document.getElementById('siteHeader');
    if (!h) return;
    var onScroll = function () { h.classList.toggle('is-stuck', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  })();

  (function () {
    var drop = document.getElementById('servicesDrop');
    if (!drop) return;
    var btn = drop.querySelector('.nav-drop-btn');
    var close = function () {
      drop.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    };
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = drop.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!drop.contains(e.target)) close();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
    });
  })();

  document.querySelectorAll('[data-quick-search]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      var q = f.querySelector('input').value.trim();
      if (!q) { e.preventDefault(); }
    });
  });
</script>
<?= $extraScript ?? '' ?>
</body>
</html>
