<div class="page-head">
  <div>
    <h1>کاربران</h1>
    <div class="sub">دسترسی به پنل مدیریت</div>
  </div>
</div>

<div class="split" style="grid-template-columns:minmax(0,1fr) 360px">
  <div class="panel">
    <div class="panel-head"><span>کاربران</span></div>
    <div class="table-wrap" style="border:0">
      <table class="data">
        <thead><tr><th>نام</th><th>ایمیل</th><th>نقش</th><th>آخرین ورود</th><th>وضعیت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= U::esc($r['name']) ?></td>
            <td class="mono" dir="ltr"><?= U::esc($r['email']) ?></td>
            <td><?= $r['role'] === 'admin' ? 'مدیر کل' : 'ویرایشگر' ?></td>
            <td class="muted"><?= $r['last_login_at'] ? U::faDateTime($r['last_login_at']) : '—' ?></td>
            <td><span class="status-pill <?= $r['active'] ? 'status-done' : 'status-new' ?>"><?= $r['active'] ? 'فعال' : 'غیرفعال' ?></span></td>
            <td>
              <?php if ((int)$r['id'] !== (int)$admin['id']): ?>
                <form method="post" action="/admin/users/<?= (int)$r['id'] ?>/toggle" style="margin:0">
                  <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
                  <button class="btn btn-ghost btn-sm" type="submit"><?= $r['active'] ? 'غیرفعال کن' : 'فعال کن' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <form method="post" action="/admin/users" class="panel">
    <div class="panel-head"><span>کاربر جدید</span></div>
    <div style="padding:18px">
      <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
      <div class="field"><label>نام</label><input name="name"></div>
      <div class="field"><label>ایمیل *</label><input type="email" name="email" dir="ltr" required></div>
      <div class="field"><label>رمز عبور * (حداقل ۸ نویسه)</label><input type="password" name="password" dir="ltr" minlength="8" required autocomplete="new-password"></div>
      <div class="field"><label>نقش</label>
        <select name="role"><option value="editor">ویرایشگر</option><option value="admin">مدیر کل</option></select>
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%">افزودن کاربر</button>
    </div>
  </form>
</div>
