<?php
$labels = ['news' => 'اخبار', 'circular' => 'بخشنامه‌ها', 'page' => 'صفحات'];
$base = '/admin/posts?type=' . $type;
?>
<div class="page-head">
  <div>
    <h1><?= U::esc($labels[$type]) ?></h1>
    <div class="sub">مدیریت <?= U::esc($labels[$type]) ?> سایت کوشا خودرو — <?= U::toFa(count($rows)) ?> مورد</div>
  </div>
  <div class="actions">
    <a href="/admin/posts/new?type=<?= U::esc($type) ?>" class="btn btn-primary">+ <?= $type === 'circular' ? 'بخشنامه' : ($type === 'page' ? 'صفحه' : 'خبر') ?> جدید</a>
  </div>
</div>

<div class="panel">
  <form method="get" action="/admin/posts" style="padding:14px 16px;display:flex;gap:10px;flex-wrap:wrap">
    <input type="hidden" name="type" value="<?= U::esc($type) ?>">
    <input type="search" name="q" value="<?= U::esc($q) ?>" placeholder="جست‌وجوی عنوان یا اسلاگ" style="flex:1;min-width:220px">
    <button class="btn btn-ghost" type="submit">جست‌وجو</button>
    <a class="btn btn-ghost" href="<?= U::esc($base) ?>">پاک‌کردن</a>
  </form>
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead>
        <tr><th>عنوان</th><?php if ($type !== 'page'): ?><th>دسته</th><?php endif; ?>
          <th>وضعیت</th><?php if ($type === 'circular'): ?><th>شماره</th><th>تاریخ</th><?php else: ?><th>انتشار</th><?php endif; ?>
          <th>بازدید</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="title-cell">
            <a href="/admin/posts/<?= (int)$r['id'] ?>"><?= U::esc(U::truncate($r['title'], 70)) ?></a>
            <div class="muted" style="font-size:11px" dir="ltr">/<?= U::esc($r['slug']) ?></div>
          </td>
          <?php if ($type !== 'page'): ?><td><?= U::esc($r['cat_name'] ?: '—') ?></td><?php endif; ?>
          <td>
            <span class="status-pill <?= $r['status'] === 'published' ? 'status-done' : 'status-new' ?>">
              <?= $r['status'] === 'published' ? 'منتشرشده' : ($r['status'] === 'scheduled' ? 'زمان‌بندی' : 'پیش‌نویس') ?>
            </span>
          </td>
          <?php if ($type === 'circular'): ?>
            <td class="mono"><?= U::esc($r['doc_number'] ?: '—') ?></td>
            <td class="muted"><?= U::faDate($r['doc_date'] ?: $r['published_at']) ?></td>
          <?php else: ?>
            <td class="muted"><?= U::faDate($r['published_at']) ?></td>
          <?php endif; ?>
          <td class="muted"><?= U::toFa((int)$r['views']) ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="<?= U::esc(post_url($r)) ?>" target="_blank">نمایش</a>
            <a class="btn btn-ghost btn-sm" href="/admin/posts/<?= (int)$r['id'] ?>">ویرایش</a>
            <form method="post" action="/admin/posts/<?= (int)$r['id'] ?>/delete" style="display:inline" data-confirm="این مورد حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">موردی یافت نشد.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
