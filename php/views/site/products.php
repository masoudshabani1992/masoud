<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span><a href="/products">محصولات</a>
      <?php if (!empty($activeCat)): ?><span>/</span><span><?= U::esc($activeCat['name']) ?></span><?php endif; ?>
    </nav>
    <h1 style="font-size:32px;margin:0 0 8px">محصولات کیا</h1>
    <p class="muted" style="margin:0">محصولات وارداتی کوشا خودرو با گارانتی رسمی و خدمات پس از فروش در سراسر کشور</p>
  </div>
</section>

<div class="container">
  <div style="padding:36px 0 72px">
    <div class="filters">
      <a class="chip <?= empty($activeCat) ? 'active' : '' ?>" href="/products">همه محصولات</a>
      <?php foreach ($cats as $c): ?>
        <a class="chip <?= (!empty($activeCat) && $activeCat['slug'] === $c['slug']) ? 'active' : '' ?>" href="/products?cat=<?= U::esc($c['slug']) ?>"><?= U::esc($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="grid grid-3">
      <?php foreach ($items as $p): ?>
        <article class="card product-card">
          <a href="/products/<?= U::esc($p['slug']) ?>" class="card-thumb">
            <?php if (!empty($p['coverUrl'])): ?><img src="<?= U::esc($p['coverUrl']) ?>" alt="<?= U::esc($p['name']) ?>" loading="lazy">
            <?php else: ?><div class="placeholder">🚗</div><?php endif; ?>
          </a>
          <div class="card-body">
            <div class="card-meta">
              <?php if (!empty($p['cat_name'])): ?><span class="tag"><?= U::esc($p['cat_name']) ?></span><?php endif; ?>
              <span class="badge badge-<?= U::esc($p['status']) ?>"><?= status_label($p['status']) ?></span>
            </div>
            <h3><a href="/products/<?= U::esc($p['slug']) ?>"><?= U::esc($p['name']) ?></a></h3>
            <p><?= U::truncate($p['short_desc'] ?? '', 110) ?></p>
            <?php $specs = json_decode($p['specs_json'] ?? '[]', true) ?: []; ?>
            <?php if ($specs): ?>
              <ul style="list-style:none;padding:0;margin:0 0 16px;display:grid;gap:6px;font-size:13px;color:var(--muted)">
                <?php foreach (array_slice($specs, 0, 3) as $sp): ?>
                  <li style="display:flex;justify-content:space-between;border-bottom:1px dashed var(--line);padding-bottom:5px">
                    <span><?= U::esc($sp['label'] ?? '') ?></span><b style="color:#2c3e52;font-weight:600"><?= U::esc($sp['value'] ?? '') ?></b>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <div class="foot">
              <span class="price">
                <?php if (!empty($p['price'])): ?><?= U::money($p['price']) ?> <small>تومان</small><?php else: ?>استعلام قیمت<?php endif; ?>
              </span>
              <a href="/products/<?= U::esc($p['slug']) ?>" class="btn btn-primary btn-sm">مشاهده و استعلام</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if (empty($items)): ?>
      <div class="empty-state"><div class="icon">🚗</div><h2>محصولی ثبت نشده</h2></div>
    <?php endif; ?>

    <div class="cta-band" style="margin-top:44px">
      <div>
        <h2>مشاوره تخصصی خرید</h2>
        <p>برای دریافت کاتالوگ، شرایط فروش و مشاوره با کارشناسان ما تماس بگیرید.</p>
      </div>
      <a href="/contact" class="btn btn-light">تماس با ما</a>
    </div>
  </div>
</div>
