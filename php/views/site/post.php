<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span>
      <a href="<?= U::esc($base) ?>"><?= $p['type'] === 'circular' ? 'بخشنامه‌ها' : 'اخبار' ?></a>
      <span>/</span><span><?= U::esc(U::truncate($p['title'], 60)) ?></span>
    </nav>
    <h1 style="font-size:clamp(22px,3vw,34px);margin:0 0 14px;line-height:1.6"><?= U::esc($p['title']) ?></h1>
    <div class="article-info" style="border:0;padding:0;margin:0">
      <?php if (!empty($p['cat_name'])): ?><span class="badge badge-type"><?= U::esc($p['cat_name']) ?></span><?php endif; ?>
      <span>📅 <?= U::faDate($p['published_at'] ?? '') ?></span>
      <?php if ($p['type'] === 'circular' && !empty($p['doc_number'])): ?><span>🔖 شماره بخشنامه: <?= U::toFa($p['doc_number']) ?></span><?php endif; ?>
      <?php if ($p['type'] === 'circular' && !empty($p['doc_date'])): ?><span>تاریخ صدور: <?= U::faDate($p['doc_date']) ?></span><?php endif; ?>
      <span>⏱ <?= U::toFa($readingTime) ?> دقیقه مطالعه</span>
      <span>👁 <?= U::toFa(((int)($p['views'] ?? 0)) + 1) ?> بازدید</span>
    </div>
  </div>
</section>

<div class="container">
  <div class="article-layout">
    <article>
      <?php if (!empty($coverImg)): ?>
        <div class="article-cover"><img src="<?= U::esc($coverImg['url']) ?>" alt="<?= U::esc($coverImg['alt'] ?: $p['title']) ?>"></div>
      <?php endif; ?>

      <?php if ($p['type'] === 'circular'): ?>
        <div class="alert alert-info" style="display:flex;gap:12px;align-items:flex-start">
          <span style="font-size:20px">📋</span>
          <div>
            این مطلب یک بخشنامه رسمی است.
            <?php if (!empty($p['doc_number'])): ?>شماره: <b><?= U::toFa($p['doc_number']) ?></b><?php endif; ?>
            <?php if (!empty($p['doc_date'])): ?> — تاریخ صدور: <b><?= U::faDate($p['doc_date']) ?></b><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="article-info">
        <span>✍️ نویسنده: <?= !empty($p['author_id']) ? 'روابط عمومی کوشا خودرو' : 'کوشا خودرو' ?></span>
        <?php if (!empty($p['updated_at'])): ?><span>آخرین بروزرسانی: <?= U::faDate($p['updated_at']) ?></span><?php endif; ?>
      </div>

      <div class="content">
        <?= $p['body'] ?: '<p>' . U::esc($p['excerpt'] ?? '') . '</p>' ?>
      </div>

      <?php if (!empty($attachment)): ?>
        <div style="margin-top:30px;border:1px solid var(--line);border-radius:12px;padding:18px 20px;background:#f8fbff;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
          <span style="font-size:26px">📎</span>
          <div style="flex:1">
            <b style="display:block;font-size:14px">فایل پیوست</b>
            <small class="muted"><?= U::esc($attachment['original_name'] ?: $attachment['filename']) ?></small>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= U::esc($attachment['url']) ?>" download>دانلود فایل</a>
        </div>
      <?php endif; ?>

      <div style="margin-top:34px;padding-top:22px;border-top:1px solid var(--line);display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap">
        <div class="share">
          <span class="muted" style="font-size:13px;align-self:center">اشتراک‌گذاری:</span>
          <a href="https://t.me/share/url?url=<?= urlencode($seo['canonical']) ?>&text=<?= urlencode($p['title']) ?>" target="_blank" rel="noopener">تلگرام</a>
          <a href="https://wa.me/?text=<?= urlencode($p['title'] . ' ' . $seo['canonical']) ?>" target="_blank" rel="noopener">واتساپ</a>
          <a href="https://twitter.com/intent/tweet?url=<?= urlencode($seo['canonical']) ?>&text=<?= urlencode($p['title']) ?>" target="_blank" rel="noopener">X</a>
          <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($seo['canonical']) ?>" target="_blank" rel="noopener">لینکدین</a>
          <button type="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(location.href).then(()=>this.textContent='کپی شد!')">کپی لینک</button>
        </div>
        <a href="<?= U::esc($base) ?>" class="btn btn-ghost btn-sm">← بازگشت به <?= $p['type'] === 'circular' ? 'بخشنامه‌ها' : 'اخبار' ?></a>
      </div>
    </article>

    <aside>
      <div class="side-card">
        <h3>مطالب مرتبط</h3>
        <ul class="side-list">
          <?php foreach ($related as $r): ?>
            <li>
              <a href="<?= U::esc(post_url($r)) ?>" style="display:flex;gap:12px;align-items:center">
                <span style="flex:0 0 64px;height:50px;border-radius:8px;overflow:hidden;background:#eef4fb;display:grid;place-items:center;font-size:16px">
                  <?php if (!empty($r['coverUrl'])): ?><img src="<?= U::esc($r['coverUrl']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
                  <?php else: ?>📄<?php endif; ?>
                </span>
                <span>
                  <b style="display:block;color:var(--ink);font-size:13.5px;line-height:1.7"><?= U::esc(U::truncate($r['title'], 60)) ?></b>
                  <span class="date"><?= U::faDate($r['published_at'] ?? '') ?></span>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
          <?php if (empty($related)): ?><li class="muted">مطلب مرتبطی یافت نشد.</li><?php endif; ?>
        </ul>
      </div>

      <div class="side-card">
        <h3>محصولات کیا</h3>
        <ul class="side-list">
          <?php foreach (($footerProducts ?? []) as $pr): ?>
            <li><a href="/products/<?= U::esc($pr['slug']) ?>"><?= U::esc($pr['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <a href="/products" class="btn btn-ghost btn-sm" style="width:100%;margin-top:14px">همه محصولات</a>
      </div>

      <div class="side-card" style="background:linear-gradient(150deg,var(--brand-dark),var(--brand));color:#fff;border:0">
        <h3 style="color:#fff;border-bottom-color:rgba(255,255,255,.2)">سامانه فروش</h3>
        <p style="color:#d6e6f7;font-size:13.5px">ثبت‌نام و مشاهده شرایط فروش محصولات</p>
        <a href="<?= U::esc($s['sale_url'] ?? '#') ?>" target="_blank" rel="noopener" class="btn btn-light btn-sm" style="width:100%">ورود به سامانه</a>
      </div>
    </aside>
  </div>
</div>
