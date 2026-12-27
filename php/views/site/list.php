<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span>
      <a href="<?= U::esc($baseUrl) ?>"><?= $kind === 'news' ? 'اخبار' : 'بخشنامه‌ها' ?></a>
      <?php if (!empty($activeCat)): ?><span>/</span><span><?= U::esc($activeCat['name']) ?></span><?php endif; ?>
    </nav>
    <h1 style="font-size:32px;margin:0 0 8px"><?= U::esc($heading) ?></h1>
    <p class="muted" style="margin:0"><?= U::esc($subtitle) ?></p>
  </div>
</section>

<div class="container">
  <div style="padding:36px 0 72px">
    <div class="filters">
      <a class="chip <?= empty($activeCat) ? 'active' : '' ?>" href="<?= U::esc($baseUrl) ?>">همه</a>
      <?php foreach ($cats as $c): ?>
        <a class="chip <?= (!empty($activeCat) && $activeCat['slug'] === $c['slug']) ? 'active' : '' ?>" href="<?= U::esc($baseUrl) ?>?cat=<?= U::esc($c['slug']) ?>"><?= U::esc($c['name']) ?></a>
      <?php endforeach; ?>
      <form class="search-box" method="get" action="<?= U::esc($baseUrl) ?>" data-quick-search>
        <?php if (!empty($activeCat)): ?><input type="hidden" name="cat" value="<?= U::esc($activeCat['slug']) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= U::esc($q) ?>" placeholder="جست‌وجو در <?= U::esc($heading) ?>...">
      </form>
    </div>

    <?php if ($q !== ''): ?>
      <div class="alert alert-info"><?= U::toFa($pg['total']) ?> نتیجه برای «<?= U::esc($q) ?>» · <a href="<?= U::esc($baseUrl) ?>">پاک کردن جست‌وجو</a></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
      <div class="empty-state">
        <div class="icon">🗂️</div>
        <h2>موردی یافت نشد</h2>
        <p>در این دسته هنوز محتوایی منتشر نشده است.</p>
        <a href="<?= U::esc($baseUrl) ?>" class="btn btn-ghost">مشاهده همه</a>
      </div>
    <?php else: ?>
      <div class="grid grid-3">
        <?php foreach ($items as $n): ?>
          <article class="card">
            <a href="/news/<?= U::esc($n['slug']) ?>" class="card-thumb">
              <?php if (!empty($n['coverUrl'])): ?>
                <img src="<?= U::esc($n['coverUrl']) ?>" alt="<?= U::esc($n['title']) ?>" loading="lazy">
              <?php else: ?>
                <div class="placeholder"><?= $kind === 'news' ? '📰' : '📋' ?></div>
              <?php endif; ?>
            </a>
            <div class="card-body">
              <div class="card-meta">
                <?php if (!empty($n['cat_name'])): ?><span class="tag"><?= U::esc($n['cat_name']) ?></span><?php endif; ?>
                <span><?= U::faDate($n['published_at'] ?? '') ?></span>
                <?php if (!empty($n['views'])): ?><span>· <?= U::toFa($n['views']) ?> بازدید</span><?php endif; ?>
              </div>
              <h3><a href="/news/<?= U::esc($n['slug']) ?>"><?= U::esc($n['title']) ?></a></h3>
              <p><?= U::truncate($n['excerpt'] ?? $n['body'] ?? '', 120) ?></p>
              <div class="foot"><a href="/news/<?= U::esc($n['slug']) ?>" class="more">ادامه مطلب ←</a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if ($pg['pages'] > 1): ?>
        <nav class="pagination" aria-label="صفحه‌بندی">
          <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
            <?php if ($i === $pg['page']): ?>
              <span class="current"><?= U::toFa($i) ?></span>
            <?php else: ?>
              <a href="<?= U::esc(page_url($baseUrl, $query, $i)) ?>"><?= U::toFa($i) ?></a>
            <?php endif; ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
