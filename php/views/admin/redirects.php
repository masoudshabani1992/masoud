<div class="page-head">
  <div>
    <h1>ریدایرکت‌ها</h1>
    <div class="sub">آدرس‌های قدیمی به آدرس‌های جدید با کد ۳۰۱ — <?= U::toFa(count($rows)) ?> مورد</div>
  </div>
</div>

<form method="post" action="/admin/redirects" class="panel">
  <div class="panel-head"><span>افزودن ریدایرکت</span></div>
  <div style="padding:18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
    <div class="field" style="flex:1;min-width:220px;margin:0"><label>از (مسیر قدیمی)</label><input name="from_path" dir="ltr" placeholder="/old-page" required></div>
    <div class="field" style="flex:1;min-width:220px;margin:0"><label>به (مسیر جدید)</label><input name="to_path" dir="ltr" placeholder="/news/new-slug" required></div>
    <button class="btn btn-primary" type="submit">ذخیره</button>
  </div>
</form>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>از</th><th>به</th><th>کد</th><th>بازدید</th><th>تاریخ</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="mono" dir="ltr"><?= U::esc($r['from_path']) ?></td>
          <td class="mono" dir="ltr"><?= U::esc($r['to_path']) ?></td>
          <td><?= (int)$r['code'] ?></td>
          <td class="muted"><?= U::toFa((int)$r['hits']) ?></td>
          <td class="muted"><?= U::faDate($r['created_at']) ?></td>
          <td>
            <form method="post" action="/admin/redirects/<?= (int)$r['id'] ?>/delete" style="margin:0" data-confirm="حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted">ریدایرکتی ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
