<?php $e = is_array($edit) ? $edit : []; $v = fn($k, $d = '') => $e[$k] ?? $d; ?>
<div class="page-head">
  <div>
    <h1>اسلایدر صفحهٔ اصلی</h1>
    <div class="sub"><?= U::toFa(count($slides)) ?> اسلاید — ترتیب و فعال بودن هر اسلاید را کنترل کنید</div>
  </div>
</div>

<div class="split" style="grid-template-columns:minmax(0,1fr) 400px">
  <div class="panel">
    <div class="panel-head"><span>اسلایدها</span><a class="small" href="/admin/slides">اسلاید جدید</a></div>
    <div class="table-wrap" style="border:0">
      <table class="data">
        <thead><tr><th>عنوان</th><th>دکمه‌ها</th><th>ترتیب</th><th>وضعیت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($slides as $s): ?>
          <tr>
            <td class="title-cell">
              <a href="/admin/slides?edit=<?= (int)$s['id'] ?>"><?= U::esc($s['title']) ?></a>
              <div class="muted" style="font-size:11px"><?= U::esc($s['kicker'] ?: '—') ?></div>
            </td>
            <td class="muted" style="font-size:12px">
              <?= U::esc($s['btn1_label'] ?: '—') ?><?= $s['btn2_label'] ? ' / ' . U::esc($s['btn2_label']) : '' ?>
            </td>
            <td class="muted"><?= U::toFa((int)$s['sort']) ?></td>
            <td>
              <form method="post" action="/admin/slides/<?= (int)$s['id'] ?>/toggle" style="display:inline">
                <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
                <button class="status-pill <?= $s['active'] ? 'status-done' : 'status-new' ?>" type="submit" style="border:0;cursor:pointer">
                  <?= $s['active'] ? 'فعال' : 'غیرفعال' ?>
                </button>
              </form>
            </td>
            <td style="white-space:nowrap">
              <form method="post" action="/admin/slides/<?= (int)$s['id'] ?>/delete" style="display:inline" data-confirm="اسلاید حذف شود؟">
                <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
                <button class="btn btn-danger btn-sm" type="submit">حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$slides): ?><tr><td colspan="5" class="muted">اسلایدی ثبت نشده است؛ در این حالت هیرو پیش‌فرض نمایش داده می‌شود.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <form method="post" action="/admin/slides" class="panel">
    <div class="panel-head"><span><?= $edit ? 'ویرایش اسلاید #' . (int)$edit['id'] : 'افزودن اسلاید' ?></span></div>
    <div style="padding:18px">
      <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="field"><label>عنوان *</label><input name="title" required value="<?= U::esc($v('title')) ?>"></div>
      <div class="field"><label>برچسب بالای عنوان</label><input name="kicker" value="<?= U::esc($v('kicker')) ?>"></div>
      <div class="field"><label>زیرعنوان</label><textarea name="subtitle" rows="2"><?= U::esc($v('subtitle')) ?></textarea></div>
      <div class="field"><label>تصویر (شناسهٔ رسانه)</label><input name="image_id" dir="ltr" value="<?= U::esc($v('image_id')) ?>"></div>
      <div class="form-grid">
        <div class="field"><label>دکمهٔ اول</label><input name="btn1_label" value="<?= U::esc($v('btn1_label')) ?>"></div>
        <div class="field"><label>لینک دکمهٔ اول</label><input name="btn1_url" dir="ltr" value="<?= U::esc($v('btn1_url')) ?>"></div>
        <div class="field"><label>دکمهٔ دوم</label><input name="btn2_label" value="<?= U::esc($v('btn2_label')) ?>"></div>
        <div class="field"><label>لینک دکمهٔ دوم</label><input name="btn2_url" dir="ltr" value="<?= U::esc($v('btn2_url')) ?>"></div>
        <div class="field"><label>شدت لایهٔ تیره (۰–۹۰)</label><input name="overlay" dir="ltr" value="<?= U::esc($v('overlay', '55')) ?>"></div>
        <div class="field"><label>تراز متن</label>
          <select name="align">
            <option value="right" <?= $v('align', 'right') === 'right' ? 'selected' : '' ?>>راست</option>
            <option value="center" <?= $v('align') === 'center' ? 'selected' : '' ?>>وسط</option>
          </select>
        </div>
      </div>
      <div class="field"><label>ترتیب</label><input name="sort" dir="ltr" value="<?= U::esc($v('sort', '0')) ?>"></div>
      <label class="check"><input type="checkbox" name="active" value="1" <?= ($edit ? $v('active') : 1) ? 'checked' : '' ?>> فعال</label>
      <button class="btn btn-primary" type="submit" style="width:100%;margin-top:14px"><?= $edit ? 'به‌روزرسانی' : 'افزودن' ?></button>
    </div>
  </form>
</div>
