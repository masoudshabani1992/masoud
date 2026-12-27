<div class="login-wrap" style="max-width:420px;margin:8vh auto">
  <div class="panel">
    <div class="panel-head"><span>ورود به پنل مدیریت</span></div>
    <div style="padding:24px">
      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><span>!</span><span><?= U::esc($error) ?></span></div>
      <?php endif; ?>
      <form method="post" action="/admin/login">
        <input type="hidden" name="_csrf" value="<?= U::esc($csrf) ?>">
        <div class="field">
          <label for="email">ایمیل</label>
          <input id="email" type="email" name="email" required dir="ltr" autocomplete="username" autofocus>
        </div>
        <div class="field">
          <label for="password">رمز عبور</label>
          <input id="password" type="password" name="password" required dir="ltr" autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%;margin-top:8px">ورود</button>
      </form>
      <p class="muted" style="font-size:12px;margin-top:16px;line-height:1.9">
        اگر رمز عبور را فراموش کرده‌اید، با دسترسی FTP فایل <code>data/cms.db</code> را دانلود کنید یا با پشتیبانی تماس بگیرید.
      </p>
    </div>
  </div>
</div>
