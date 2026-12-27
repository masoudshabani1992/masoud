<div class="page-head">
  <div>
    <h1><?= U::esc($row['code']) ?></h1>
    <div class="sub"><?= U::esc($kind['label']) ?> · ثبت: <?= U::faDateTime($row['created_at']) ?> · آخرین تغییر: <?= U::faDateTime($row['updated_at']) ?></div>
  </div>
  <div class="actions">
    <a class="btn btn-ghost" href="/track?code=<?= U::esc(rawurlencode($row['code'])) ?>" target="_blank">صفحهٔ پیگیری ↗</a>
    <a class="btn btn-ghost" href="/admin/requests">بازگشت</a>
  </div>
</div>

<div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
  <div class="panel">
    <div class="panel-head"><span>اطلاعات درخواست</span></div>
    <div class="table-wrap" style="border:0">
      <table class="data">
        <tbody>
          <tr><th style="width:150px">نام</th><td><?= U::esc($row['name']) ?></td></tr>
          <tr><th>تلفن</th><td class="mono" dir="ltr"><?= U::esc($row['phone']) ?></td></tr>
          <?php if ($row['email']): ?><tr><th>ایمیل</th><td class="mono"><?= U::esc($row['email']) ?></td></tr><?php endif; ?>
          <?php if ($row['city']): ?><tr><th>شهر</th><td><?= U::esc($row['city']) ?></td></tr><?php endif; ?>
          <tr><th>خودرو</th><td><?= $product ? '<a href="/products/' . U::esc($product['slug']) . '" target="_blank">' . U::esc($product['name']) . '</a>' : '—' ?></td></tr>
          <tr><th>نمایندگی</th><td><?= $dealer ? U::esc($dealer['name'] . ' — ' . $dealer['city']) . ' · <span dir="ltr">' . U::esc($dealer['phone']) . '</span>' : '—' ?></td></tr>
          <?php foreach (['service_type' => 'نوع خدمت', 'part_name' => 'نام قطعه', 'part_number' => 'کد قطعه', 'quantity' => 'تعداد',
                          'vin' => 'شماره شاسی', 'plate' => 'پلاک', 'mileage' => 'کارکرد', 'preferred_date' => 'تاریخ پیشنهادی',
                          'time_slot' => 'بازهٔ زمانی', 'notes' => 'توضیحات مشتری'] as $f => $lbl): ?>
            <?php if (!empty($row[$f])): ?><tr><th><?= $lbl ?></th><td><?= U::esc($row[$f]) ?></td></tr><?php endif; ?>
          <?php endforeach; ?>
          <tr><th>منبع</th><td class="muted" dir="ltr"><?= U::esc($row['source'] ?: '—') ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <form method="post" action="/admin/requests/<?= (int)$row['id'] ?>/update" class="panel">
      <div class="panel-head"><span>مدیریت</span></div>
      <div style="padding:18px">
        <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
        <div class="field"><label>وضعیت</label>
          <select name="status">
            <?php foreach (REQ_STATUSES as $k => $st): ?>
              <option value="<?= $k ?>" <?= $row['status'] === $k ? 'selected' : '' ?>><?= U::esc($st['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>یادداشت داخلی</label><textarea name="admin_note" rows="4"><?= U::esc($row['admin_note']) ?></textarea></div>
        <button class="btn btn-primary" type="submit" style="width:100%">ذخیره</button>
        <a class="btn btn-ghost" href="tel:<?= U::esc($row['phone']) ?>" style="width:100%;margin-top:8px;text-align:center">تماس با مشتری</a>
      </div>
    </form>

    <div class="panel">
      <div class="panel-head"><span>اعلان‌ها</span></div>
      <div style="padding:12px 18px">
        <?php foreach ($logs as $l): ?>
          <div style="padding:8px 0;border-bottom:1px solid var(--line);font-size:12.5px">
            <b><?= U::esc($l['channel']) ?></b> · <?= U::esc($l['status']) ?>
            <div class="muted"><?= U::faDateTime($l['created_at']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$logs): ?><p class="muted" style="font-size:12.5px">اعلانی ارسال نشده است.</p><?php endif; ?>
      </div>
    </div>

    <form method="post" action="/admin/requests/<?= (int)$row['id'] ?>/delete" class="panel" data-confirm="درخواست حذف شود؟">
      <div style="padding:14px 18px">
        <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
        <button class="btn btn-danger" type="submit" style="width:100%">حذف درخواست</button>
      </div>
    </form>
  </div>
</div>
