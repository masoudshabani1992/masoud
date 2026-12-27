<div class="page-head">
  <div>
    <h1>استعلام‌های خرید</h1>
    <div class="sub">پیام‌های فرم محصول و صفحهٔ تماس — <?= U::toFa(count($rows)) ?> مورد</div>
  </div>
</div>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>نام</th><th>تلفن</th><th>شهر</th><th>محصول</th><th>پیام</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= U::esc($r['name']) ?></td>
          <td class="mono" dir="ltr"><?= U::esc($r['phone']) ?></td>
          <td class="muted"><?= U::esc($r['city'] ?: '—') ?></td>
          <td><?= U::esc($r['product_name'] ?: '—') ?></td>
          <td class="muted" style="max-width:320px"><?= U::esc(U::truncate($r['message'] ?? '', 90)) ?></td>
          <td><span class="status-pill <?= $r['status'] === 'done' ? 'status-done' : 'status-new' ?>"><?= $r['status'] === 'done' ? 'بررسی‌شده' : 'جدید' ?></span></td>
          <td class="muted"><?= U::faDate($r['created_at']) ?></td>
          <td style="white-space:nowrap">
            <form method="post" action="/admin/inquiries/<?= (int)$r['id'] ?>/done" style="display:inline">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-ghost btn-sm" type="submit"><?= $r['status'] === 'done' ? 'برگشت به جدید' : 'بررسی شد' ?></button>
            </form>
            <form method="post" action="/admin/inquiries/<?= (int)$r['id'] ?>/delete" style="display:inline" data-confirm="حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="muted">استعلامی ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
