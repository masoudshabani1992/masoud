<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span><a href="/circulars">بخشنامه‌ها</a>
      <?php if (!empty($activeCat)): ?><span>/</span><span><?= U::esc($activeCat['name']) ?></span><?php endif; ?>
    </nav>
    <h1 style="font-size:32px;margin:0 0 8px">بخشنامه‌ها و اطلاعیه‌های رسمی</h1>
    <p class="muted" style="margin:0">آرشیو دستورالعمل‌های فروش، خدمات پس از فروش و اطلاعیه‌های نمایندگی‌ها</p>
  </div>
</section>

<div class="container">
  <div style="padding:36px 0 72px">
    <div class="filters">
      <a class="chip <?= empty($activeCat) ? 'active' : '' ?>" href="/circulars">همه</a>
      <?php foreach ($cats as $c): ?>
        <a class="chip <?= (!empty($activeCat) && $activeCat['slug'] === $c['slug']) ? 'active' : '' ?>" href="/circulars?cat=<?= U::esc($c['slug']) ?>"><?= U::esc($c['name']) ?></a>
      <?php endforeach; ?>
      <form class="search-box" method="get" action="/circulars" data-quick-search>
        <?php if (!empty($activeCat)): ?><input type="hidden" name="cat" value="<?= U::esc($activeCat['slug']) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= U::esc($q) ?>" placeholder="جست‌وجو در بخشنامه‌ها...">
      </form>
    </div>

    <?php if (empty($items)): ?>
      <div class="empty-state">
        <div class="icon">📋</div>
        <h2>بخشنامه‌ای یافت نشد</h2>
        <p>در این دسته هنوز بخشنامه‌ای منتشر نشده است.</p>
      </div>
    <?php else: ?>
      <div class="grid" style="gap:14px">
        <?php foreach ($items as $c): $d = U::faDateShort($c['doc_date'] ?: $c['published_at']); $parts = explode('/', $d); $day = $parts[2] ?? '—'; $md = implode(' ', array_slice(explode(' ', U::faDate($c['doc_date'] ?: $c['published_at'])), 0, 2)); ?>
          <a class="circular-item" href="/circular/<?= U::esc($c['slug']) ?>">
            <span class="circular-date">
              <b><?= U::esc($day) ?></b>
              <span><?= U::esc($md) ?></span>
            </span>
            <span style="flex:1">
              <span style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:4px">
                <?php if (!empty($c['cat_name'])): ?><span class="badge badge-type"><?= U::esc($c['cat_name']) ?></span><?php endif; ?>
                <?php if (!empty($c['doc_number'])): ?><span class="circular-num">شماره <?= U::toFa($c['doc_number']) ?></span><?php endif; ?>
                <?php if (!empty($c['pinned'])): ?><span class="badge badge-new">مهم</span><?php endif; ?>
              </span>
              <h3><?= U::esc($c['title']) ?></h3>
              <p><?= U::truncate($c['excerpt'] ?? $c['body'] ?? '', 160) ?></p>
            </span>
            <span style="align-self:center;color:var(--brand);font-weight:700;font-size:13px">مشاهده ←</span>
          </a>
        <?php endforeach; ?>
      </div>

      <?php if ($pg['pages'] > 1): ?>
        <nav class="pagination" aria-label="صفحه‌بندی">
          <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
            <?php if ($i === $pg['page']): ?><span class="current"><?= U::toFa($i) ?></span>
            <?php else: ?><a href="<?= U::esc(page_url('/circulars', $query, $i)) ?>"><?= U::toFa($i) ?></a><?php endif; ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
