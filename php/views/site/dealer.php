<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span>
      <a href="/dealers">نمایندگی‌ها</a><span>/</span>
      <a href="/dealers?city=<?= urlencode($d['city']) ?>"><?= U::esc($d['city']) ?></a><span>/</span>
      <span><?= U::esc(U::truncate($d['name'], 45)) ?></span>
    </nav>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">
      <div>
        <span class="badge badge-type"><?= U::esc($typeLabels[$d['type']] ?? $d['type']) ?></span>
        <h1 style="font-size:29px;margin:10px 0 6px"><?= U::esc($d['name']) ?></h1>
        <p class="muted" style="margin:0"><?= U::esc($d['city']) ?><?php if (!empty($d['province']) && $d['province'] !== $d['city']): ?> — استان <?= U::esc($d['province']) ?><?php endif; ?></p>
      </div>
      <div class="actions">
        <a class="btn btn-primary" href="tel:<?= U::esc(U::faToEnDigits($d['phone'] ?? '')) ?>" dir="ltr">☎ <?= U::toFa($d['phone'] ?? '') ?></a>
        <?php if (!empty($d['map_url'])): ?><a class="btn btn-ghost" href="<?= U::esc($d['map_url']) ?>" target="_blank" rel="noopener">مسیریابی روی نقشه</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<div class="container">
  <div class="article-layout">
    <article>
      <div class="side-card" style="margin-bottom:26px">
        <h3>اطلاعات تماس و آدرس</h3>
        <div class="table-wrap" style="border:0">
          <table class="data">
            <tbody>
              <?php if (!empty($d['address'])): ?><tr><th style="width:30%">آدرس</th><td><?= U::esc($d['address']) ?></td></tr><?php endif; ?>
              <tr><th>تلفن</th><td dir="ltr"><a href="tel:<?= U::esc(U::faToEnDigits($d['phone'] ?? '')) ?>"><?= U::toFa($d['phone'] ?? '') ?></a></td></tr>
              <?php if (!empty($d['mobile'])): ?><tr><th>همراه</th><td dir="ltr"><?= U::toFa($d['mobile']) ?></td></tr><?php endif; ?>
              <?php if (!empty($d['email'])): ?><tr><th>ایمیل</th><td dir="ltr"><a href="mailto:<?= U::esc($d['email']) ?>"><?= U::esc($d['email']) ?></a></td></tr><?php endif; ?>
              <?php if (!empty($d['hours'])): ?><tr><th>ساعات کاری</th><td><?= U::esc($d['hours']) ?></td></tr><?php endif; ?>
              <?php if (!empty($d['manager'])): ?><tr><th>مدیر</th><td><?= U::esc($d['manager']) ?></td></tr><?php endif; ?>
              <?php if (!empty($d['code'])): ?><tr><th>کد عاملیت</th><td class="mono"><?= U::toFa($d['code']) ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (!empty($servicesList)): ?>
          <div class="dealer-services" style="margin-top:14px">
            <span class="small muted" style="margin-inline-end:6px">خدمات:</span>
            <?php foreach ($servicesList as $sv): ?><span class="chip chip-sm"><?= U::esc($sv) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <?php if (!empty($map['has'])): ?>
        <div class="map-card" style="margin-bottom:26px">
          <div class="map-card-head">
            <h3>موقعیت نمایندگی روی نقشه</h3>
            <div class="map-actions">
              <a class="btn btn-ghost btn-sm" href="<?= U::esc($map['directions']) ?>" target="_blank" rel="noopener">مسیریابی</a>
              <a class="btn btn-ghost btn-sm" href="<?= U::esc($map['link']) ?>" target="_blank" rel="noopener">نقشهٔ بزرگ</a>
            </div>
          </div>
          <iframe class="map-embed" src="<?= U::esc($map['embed']) ?>" title="نقشهٔ <?= U::esc($d['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      <?php endif; ?>

      <div class="section-head" style="margin-bottom:16px">
        <div>
          <span class="kicker">لیست قیمت</span>
          <h2 style="font-size:22px">قیمت محصولات برای این <?= $d['type'] === 'agency' ? 'عاملیت' : 'نمایندگی' ?></h2>
          <p><?= $priceList ? U::esc($priceList['title']) : 'لیست قیمت اختصاصی ثبت نشده است.' ?></p>
        </div>
        <?php if ($priceList): ?>
          <a class="more" href="/prices/<?= U::esc($priceList['slug']) ?>">مشاهده لیست کامل ←</a>
        <?php endif; ?>
      </div>

      <?php if ($priceList && !empty($items)): ?>
        <?php if (!empty($priceList['effective_from']) || !empty($priceList['effective_to'])): ?>
          <div class="alert alert-info" style="margin-bottom:16px">
            اعتبار لیست: <?= U::faDate($priceList['effective_from']) ?> تا <?= U::faDate($priceList['effective_to']) ?>
          </div>
        <?php endif; ?>
        <div class="table-wrap">
          <table class="data price-table">
            <thead>
              <tr>
                <th>محصول</th>
                <th>مدل / رنگ</th>
                <th>قیمت پایه (تومان)</th>
                <th>سهم عاملیت</th>
                <th>قیمت شما</th>
                <th>قیمت مصرف‌کننده</th>
                <th>تحویل</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td class="title-cell">
                    <?php if (!empty($it['product_slug'])): ?><a href="/products/<?= U::esc($it['product_slug']) ?>"><?= U::esc($it['product_name']) ?></a>
                    <?php else: ?><?= U::esc($it['label'] ?? '') ?><?php endif; ?>
                  </td>
                  <td class="small muted"><?= U::esc($it['model_year'] ?: '—') ?> · <?= U::esc($it['color'] ?: '—') ?></td>
                  <td class="num"><?= U::money($it['base_price'] ?? null) ?: '—' ?></td>
                  <td class="num" style="color:#147a3f"><?= U::money($it['dealer_discount'] ?? null) ?: '—' ?></td>
                  <td class="num" style="font-weight:800;color:var(--brand)"><?= U::money($it['final_price'] ?? null) ?: '—' ?></td>
                  <td class="num muted"><?= U::money($it['public_price'] ?? null) ?: '—' ?></td>
                  <td class="small"><?= U::esc($it['delivery'] ?: '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (!empty($priceList['notes'])): ?>
          <div class="alert alert-info" style="margin-top:14px"><span>ℹ️</span><span><?= U::esc($priceList['notes']) ?></span></div>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty-state" style="padding:40px 20px">
          <div class="icon">🧾</div>
          <p>برای این مرکز هنوز لیست قیمت منتشر نشده است. با بخش فروش تماس بگیرید.</p>
          <a href="/prices" class="btn btn-ghost btn-sm">مشاهده لیست‌های قیمت</a>
        </div>
      <?php endif; ?>

      <?php if (!empty($coverImg)): ?>
        <div class="article-cover" style="margin-top:26px"><img src="<?= U::esc($coverImg['url']) ?>" alt="<?= U::esc($coverImg['alt'] ?: $d['name']) ?>"></div>
      <?php endif; ?>
    </article>

    <aside>
      <div class="side-card" style="background:linear-gradient(150deg,var(--brand-dark),var(--brand));color:#fff;border:0">
        <h3 style="color:#fff;border-bottom-color:rgba(255,255,255,.2)">ارتباط مستقیم</h3>
        <p style="color:#d6e6f7;font-size:13.5px">برای استعلام موجودی و شرایط فروش، با این مرکز تماس بگیرید.</p>
        <a href="tel:<?= U::esc(U::faToEnDigits($d['phone'] ?? '')) ?>" class="btn btn-light" style="width:100%;margin-bottom:8px" dir="ltr">☎ <?= U::toFa($d['phone'] ?? '') ?></a>
        <?php if (!empty($d['email'])): ?><a href="mailto:<?= U::esc($d['email']) ?>" class="btn btn-light btn-sm" style="width:100%">ارسال ایمیل</a><?php endif; ?>
      </div>

      <?php if (!empty($siblings)): ?>
        <div class="side-card">
          <h3>سایر مراکز در <?= U::esc($d['city']) ?></h3>
          <ul class="side-list">
            <?php foreach ($siblings as $x): ?>
              <li>
                <a href="/dealers/<?= U::esc($x['slug']) ?>"><?= U::esc($x['name']) ?></a>
                <span class="date"><?= U::esc($typeLabels[$x['type']] ?? $x['type']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="side-card">
        <h3>شهرهای دیگر</h3>
        <ul class="side-list">
          <?php foreach ($nearby as $x): ?>
            <li><a href="/dealers/<?= U::esc($x['slug']) ?>"><?= U::esc($x['city']) ?> — <?= U::esc(U::truncate($x['name'], 40)) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <a href="/dealers" class="btn btn-ghost btn-sm" style="width:100%;margin-top:12px">همه نمایندگی‌ها</a>
      </div>
    </aside>
  </div>
</div>
