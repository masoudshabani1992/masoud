<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span><span>نمایندگی‌ها و عاملیت‌ها</span>
    </nav>
    <h1 style="font-size:32px;margin:0 0 8px">شبکه نمایندگی‌ها و عاملیت‌ها</h1>
    <p class="muted" style="margin:0">
      <?= U::toFa($allCount) ?> نمایندگی فروش و عاملیت خدمات پس از فروش در <?= U::toFa(count($cities)) ?> شهر
      — با آدرس، تلفن و لیست قیمت اختصاصی هر مرکز
    </p>
  </div>
</section>

<div class="container">
  <div style="padding:34px 0 72px">
    <div class="filters">
      <a class="chip <?= empty($city) ? 'active' : '' ?>" href="/dealers<?= $type ? '?type=' . urlencode($type) : '' ?>">همه شهرها</a>
      <?php foreach ($cities as $c): ?>
        <a class="chip <?= $city === $c['city'] ? 'active' : '' ?>" href="/dealers?city=<?= urlencode($c['city']) ?><?= $type ? '&type=' . urlencode($type) : '' ?>">
          <?= U::esc($c['city']) ?> <span style="opacity:.65;font-size:11px">(<?= U::toFa($c['c']) ?>)</span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="filters" style="margin-top:-12px">
      <a class="chip <?= empty($type) ? 'active' : '' ?>" href="/dealers<?= $city ? '?city=' . urlencode($city) : '' ?>">همه انواع</a>
      <a class="chip <?= $type === 'dealer' ? 'active' : '' ?>" href="/dealers?type=dealer<?= $city ? '&city=' . urlencode($city) : '' ?>">فقط نمایندگی فروش</a>
      <a class="chip <?= $type === 'agency' ? 'active' : '' ?>" href="/dealers?type=agency<?= $city ? '&city=' . urlencode($city) : '' ?>">فقط عاملیت خدمات</a>
      <form class="search-box" method="get" action="/dealers">
        <?php if ($city): ?><input type="hidden" name="city" value="<?= U::esc($city) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= U::esc($q) ?>" placeholder="جست‌وجوی نام یا آدرس...">
      </form>
    </div>

    <?php if (empty($rows)): ?>
      <div class="empty-state">
        <div class="icon">📍</div>
        <h2>نمایندگی‌ای یافت نشد</h2>
        <p>فیلترها را تغییر دهید یا شهر دیگری را انتخاب کنید.</p>
        <a href="/dealers" class="btn btn-ghost">مشاهده همه</a>
      </div>
    <?php else: ?>
      <?php foreach ($grouped as $cityName => $list): ?>
        <div style="margin-bottom:36px">
          <div class="section-head" style="margin-bottom:18px">
            <h2 style="font-size:20px;padding-top:10px">نمایندگی‌ها و عاملیت‌ها در <?= U::esc($cityName) ?></h2>
            <a class="more" href="/prices">لیست قیمت شهرها ←</a>
          </div>
          <div class="grid grid-2">
            <?php foreach ($list as $d): ?>
              <div class="dealer-card">
                <div class="dealer-head">
                  <div>
                    <span class="badge badge-type"><?= U::esc($typeLabels[$d['type']] ?? $d['type']) ?></span>
                    <h3><a href="/dealers/<?= U::esc($d['slug']) ?>"><?= U::esc($d['name']) ?></a></h3>
                    <?php if (!empty($d['code'])): ?><span class="dealer-code">کد: <?= U::toFa($d['code']) ?></span><?php endif; ?>
                  </div>
                </div>
                <ul class="dealer-rows">
                  <li><span>📍</span><span><?= U::esc($d['address'] ?: '—') ?></span></li>
                  <li><span>☎</span><span dir="ltr"><a href="tel:<?= U::esc(U::faToEnDigits($d['phone'] ?? '')) ?>"><?= U::toFa($d['phone'] ?? '') ?></a></span></li>
                  <?php if (!empty($d['hours'])): ?><li><span>🕒</span><span><?= U::esc($d['hours']) ?></span></li><?php endif; ?>
                  <?php if (!empty($d['manager'])): ?><li><span>👤</span><span>مدیر: <?= U::esc($d['manager']) ?></span></li><?php endif; ?>
                </ul>
                <div class="dealer-services">
                  <?php foreach (($d['servicesList'] ?? []) as $sv): ?><span class="chip chip-sm"><?= U::esc($sv) ?></span><?php endforeach; ?>
                </div>
                <div class="dealer-foot">
                  <a href="/dealers/<?= U::esc($d['slug']) ?>" class="btn btn-ghost btn-sm">جزئیات و لیست قیمت</a>
                  <?php if (!empty($d['map_url'])): ?><a href="<?= U::esc($d['map_url']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">مسیریابی</a><?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="cta-band" style="margin-top:20px">
      <div>
        <h2>درخواست نمایندگی در شهر شما</h2>
        <p>اگر شهر شما در این فهرست نیست، فرم درخواست عاملیت را تکمیل کنید تا کارشناسان ما با شما تماس بگیرند.</p>
      </div>
      <a href="/contact" class="btn btn-light">درخواست عاملیت</a>
    </div>
  </div>
</div>
