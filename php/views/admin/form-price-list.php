<?php
$src = is_array($row) ? $row : [];
$v = fn($k, $d = '') => $src[$k] ?? $d;
$rowsItems = is_array($items) ? $items : [];
$emptyRows = max(3, 0);
?>
<div class="page-head">
  <div>
    <h1><?= $row ? 'ویرایش لیست قیمت' : 'لیست قیمت جدید' ?></h1>
    <div class="sub"><?= $row ? 'آدرس عمومی: /prices/' . U::esc($row['slug']) : 'اقلام و قیمت‌ها را در جدول پایین وارد کنید' ?></div>
  </div>
  <div class="actions">
    <?php if ($row): ?><a class="btn btn-ghost" href="/prices/<?= U::esc($row['slug']) ?>" target="_blank">مشاهده ↗</a><?php endif; ?>
    <a href="/admin/price-lists" class="btn btn-ghost">بازگشت</a>
  </div>
</div>

<?php if (!empty($errMsg)): ?><div class="alert alert-error"><span>!</span><span><?= U::esc($errMsg) ?></span></div><?php endif; ?>

<form method="post" action="/admin/price-lists/save" id="plForm">
  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">

  <div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
    <div>
      <div class="panel">
        <div class="panel-head"><span>اطلاعات لیست</span></div>
        <div style="padding:18px">
          <div class="field"><label>عنوان *</label><input name="title" required value="<?= U::esc($v('title')) ?>"></div>
          <div class="field"><label>اسلاگ</label><input name="slug" dir="ltr" value="<?= U::esc($v('slug')) ?>"></div>
          <div class="form-grid">
            <div class="field"><label>دامنه</label>
              <select name="scope">
                <?php foreach (['general' => 'سراسر کشور', 'city' => 'یک شهر', 'dealer' => 'یک نمایندگی', 'agency' => 'یک عاملیت'] as $k => $lbl): ?>
                  <option value="<?= $k ?>" <?= ($v('scope', 'general') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>شهر</label><input name="city" value="<?= U::esc($v('city')) ?>"></div>
            <div class="field"><label>نمایندگی</label>
              <select name="dealer_id">
                <option value="">— ندارد —</option>
                <?php foreach ($dealersList as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= ((int)$v('dealer_id') === (int)$d['id']) ? 'selected' : '' ?>><?= U::esc($d['name'] . ' — ' . $d['city']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>مخاطب</label>
              <select name="customer_type">
                <?php foreach (['dealer' => 'نمایندگی', 'agency' => 'عاملیت', 'public' => 'مصرف‌کننده'] as $k => $lbl): ?>
                  <option value="<?= $k ?>" <?= ($v('customer_type', 'dealer') === $k) ? 'selected' : '' ?>><?= $lbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>معتبر از</label><input name="effective_from" dir="ltr" placeholder="YYYY-MM-DD" value="<?= U::esc(substr((string)$v('effective_from'), 0, 10)) ?>"></div>
            <div class="field"><label>معتبر تا</label><input name="effective_to" dir="ltr" placeholder="YYYY-MM-DD" value="<?= U::esc(substr((string)$v('effective_to'), 0, 10)) ?>"></div>
          </div>
          <div class="field"><label>توضیحات</label><textarea name="notes" rows="3"><?= U::esc($v('notes')) ?></textarea></div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <span>اقلام قیمت</span>
          <button type="button" class="btn btn-ghost btn-sm" onclick="addRow()">+ ردیف</button>
        </div>
        <div class="table-wrap" style="border:0">
          <table class="data" id="itemsTable">
            <thead>
              <tr><th>محصول</th><th>برچسب</th><th>مدل سال</th><th>قیمت پایه</th><th>سهم عاملیت</th><th>قیمت نهایی</th><th>مصرف‌کننده</th><th>موجودی</th><th>تحویل</th><th></th></tr>
            </thead>
            <tbody>
            <?php
            $renderRow = function ($it = null) use ($productsList) {
                $pid = (int)($it['product_id'] ?? 0);
                echo '<tr>';
                echo '<td><select name="item_product[]"><option value="">—</option>';
                foreach ($productsList as $p) {
                    echo '<option value="' . (int)$p['id'] . '"' . ($pid === (int)$p['id'] ? ' selected' : '') . '>' . U::esc($p['name']) . '</option>';
                }
                echo '</select></td>';
                $vals = ['item_label' => 'label', 'item_year' => 'model_year', 'item_color' => 'color'];
                echo '<td><input name="item_label[]" value="' . U::esc($it['label'] ?? '') . '" style="width:120px"></td>';
                echo '<td><input name="item_year[]" dir="ltr" value="' . U::esc($it['model_year'] ?? '') . '" style="width:80px"></td>';
                foreach (['item_base' => ['base_price', 140], 'item_discount' => ['dealer_discount', 110], 'item_final' => ['final_price', 140],
                          'item_public' => ['public_price', 140], 'item_stock' => ['stock', 70]] as $name => $meta) {
                    echo '<td><input name="' . $name . '[]" dir="ltr" value="' . U::esc($it[$meta[0]] ?? '') . '" style="width:' . $meta[1] . 'px"></td>';
                }
                echo '<td><input name="item_delivery[]" value="' . U::esc($it['delivery'] ?? '') . '" style="width:110px"></td>';
                echo '<td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'tr\').remove()">×</button></td>';
                echo '</tr>';
            };
            foreach ($rowsItems as $it) $renderRow($it);
            for ($i = 0; $i < 3; $i++) $renderRow(null);
            ?>
            </tbody>
          </table>
        </div>
        <div class="hint" style="padding:0 18px 18px">قیمت‌ها به تومان. تغییر «قیمت نهایی» به‌صورت خودکار در تاریخچهٔ قیمت ثبت می‌شود.</div>
      </div>
    </div>

    <div>
      <div class="panel">
        <div class="panel-head"><span>انتشار</span></div>
        <div style="padding:18px">
          <div class="field"><label>وضعیت</label>
            <select name="status">
              <option value="published" <?= $v('status', 'published') === 'published' ? 'selected' : '' ?>>منتشرشده</option>
              <option value="draft" <?= $v('status') === 'draft' ? 'selected' : '' ?>>پیش‌نویس</option>
            </select>
          </div>
          <div class="field"><label>پیوست PDF (شناسهٔ رسانه)</label><input name="attachment_id" dir="ltr" value="<?= U::esc($v('attachment_id')) ?>"></div>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:12px">ذخیرهٔ لیست و اقلام</button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><span>سئو</span></div>
        <div style="padding:18px">
          <div class="field"><label>عنوان سئو</label><input name="seo_title" value="<?= U::esc($v('seo_title')) ?>"></div>
          <div class="field"><label>توضیح متا</label><textarea name="seo_description" rows="2"><?= U::esc($v('seo_description')) ?></textarea></div>
        </div>
      </div>
    </div>
  </div>
</form>
<script>
  function addRow() {
    var tbody = document.querySelector('#itemsTable tbody');
    var tr = tbody.querySelector('tr').cloneNode(true);
    tr.querySelectorAll('input').forEach(function (i) { i.value = ''; });
    tr.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
    tbody.appendChild(tr);
  }
</script>
