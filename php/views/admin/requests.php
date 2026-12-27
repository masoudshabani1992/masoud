<div class="page-head">
  <div>
    <h1>درخواست‌های آنلاین</h1>
    <div class="sub">نوبت سرویس، تست رانندگی و استعلام قطعه — <?= U::toFa(count($rows)) ?> مورد</div>
  </div>
  <div class="actions">
    <a class="btn btn-ghost" href="/admin/requests">همه</a>
    <?php foreach (REQ_STATUSES as $k => $st): ?>
      <a class="btn btn-ghost btn-sm" href="/admin/requests?status=<?= $k ?>"><?= U::esc($st['label']) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <div class="table-wrap" style="border:0">
    <table class="data">
      <thead><tr><th>کد</th><th>نوع</th><th>نام</th><th>تلفن</th><th>خودرو</th><th>نمایندگی</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="mono"><a href="/admin/requests/<?= (int)$r['id'] ?>"><?= U::esc($r['code']) ?></a></td>
          <td><?= U::esc(req_kind($r['kind'])['label']) ?></td>
          <td><?= U::esc($r['name']) ?></td>
          <td class="mono" dir="ltr"><?= U::esc($r['phone']) ?></td>
          <td class="muted"><?= U::esc($r['product_name'] ?: '—') ?></td>
          <td class="muted"><?= U::esc($r['dealer_name'] ?: '—') ?></td>
          <td><span class="status-pill status-<?= U::esc($r['status']) ?>"><?= U::esc(req_status($r['status'])['label']) ?></span></td>
          <td class="muted"><?= U::faDate($r['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8" class="muted">درخواستی با این فیلتر وجود ندارد.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
