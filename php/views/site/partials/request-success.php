<div class="req-success">
  <div class="req-success-ico" aria-hidden="true">✓</div>
  <h2>درخواست شما ثبت شد</h2>
  <p>کارشناسان ما در ساعات کاری با شما تماس می‌گیرند. این کد پیگیری را نگه دارید:</p>
  <div class="code-box">
    <span class="code" id="trackCode"><?= U::esc($sentCode) ?></span>
    <button type="button" class="btn btn-ghost btn-sm" onclick="copyTrackCode(this)">کپی کد</button>
  </div>
  <div class="req-success-actions">
    <a class="btn btn-primary" href="/track?code=<?= urlencode($sentCode) ?>">پیگیری وضعیت درخواست</a>
    <a class="btn btn-ghost" href="<?= U::esc($path) ?>">ثبت درخواست دیگر</a>
  </div>
</div>

<script>
  function copyTrackCode(btn) {
    var el = document.getElementById('trackCode');
    if (!el) return;
    var done = function () {
      if (!btn) return;
      var t = btn.textContent;
      btn.textContent = 'کپی شد ✓';
      setTimeout(function () { btn.textContent = t; }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(el.textContent.trim()).then(done, done);
    } else {
      done();
    }
  }
</script>
