<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>جست‌وجو</span></nav>
    <h1 style="font-size:28px;margin:0 0 16px">جست‌وجو در سایت</h1>
    <form method="get" action="/search" style="display:flex;gap:10px;max-width:560px">
      <input class="input" style="flex:1;padding:12px 16px;border:1px solid var(--line);border-radius:10px;font-family:var(--font)" type="search" name="q" value="<?= U::esc($q) ?>" placeholder="خبر، بخشنامه، محصول...">
      <button class="btn btn-primary" type="submit">جست‌وجو</button>
    </form>
  </div>
</section>

<div class="container">
  <div style="padding:36px 0 72px">
    <?php if ($q === ''): ?>
      <div class="empty-state"><div class="icon">🔍</div><h2>عبارت مورد نظر را وارد کنید</h2></div>
    <?php else: ?>
      <p class="muted"><?= U::toFa($total) ?> نتیجه برای «<b><?= U::esc($q) ?></b>»</p>

      <?php if (!empty($products)): ?>
        <h2 style="font-size:19px;margin-top:28px">محصولات</h2>
        <div class="grid grid-3">
          <?php foreach ($products as $p): ?>
            <a class="card" href="/products/<?= U::esc($p['slug']) ?>" style="flex-direction:row;align-items:center;padding:14px;gap:12px">
              <span style="flex:0 0 66px;height:52px;border-radius:8px;overflow:hidden;background:#eef4fb;display:grid;place-items:center">
                <?php if (!empty($p['coverUrl'])): ?><img src="<?= U::esc($p['coverUrl']) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?>🚗<?php endif; ?>
              </span>
              <span><b style="color:var(--ink);font-size:14px"><?= U::esc($p['name']) ?></b>
                <small style="display:block;color:var(--muted)"><?= U::truncate($p['short_desc'] ?? '', 60) ?></small></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($news)): ?>
        <h2 style="font-size:19px;margin-top:32px">اخبار</h2>
        <div class="grid" style="gap:12px">
          <?php foreach ($news as $n): ?>
            <a class="circular-item" href="/news/<?= U::esc($n['slug']) ?>">
              <span class="circular-date"><b>📰</b></span>
              <span><h3><?= U::esc($n['title']) ?></h3><p><?= U::truncate($n['excerpt'] ?? '', 130) ?></p>
                <small class="muted"><?= U::faDate($n['published_at'] ?? '') ?></small></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($circulars)): ?>
        <h2 style="font-size:19px;margin-top:32px">بخشنامه‌ها</h2>
        <div class="grid" style="gap:12px">
          <?php foreach ($circulars as $c): ?>
            <a class="circular-item" href="/circular/<?= U::esc($c['slug']) ?>">
              <span class="circular-date"><b>📋</b></span>
              <span><h3><?= U::esc($c['title']) ?></h3>
                <small class="muted">
                  <?php if (!empty($c['doc_number'])): ?>شماره <?= U::toFa($c['doc_number']) ?> — <?php endif; ?><?= U::faDate($c['doc_date'] ?: ($c['published_at'] ?? '')) ?>
                </small></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($pages)): ?>
        <h2 style="font-size:19px;margin-top:32px">صفحات</h2>
        <div class="grid" style="gap:12px">
          <?php foreach ($pages as $pg2): ?>
            <a class="circular-item" href="/p/<?= U::esc($pg2['slug']) ?>">
              <span class="circular-date"><b>📄</b></span>
              <span><h3><?= U::esc($pg2['title']) ?></h3><p><?= U::truncate($pg2['excerpt'] ?? '', 130) ?></p></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!$total): ?>
        <div class="empty-state"><div class="icon">🤷</div><h2>نتیجه‌ای یافت نشد</h2>
          <p>عبارت دیگری را امتحان کنید یا از منوی سایت استفاده کنید.</p></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
