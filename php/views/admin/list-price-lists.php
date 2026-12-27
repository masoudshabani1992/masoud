<div class="page-head">
  <div>
    <h1>لیست قیمت</h1>
    <div class="sub"><?= U::toFa(count($rows)) ?> لیست قیمت — عمومی، شهری و اختصاصی نمایندگی</div>
  </div>
  <div class="actions"><a href="/admin/price-lists/new" class="btn btn-primary">+ لیست قیمت جدید</a></div>
</div>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>عنوان</th><th>دامنه</th><th>مخاطب</th><th>اقلام</th><th>وضعیت</th><th>بازنگری</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="title-cell">
            <a href="/admin/price-lists/<?= (int)$r['id'] ?>"><?= U::esc($r['title']) ?></a>
            <div class="muted" style="font-size:11px" dir="ltr">/prices/<?= U::esc($r['slug']) ?></div>
          </td>
          <td><?= U::esc($r['scope'] === 'general' ? 'سراسر کشور' : ($r['scope'] === 'city' ? 'شهر ' . $r['city'] : ($r['dealer_name'] ?: 'اختصاصی'))) ?></td>
          <td><?= U::esc(['dealer' => 'نمایندگی', 'agency' => 'عاملیت', 'public' => 'مصرف‌کننده'][$r['customer_type']] ?? $r['customer_type']) ?></td>
          <td class="muted"><?= U::toFa((int)$r['items_count']) ?></td>
          <td><span class="status-pill <?= $r['status'] === 'published' ? 'status-done' : 'status-new' ?>"><?= $r['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس' ?></span></td>
          <td class="muted"><?= U::faDate($r['updated_at']) ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="/prices/<?= U::esc($r['slug']) ?>" target="_blank">نمایش</a>
            <a class="btn btn-ghost btn-sm" href="/admin/price-lists/<?= (int)$r['id'] ?>">ویرایش</a>
            <form method="post" action="/admin/price-lists/<?= (int)$r['id'] ?>/delete" style="display:inline" data-confirm="لیست قیمت حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">لیست قیمتی ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
