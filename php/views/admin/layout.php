<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?= U::esc($title ?? 'پنل مدیریت') ?> | پنل مدیریت کوشا خودرو</title>
  <link rel="preload" href="/fonts/Vazirmatn.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/css/admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
      <div class="logo">
        <img src="/img/brand/koosha-logo-white.png" alt="کوشا خودرو" width="612" height="588">
        <div>کوشا خودرو<small>پنل مدیریت محتوا</small></div>
      </div>
    </div>

    <?php if (!empty($admin)): ?>
    <div class="nav-group">
      <div class="nav-title">محتوا</div>
      <nav>
        <a href="/admin" class="<?= ($active ?? '') === 'dashboard' ? 'active' : '' ?>"><span class="ico">▤</span> داشبورد</a>
        <a href="/admin/slides" class="<?= ($active ?? '') === 'slides' ? 'active' : '' ?>"><span class="ico">🎞</span> اسلایدر</a>
        <a href="/admin/import" class="<?= ($active ?? '') === 'import' ? 'active' : '' ?>"><span class="ico">📦</span> انتقال از وردپرس</a>
        <a href="/admin/posts?type=news" class="<?= ($active ?? '') === 'posts' ? 'active' : '' ?>"><span class="ico">📰</span> اخبار</a>
        <a href="/admin/posts?type=circular" class="<?= ($active ?? '') === 'posts' ? 'active' : '' ?>"><span class="ico">📋</span> بخشنامه‌ها</a>
        <a href="/admin/posts?type=page" class="<?= ($active ?? '') === 'posts' ? 'active' : '' ?>"><span class="ico">📄</span> صفحات</a>
        <a href="/admin/products" class="<?= ($active ?? '') === 'products' ? 'active' : '' ?>"><span class="ico">🚗</span> محصولات</a>
        <a href="/admin/dealers" class="<?= ($active ?? '') === 'dealers' ? 'active' : '' ?>"><span class="ico">📍</span> نمایندگی‌ها</a>
        <a href="/admin/price-lists" class="<?= ($active ?? '') === 'prices' ? 'active' : '' ?>"><span class="ico">🧾</span> لیست قیمت</a>
        <a href="/admin/media" class="<?= ($active ?? '') === 'media' ? 'active' : '' ?>"><span class="ico">🖼</span> رسانه</a>
      </nav>
    </div>

    <div class="nav-group">
      <div class="nav-title">سئو و کاربران</div>
      <nav>
        <a href="/admin/redirects" class="<?= ($active ?? '') === 'redirects' ? 'active' : '' ?>"><span class="ico">↪</span> ریدایرکت‌ها</a>
        <a href="/admin/requests" class="<?= ($active ?? '') === 'requests' ? 'active' : '' ?>"><span class="ico">📥</span> درخواست‌ها
          <?php $rn = (int)val("SELECT COUNT(*) FROM requests WHERE status = 'new'"); if ($rn): ?><span class="nav-badge"><?= U::toFa($rn) ?></span><?php endif; ?>
        </a>
        <a href="/admin/inquiries" class="<?= ($active ?? '') === 'inquiries' ? 'active' : '' ?>"><span class="ico">✉</span> استعلام‌ها</a>
        <a href="/admin/settings" class="<?= ($active ?? '') === 'settings' ? 'active' : '' ?>"><span class="ico">⚙</span> تنظیمات</a>
        <a href="/admin/users" class="<?= ($active ?? '') === 'users' ? 'active' : '' ?>"><span class="ico">👤</span> کاربران</a>
      </nav>
    </div>

    <div class="sidebar-foot">
      نسخهٔ PHP ۱.۰ · <a href="/" target="_blank" style="color:#9fb6cc">مشاهده سایت ↗</a>
    </div>
    <?php endif; ?>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <span class="page-title"><?= U::esc($title ?? '') ?></span>
      <span class="spacer"></span>
      <?php if (!empty($admin)): ?>
        <a class="view-site" href="/" target="_blank">مشاهده سایت ↗</a>
        <span class="user">
          <span class="avatar"><?= U::esc(mb_substr($admin['name'], 0, 1)) ?></span>
          <span>
            <b style="display:block;font-size:12.5px"><?= U::esc($admin['name']) ?></b>
            <small class="muted" style="font-size:11px"><?= $admin['role'] === 'admin' ? 'مدیر کل' : 'ویرایشگر' ?></small>
          </span>
        </span>
        <form method="post" action="/admin/logout" style="margin:0">
          <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
          <button class="btn btn-ghost btn-sm" type="submit">خروج</button>
        </form>
      <?php endif; ?>
    </header>

    <div class="content">
      <?php if (!empty($flash)): ?>
        <div class="alert alert-success"><span>✓</span><span><?= U::esc($flash) ?></span></div>
      <?php endif; ?>
      <?php if (!empty($err)): ?>
        <div class="alert alert-error"><span>!</span><span><?= U::esc($err) ?></span></div>
      <?php endif; ?>
      <?= $body ?>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });
  document.addEventListener('click', function (e) {
    var sb = document.getElementById('sidebar');
    if (sb && sb.classList.contains('open') && !sb.contains(e.target) && !e.target.classList.contains('menu-btn')) {
      sb.classList.remove('open');
    }
  });
  function copyText(t) { if (navigator.clipboard) navigator.clipboard.writeText(t); }
</script>
</body>
</html>
