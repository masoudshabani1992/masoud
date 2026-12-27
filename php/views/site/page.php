<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span><span><?= U::esc($p['title']) ?></span>
    </nav>
    <h1 style="font-size:32px;margin:0"><?= U::esc($p['title']) ?></h1>
  </div>
</section>

<div class="container">
  <div class="article-layout">
    <article>
      <?php if (!empty($coverImg)): ?><div class="article-cover"><img src="<?= U::esc($coverImg['url']) ?>" alt="<?= U::esc($p['title']) ?>"></div><?php endif; ?>
      <div class="content"><?= $p['body'] ?: '<p>' . U::esc($p['excerpt'] ?? '') . '</p>' ?></div>
      <?php if (($p['slug'] ?? '') === 'contact'): ?>
        <div style="margin-top:26px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px">
          <div class="side-card" style="margin:0"><h3>تلفن</h3><b><?= U::toFa($s['phone'] ?? '') ?></b></div>
          <div class="side-card" style="margin:0"><h3>ایمیل</h3><b style="font-size:13px"><?= U::esc($s['email'] ?? '') ?></b></div>
          <div class="side-card" style="margin:0"><h3>آدرس</h3><span style="font-size:13px"><?= U::esc($s['address'] ?? '') ?></span></div>
        </div>
      <?php endif; ?>
    </article>
    <aside>
      <div class="side-card">
        <h3>دسترسی سریع</h3>
        <ul class="side-list">
          <?php foreach ($menu as $m): ?><li><a href="<?= U::esc($m['url']) ?>"><?= U::esc($m['title']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="side-card" style="background:linear-gradient(150deg,var(--brand-dark),var(--brand));color:#fff;border:0">
        <h3 style="color:#fff;border-bottom-color:rgba(255,255,255,.2)">تماس با ما</h3>
        <p style="color:#d6e6f7;font-size:13.5px">کارشناسان ما آماده پاسخگویی هستند.</p>
        <a href="/contact" class="btn btn-light btn-sm" style="width:100%">درخواست تماس</a>
      </div>
    </aside>
  </div>
</div>
