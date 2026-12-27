<div class="page-head">
  <div>
    <h1>شبکه نمایندگی</h1>
    <div class="sub"><?= U::toFa(count($rows)) ?> نمایندگی و عاملیت — <?= U::toFa(count($cities)) ?> شهر</div>
  </div>
  <div class="actions"><a href="/admin/dealers/new" class="btn btn-primary">+ نمایندگی جدید</a></div>
</div>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>نام</th><th>نوع</th><th>شهر</th><th>تلفن</th><th>فعال</th><th>ترتیب</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="title-cell">
            <a href="/admin/dealers/<?= (int)$r['id'] ?>"><?= U::esc($r['name']) ?></a>
            <div class="muted" style="font-size:11px"><?= U::esc($r['address'] ? U::truncate($r['address'], 50) : '—') ?></div>
          </td>
          <td><?= U::esc(['dealer' => 'نمایندگی فروش', 'agency' => 'عاملیت خدمات', 'both' => 'نمایندگی و عاملیت'][$r['type']] ?? $r['type']) ?></td>
          <td><?= U::esc($r['city']) ?></td>
          <td class="mono" dir="ltr"><?= U::esc($r['phone']) ?></td>
          <td><span class="status-pill <?= $r['active'] ? 'status-done' : 'status-new' ?>"><?= $r['active'] ? 'فعال' : 'غیرفعال' ?></span></td>
          <td class="muted"><?= U::toFa((int)$r['sort']) ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="/dealers/<?= U::esc(rawurlencode($r['slug'])) ?>" target="_blank">نمایش</a>
            <a class="btn btn-ghost btn-sm" href="/admin/dealers/<?= (int)$r['id'] ?>">ویرایش</a>
            <form method="post" action="/admin/dealers/<?= (int)$r['id'] ?>/delete" style="display:inline" data-confirm="نمایندگی حذف شود؟">
              <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
              <button class="btn btn-danger btn-sm" type="submit">حذف</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="muted">نمایندگی‌ای ثبت نشده است.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
