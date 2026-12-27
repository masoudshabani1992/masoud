<div class="page-head">
  <div>
    <h1>داشبورد</h1>
    <div class="sub">خلاصه وضعیت محتوا و سایت کوشا خودرو</div>
  </div>
  <div class="actions">
    <a href="/admin/posts/new?type=news" class="btn btn-primary">+ خبر جدید</a>
    <a href="/admin/posts/new?type=circular" class="btn btn-ghost">+ بخشنامه</a>
    <a href="/admin/products/new" class="btn btn-ghost">+ محصول</a>
    <a href="/admin/price-lists/new" class="btn btn-ghost">+ لیست قیمت</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat"><div class="ico">📰</div><div><b><?= U::toFa($counts['posts']) ?></b><span>خبر</span></div></div>
  <div class="stat a"><div class="ico">📋</div><div><b><?= U::toFa($counts['circulars']) ?></b><span>بخشنامه</span></div></div>
  <div class="stat b"><div class="ico">🚗</div><div><b><?= U::toFa($counts['products']) ?></b><span>محصول</span></div></div>
  <div class="stat c"><div class="ico">✉</div><div><b><?= U::toFa($counts['inquiries_new']) ?></b><span>استعلام جدید</span></div></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(4,1fr)">
  <div class="stat"><div class="ico">📄</div><div><b><?= U::toFa($counts['pages']) ?></b><span>صفحه</span></div></div>
  <div class="stat"><div class="ico">📍</div><div><b><?= U::toFa($counts['dealers']) ?></b><span>نمایندگی فعال</span></div></div>
  <div class="stat"><div class="ico">📥</div><div><b><?= U::toFa($counts['requests_new']) ?></b><span>درخواست جدید</span></div></div>
  <div class="stat"><div class="ico">🖼</div><div><b><?= U::toFa($counts['media']) ?></b><span>فایل رسانه</span></div></div>
</div>

<div class="split" style="grid-template-columns:minmax(0,1fr) 380px">
  <div class="panel">
    <div class="panel-head"><span>آخرین درخواست‌های آنلاین</span><a href="/admin/requests" class="small">همه ↗</a></div>
    <div class="table-wrap" style="border:0">
      <table class="data">
        <thead><tr><th>کد</th><th>نوع</th><th>نام</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
          <tr>
            <td class="mono"><a href="/admin/requests/<?= (int)$r['id'] ?>"><?= U::esc($r['code']) ?></a></td>
            <td><?= U::esc(req_kind($r['kind'])['label']) ?></td>
            <td><?= U::esc($r['name']) ?></td>
            <td><span class="status-pill status-<?= U::esc($r['status']) ?>"><?= U::esc(req_status($r['status'])['label']) ?></span></td>
            <td class="muted"><?= U::faDate($r['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$requests): ?><tr><td colspan="5" class="muted">درخواستی ثبت نشده است.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <div class="panel">
      <div class="panel-head"><span>پربازدیدترین محتوا</span></div>
      <div style="padding:8px 16px 16px">
        <?php foreach ($topPosts as $tp): ?>
          <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)">
            <span style="font-size:13px"><?= U::esc(U::truncate($tp['title'], 46)) ?></span>
            <small class="muted"><?= U::toFa((int)$tp['views']) ?> 👁</small>
          </div>
        <?php endforeach; ?>
        <?php if (!$topPosts): ?><p class="muted">هنوز بازدیدی ثبت نشده است.</p><?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><span>آخرین اعلان‌ها</span></div>
      <div style="padding:8px 16px 16px">
        <?php foreach ($logs as $l): ?>
          <div style="padding:8px 0;border-bottom:1px solid var(--line);font-size:12.5px">
            <b><?= U::esc($l['subject'] ?: $l['channel']) ?></b>
            <div class="muted"><?= U::esc($l['channel']) ?> · <?= U::esc($l['status']) ?> · <?= U::faDate($l['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$logs): ?><p class="muted">اعلانی ثبت نشده است.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>
