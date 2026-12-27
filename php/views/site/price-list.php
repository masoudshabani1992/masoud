<section class="article-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه">
      <a href="/">خانه</a><span>/</span><a href="/prices">لیست قیمت</a><span>/</span>
      <span><?= U::esc(U::truncate($pl['title'], 50)) ?></span>
    </nav>
    <h1 style="font-size:29px;margin:0 0 10px"><?= U::esc($pl['title']) ?></h1>
    <div class="article-info" style="border:0;padding:0;margin:0">
      <span class="badge badge-type"><?= U::esc($scopeLabel) ?></span>
      <?php if (!empty($pl['dealer_name'])): ?><span>🏢 <a href="/dealers/<?= U::esc($pl['dealer_slug']) ?>"><?= U::esc($pl['dealer_name']) ?></a></span><?php endif; ?>
      <?php if (!empty($pl['effective_from']) || !empty($pl['effective_to'])): ?>
        <span>🗓 اعتبار: <?= U::faDate($pl['effective_from']) ?> تا <?= U::faDate($pl['effective_to']) ?></span>
      <?php endif; ?>
      <span>👥 <?= ($pl['customer_type'] ?? '') === 'public' ? 'مشتری نهایی' : 'عاملیت / نمایندگی' ?></span>
      <span>📦 <?= U::toFa(count($items)) ?> محصول</span>
    </div>
  </div>
</section>

<div class="container">
  <div class="article-layout">
    <article>
      <div class="table-wrap">
        <table class="data price-table">
          <thead>
            <tr>
              <th>#</th><th>محصول</th><th>مدل / رنگ</th><th>قیمت پایه</th><th>سهم عاملیت</th>
              <th>قیمت شما</th><th>مصرف‌کننده</th><th>موجودی</th><th>تحویل</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $idx => $it): ?>
              <tr>
                <td class="small muted"><?= U::toFa($idx + 1) ?></td>
                <td class="title-cell">
                  <?php if (!empty($it['product_slug'])): ?><a href="/products/<?= U::esc($it['product_slug']) ?>"><?= U::esc($it['product_name']) ?></a>
                  <?php else: ?><?= U::esc($it['label'] ?? '') ?><?php endif; ?>
                  <?php if (!empty($it['note'])): ?><span class="slug"><?= U::esc($it['note']) ?></span><?php endif; ?>
                </td>
                <td class="small muted"><?= U::esc($it['model_year'] ?: '—') ?><br><?= U::esc($it['color'] ?: '—') ?></td>
                <td class="num"><?= U::money($it['base_price'] ?? null) ?: '—' ?></td>
                <td class="num" style="color:#147a3f"><?= U::money($it['dealer_discount'] ?? null) ?: '—' ?></td>
                <td class="num" style="font-weight:800;color:var(--brand);font-size:15px"><?= U::money($it['final_price'] ?? null) ?: '—' ?></td>
                <td class="num muted"><?= U::money($it['public_price'] ?? null) ?: '—' ?></td>
                <td class="small"><?= !empty($it['stock']) ? U::toFa($it['stock']) : '—' ?></td>
                <td class="small"><?= U::esc($it['delivery'] ?: '—') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
              <tr><td colspan="9" class="muted small" style="text-align:center;padding:24px">قلمی برای این لیست ثبت نشده است.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="small muted" style="margin-top:10px">
        همه قیمت‌ها به <b>تومان</b> است. قیمت‌ها بدون احتساب عوارض شماره‌گذاری و بیمه اعلام شده‌اند.
      </div>

      <?php if (!empty($pl['notes'])): ?>
        <div class="alert alert-info" style="margin-top:18px"><span>ℹ️</span><span><?= U::esc($pl['notes']) ?></span></div>
      <?php endif; ?>

      <?php if (!empty($attachment)): ?>
        <div style="margin-top:18px;border:1px solid var(--line);border-radius:12px;padding:16px 20px;background:#f8fbff;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
          <span style="font-size:24px">📎</span>
          <div style="flex:1">
            <b style="display:block;font-size:14px">فایل ابلاغیه قیمت</b>
            <small class="muted"><?= U::esc($attachment['original_name'] ?: $attachment['filename']) ?></small>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= U::esc($attachment['url']) ?>" download>دانلود PDF</a>
        </div>
      <?php endif; ?>

      <?php if (!empty($history)): ?>
        <div class="side-card" style="margin-top:22px">
          <h3>سابقه تغییر قیمت</h3>
          <div class="table-wrap" style="border:0">
            <table class="data">
              <thead><tr><th>محصول</th><th>قیمت قبلی</th><th>قیمت جدید</th><th>تاریخ</th></tr></thead>
              <tbody>
                <?php foreach ($history as $h): ?>
                  <tr>
                    <td class="small"><?= U::esc($h['label'] ?: '—') ?></td>
                    <td class="num muted small"><?= U::money($h['old_price'] ?? null) ?: '—' ?></td>
                    <td class="num small"><?= U::money($h['new_price'] ?? null) ?: '—' ?></td>
                    <td class="small muted nowrap"><?= U::faDate($h['changed_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </article>

    <aside>
      <div class="side-card">
        <h3>خلاصه لیست</h3>
        <ul class="side-list">
          <li><b>دامنه اعمال:</b> <?= U::esc($scopeLabel) ?></li>
          <?php if (!empty($pl['city'])): ?><li><b>شهر:</b> <?= U::esc($pl['city']) ?></li><?php endif; ?>
          <li><b>مخاطب:</b> <?= ($pl['customer_type'] ?? '') === 'public' ? 'مشتری نهایی' : 'عاملیت / نمایندگی' ?></li>
          <li><b>تعداد اقلام:</b> <?= U::toFa(count($items)) ?></li>
          <li><b>آخرین بروزرسانی:</b> <?= U::faDate($pl['updated_at'] ?? '') ?></li>
        </ul>
        <div class="share" style="margin-top:14px">
          <button type="button" onclick="window.print()">چاپ لیست</button>
          <button type="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(location.href).then(()=>this.textContent='کپی شد')">کپی لینک</button>
        </div>
      </div>

      <?php if (!empty($otherLists)): ?>
        <div class="side-card">
          <h3>سایر لیست‌های قیمت</h3>
          <ul class="side-list">
            <?php foreach ($otherLists as $l): ?>
              <li>
                <a href="/prices/<?= U::esc($l['slug']) ?>"><?= U::esc(U::truncate($l['title'], 52)) ?></a>
                <span class="date"><?= $l['scope'] === 'city' ? 'شهری — ' . U::esc($l['city']) : ($l['scope'] === 'general' ? 'سراسری' : 'اختصاصی') ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="side-card" style="background:linear-gradient(150deg,var(--brand-dark),var(--brand));color:#fff;border:0">
        <h3 style="color:#fff;border-bottom-color:rgba(255,255,255,.2)">استعلام و سفارش</h3>
        <p style="color:#d6e6f7;font-size:13.5px">برای تخصیص خودرو و صدور پیش‌فاکتور با واحد فروش شبکه تماس بگیرید.</p>
        <a href="tel:<?= U::esc(U::faToEnDigits($s['sales_phone'] ?: ($s['phone'] ?? ''))) ?>" class="btn btn-light" style="width:100%"><?= U::toFa($s['sales_phone'] ?: ($s['phone'] ?? '')) ?></a>
      </div>
    </aside>
  </div>
</div>
