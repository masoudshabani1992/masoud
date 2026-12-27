<div class="page-head">
  <div>
    <h1>محصولات</h1>
    <div class="sub"><?= U::toFa(count($rows)) ?> محصول ثبت شده — ترتیب نمایش با فیلد «ترتیب» کنترل می‌شود</div>
  </div>
  <div class="actions"><a href="/admin/products/new" class="btn btn-primary">+ محصول جدید</a></div>
</div>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>تصویر</th><th>نام</th><th>مدل</th><th>قیمت</th><th>وضعیت</th><th>ترتیب</th><th>بازدید</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td style="width:64px">
            <?php if (!empty($r['cover_url'])): ?><img src="<?= U::esc($r['cover_url']) ?>" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:6px">
            <?php else: ?><span class="muted">—</span><?php endif; ?>
          </td>
          <td class="title-cell">
            <a href="/admin/products/<?= (int)$r['id'] ?>"><?= U::esc($r['name']) ?></a>
            <div class="muted" style="font-size:11px" dir="ltr">/<?= U::esc($r['slug']) ?></div>
          </td>
          <td><?= U::esc($r['model'] ?: '—') ?></td>
          <td><?= $r['price'] ? U::money($r['price']) . ' تومان' : '<span class="muted">استعلام</span>' ?></td>
          <td><span class="status-pill status-<?= $r['status'] === 'available' ? 'done' : 'new' ?>"><?= U::esc(status_label($r['status'])) ?></span></td>
          <td class="muted"><?= U::toFa((int)$r['sort']) ?></td>
          <td class="muted"><?= U::toFa((int)$r['views']) ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="/products/<?= U::esc($r['slug']) ?>" target="_blank">نمایش</a>
            <a class="btn btn-ghost btn-sm" href="/admin/products/<?= (int)$r['id'] ?>">ویرایش</a>
            <form method="post" action="/admin/products/<?= (int)$r['id'] ?>/delete" style="display:inline" data-confirm="محصول حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="muted">محصولی ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
