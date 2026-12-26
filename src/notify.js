'use strict';
/**
 * اعلان خودکار سرنخ‌ها (ایمیل SMTP یا ربات تلگرام)
 * همه تلاش‌ها در جدول notifications ثبت می‌شوند تا در پنل قابل بررسی باشند.
 */
const { getSettings } = require('./settings');
const { all, run } = require('./db');
const U = require('./util');

function log(channel, target, subject, body, status, error, requestId) {
  try {
    run(
      `INSERT INTO notifications (channel, target, subject, body, status, error, request_id)
       VALUES (?,?,?,?,?,?,?)`,
      [channel, target || '', subject || '', String(body || '').slice(0, 4000), status, error || null, requestId || null]
    );
  } catch (e) {
    console.error('[notify] log failed', e.message);
  }
}

function config() {
  const s = getSettings(true);
  return {
    emailOn: String(s.notify_email_enabled) === '1' && !!s.smtp_host && !!s.notify_email,
    emailTo: s.notify_email || '',
    host: s.smtp_host || '',
    port: Number(s.smtp_port) || 587,
    secure: String(s.smtp_secure) === '1',
    user: s.smtp_user || '',
    pass: s.smtp_pass || '',
    from: s.smtp_from || s.smtp_user || s.notify_email || '',
    tgOn: String(s.notify_telegram_enabled) === '1' && !!s.telegram_bot_token && !!s.telegram_chat_id,
    tgToken: s.telegram_bot_token || '',
    tgChat: s.telegram_chat_id || '',
  };
}

async function sendTelegram(cfg, text) {
  const res = await fetch(`https://api.telegram.org/bot${cfg.tgToken}/sendMessage`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify({ chat_id: cfg.tgChat, text, disable_web_page_preview: true }),
    signal: AbortSignal.timeout(15000),
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok || data.ok === false) {
    throw new Error((data && data.description) || `HTTP ${res.status}`);
  }
  return true;
}

async function sendEmail(cfg, subject, text) {
  let nodemailer;
  try {
    nodemailer = require('nodemailer');
  } catch (e) {
    throw new Error('بسته nodemailer نصب نشده است؛ npm install را اجرا کنید.');
  }
  const transport = nodemailer.createTransport({
    host: cfg.host,
    port: cfg.port,
    secure: cfg.secure,
    requireTLS: !cfg.secure,
    auth: cfg.user ? { user: cfg.user, pass: cfg.pass } : undefined,
    connectionTimeout: 15000,
    greetingTimeout: 15000,
    socketTimeout: 20000,
  });
  await transport.sendMail({
    from: cfg.from,
    to: cfg.emailTo,
    subject,
    text,
    headers: { 'X-Mailer': 'Koosha CMS' },
  });
}

/**
 * ارسال به همه کانال‌های فعال. هرگز throw نمی‌کند.
 * @returns {Promise<Array<{channel,status,error}>>}
 */
async function dispatch(subject, text, requestId) {
  const cfg = config();
  const results = [];
  if (!cfg.emailOn && !cfg.tgOn) {
    log('system', '', subject, text, 'skipped', 'هیچ کانال اعلانی فعال نیست', requestId);
    return [{ channel: 'system', status: 'skipped', error: 'هیچ کانال اعلانی فعال نیست' }];
  }
  if (cfg.tgOn) {
    try {
      await sendTelegram(cfg, `${subject}\n\n${text}`);
      log('telegram', cfg.tgChat, subject, text, 'sent', null, requestId);
      results.push({ channel: 'telegram', status: 'sent' });
    } catch (e) {
      log('telegram', cfg.tgChat, subject, text, 'failed', e.message, requestId);
      results.push({ channel: 'telegram', status: 'failed', error: e.message });
    }
  }
  if (cfg.emailOn) {
    try {
      await sendEmail(cfg, subject, text);
      log('email', cfg.emailTo, subject, text, 'sent', null, requestId);
      results.push({ channel: 'email', status: 'sent' });
    } catch (e) {
      log('email', cfg.emailTo, subject, text, 'failed', e.message, requestId);
      results.push({ channel: 'email', status: 'failed', error: e.message });
    }
  }
  return results;
}

/** اعلان یک درخواست تازه (بدون بلاک‌کردن پاسخ به کاربر) */
function notifyRequest(row) {
  const lib = require('./requests');
  const K = lib.kindOf(row.kind);
  const subject = `درخواست تازه — ${K ? K.label : row.kind} (${row.code})`;
  const text = lib.describe({ ...row, product_name: row.product_name, dealer_name: row.dealer_name });
  return dispatch(subject, text, row.id).catch((e) => {
    console.error('[notify]', e.message);
    return [];
  });
}

/** اعلان فرم تماس / استعلام محصول */
function notifyInquiry(row, productName) {
  const subject = productName
    ? `استعلام قیمت — ${productName}`
    : 'پیام تازه از فرم تماس با ما';
  const lines = [
    `نام: ${row.name}`,
    `تلفن: ${row.phone}`,
  ];
  if (row.email) lines.push(`ایمیل: ${row.email}`);
  if (row.city) lines.push(`شهر: ${row.city}`);
  if (productName) lines.push(`محصول: ${productName}`);
  if (row.message) lines.push(`پیام: ${row.message}`);
  return dispatch(subject, lines.join('\n'), null).catch((e) => {
    console.error('[notify]', e.message);
    return [];
  });
}

/** ارسال پیام آزمایشی از پنل تنظیمات */
async function sendTest() {
  const when = U.faDate(new Date().toISOString());
  return dispatch(
    'پیام آزمایشی — کوشا خودرو',
    `این پیام آزمایشی از پنل مدیریت کوشا خودرو ارسال شد.\nزمان: ${when}\nاگر آن را دریافت کردید، تنظیمات اعلان درست است.`,
    null
  );
}

function recent(limit = 8) {
  return all(
    `SELECT n.*, r.code AS request_code FROM notifications n
     LEFT JOIN requests r ON r.id = n.request_id
     ORDER BY n.id DESC LIMIT ?`,
    [Number(limit) || 8]
  );
}

module.exports = { dispatch, notifyRequest, notifyInquiry, sendTest, recent, config };
