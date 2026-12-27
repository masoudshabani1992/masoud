<section class="req-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="مسیر صفحه"><a href="/">خانه</a><span>/</span><span>پیگیری درخواست</span></nav>
    <div class="req-hero-grid">
      <div>
        <span class="kicker">خدمات آنلاین</span>
        <h1>پیگیری درخواست</h1>
        <p>کد پیگیری خود را وارد کنید تا وضعیت درخواست نوبت سرویس، تست رانندگی یا قطعهٔ یدکی را ببینید.</p>
      </div>
      <ol class="req-steps">
        <li><b>۱</b><span>کد را وارد کنید</span></li>
        <li><b>۲</b><span>وضعیت را ببینید</span></li>
        <li><b>۳</b><span>در صورت نیاز تماس بگیرید</span></li>
      </ol>
    </div>
  </div>
</section>

<div class="container req-wrap">
  <div class="req-layout">
    <div class="req-main">
      <div class="side-card req-card">
        <h3>کد پیگیری</h3>
        <form method="get" action="/track" class="track-form">
          <div class="field" style="flex:1;margin:0">
            <label for="tk-code" class="sr-only">کد پیگیری</label>
            <input id="tk-code" type="text" name="code" value="<?= U::esc($code) ?>" dir="ltr" placeholder="SRV-8K3M9Q2" autocomplete="off" class="mono">
            <div class="hint">کد در پایان ثبت درخواست به شما نمایش داده شده است (با حروف SRV، TDR یا PRT شروع می‌شود).</div>
          </div>
          <button class="btn btn-primary" type="submit">پیگیری</button>
        </form>
      </div>

      <?php if (!empty($notFound)): ?>
        <div class="alert alert-error">
          درخواستی با کد <b class="mono"><?= U::esc($code) ?></b> پیدا نشد. کد را دقیقاً همان‌طور که نمایش داده شد وارد کنید یا با
          <a href="tel:<?= U::esc(U::faToEnDigits($s['support_phone'] ?: ($s['phone'] ?? ''))) ?>">۰۲۱-۴۹۹۷۰۰۰۰</a> تماس بگیرید.
        </div>
      <?php endif; ?>

      <?php if (!empty($rec)): ?>
        <div class="side-card track-card">
          <div class="track-head">
            <div>
              <span class="kicker"><?= U::esc($kind['label'] ?? $rec['kind']) ?></span>
              <h2 class="mono" style="margin:6px 0 0;font-size:22px"><?= U::esc($rec['code']) ?></h2>
            </div>
            <span class="status-pill status-<?= U::esc($status['tone']) ?>"><?= U::esc($status['label']) ?></span>
          </div>

          <?php if ($rec['status'] === 'canceled'): ?>
            <div class="alert alert-error" style="margin-top:18px">این درخواست لغو شده است. برای ثبت درخواست جدید
              <a href="<?= U::esc($kind['path'] ?? '/contact') ?>">اینجا</a> کلیک کنید.</div>
          <?php else: ?>
            <ol class="timeline">
              <?php foreach ([['ثبت درخواست', 1], ['تماس کارشناس', 2], ['زمان‌بندی', 3], ['انجام شد', 4]] as $st): ?>
                <li class="<?= $status['step'] >= $st[1] ? ($status['step'] === $st[1] ? 'is-active' : 'is-done') : '' ?>">
                  <span class="dot"></span><b><?= U::esc($st[0]) ?></b>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>

          <dl class="track-info">
            <div><dt>نام</dt><dd><?= U::esc($rec['name']) ?></dd></div>
            <div><dt>تلفن</dt><dd class="mono" dir="ltr"><?= U::toFa($rec['phone']) ?></dd></div>
            <?php if (!empty($rec['product_name'])): ?><div><dt>خودرو</dt><dd><?= U::esc($rec['product_name']) ?></dd></div><?php endif; ?>
            <?php if (!empty($rec['dealer_name'])): ?><div><dt>نمایندگی</dt><dd><?= U::esc($rec['dealer_name']) ?><?php if (!empty($rec['dealer_city'])): ?> — <?= U::esc($rec['dealer_city']) ?><?php endif; ?></dd></div><?php endif; ?>
            <?php if (!empty($rec['service_type'])): ?><div><dt>نوع خدمت</dt><dd><?= U::esc($rec['service_type']) ?></dd></div><?php endif; ?>
            <?php if (!empty($rec['part_name'])): ?><div><dt>قطعه</dt><dd><?= U::esc($rec['part_name']) ?></dd></div><?php endif; ?>
            <?php if (!empty($rec['preferred_date'])): ?><div><dt>تاریخ پیشنهادی</dt><dd><?= U::toFa($rec['preferred_date']) ?></dd></div><?php endif; ?>
            <?php if (!empty($rec['time_slot'])): ?><div><dt>بازهٔ زمانی</dt><dd><?= U::esc($rec['time_slot']) ?></dd></div><?php endif; ?>
            <div><dt>تاریخ ثبت</dt><dd><?= U::faDate($rec['created_at']) ?></dd></div>
          </dl>

          <?php if (!empty($rec['admin_note'])): ?>
            <div class="alert alert-info" style="margin-top:18px"><b>پیام کارشناس:</b> <?= U::esc($rec['admin_note']) ?></div>
          <?php endif; ?>

          <div class="req-success-actions" style="margin-top:20px">
            <a class="btn btn-primary" href="tel:<?= U::esc(U::faToEnDigits($rec['dealer_phone'] ?: ($s['support_phone'] ?: ($s['phone'] ?? '')))) ?>" dir="ltr">☎ تماس با نمایندگی</a>
            <a class="btn btn-ghost" href="<?= U::esc($kind['path'] ?? '/contact') ?>">ثبت درخواست جدید</a>
          </div>
        </div>
      <?php elseif (empty($notFound)): ?>
        <div class="side-card">
          <h3>درخواستی ثبت کردید؟</h3>
          <p class="small muted">کد پیگیری در صفحهٔ تأیید نمایش داده می‌شود و با حروف <b class="mono">SRV</b> (نوبت سرویس)، <b class="mono">TDR</b> (تست رانندگی) یا <b class="mono">PRT</b> (قطعه) شروع می‌شود.</p>
          <div class="req-links">
            <a href="/service">نوبت سرویس دوره‌ای</a>
            <a href="/test-drive">تست رانندگی</a>
            <a href="/parts">قطعهٔ یدکی</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <aside class="req-aside">
      <div class="side-card">
        <h3>نیاز به کمک دارید؟</h3>
        <p class="small muted">اگر کد پیگیری را گم کردید، با ذکر نام و شمارهٔ تماس با ما در ارتباط باشید.</p>
        <a class="btn btn-ghost" style="width:100%" href="tel:<?= U::esc(U::faToEnDigits($s['support_phone'] ?: ($s['phone'] ?? ''))) ?>" dir="ltr">☎ <?= U::toFa($s['support_phone'] ?: ($s['phone'] ?? '')) ?></a>
        <p class="small" style="margin:12px 0 0"><a href="/contact">ارسال پیام در فرم تماس ←</a></p>
      </div>
      <div class="side-card">
        <h3>خدمات آنلاین</h3>
        <ul class="req-list">
          <li><a href="/service">نوبت سرویس دوره‌ای</a></li>
          <li><a href="/test-drive">درخواست تست رانندگی</a></li>
          <li><a href="/parts">درخواست قطعهٔ یدکی</a></li>
        </ul>
      </div>
    </aside>
  </div>
</div>
