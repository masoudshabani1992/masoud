'use strict';
/**
 * درخواست‌های آنلاین: نوبت سرویس، تست رانندگی، قطعه یدکی
 * + کد پیگیری، وضعیت‌ها، خروجی CSV
 */
const crypto = require('crypto');
const { all, get, run } = require('./db');
const U = require('./util');

const KINDS = {
  service: {
    key: 'service', label: 'نوبت سرویس دوره‌ای', short: 'نوبت سرویس',
    prefix: 'SRV', path: '/service', view: 'service', icon: 'wrench',
    description: 'ثبت آنلاین نوبت سرویس دوره‌ای و تعمیرات کیا در شبکهٔ نمایندگی‌های کوشا خودرو؛ انتخاب نمایندگی، تاریخ و نوع خدمت.',
  },
  test_drive: {
    key: 'test_drive', label: 'درخواست تست رانندگی', short: 'تست رانندگی',
    prefix: 'TDR', path: '/test-drive', view: 'test-drive', icon: 'wheel',
    description: 'درخواست تست رانندگی محصولات کیا؛ مدل، نمایندگی و زمان دلخواه را انتخاب کنید تا کارشناس کوشا خودرو هماهنگ کند.',
  },
  parts: {
    key: 'parts', label: 'درخواست قطعهٔ یدکی', short: 'قطعه یدکی',
    prefix: 'PRT', path: '/parts', view: 'parts', icon: 'gear',
    description: 'سفارش و استعلام قیمت قطعات یدکی اصلی کیا با شمارهٔ شاسی؛ ارسال به سراسر کشور توسط کوشا خودرو.',
  },
};

const STATUSES = {
  new: { label: 'جدید', tone: 'new', step: 1 },
  contacted: { label: 'تماس گرفته شد', tone: 'progress', step: 2 },
  scheduled: { label: 'زمان‌بندی شد', tone: 'progress', step: 3 },
  done: { label: 'انجام شد', tone: 'done', step: 4 },
  canceled: { label: 'لغو شد', tone: 'muted', step: 0 },
};

const SERVICE_TYPES = ['سرویس دوره‌ای', 'تعمیرات و عیب‌یابی', 'صافکاری و نقاشی', 'کارشناسی و معاینه', 'سایر موارد'];
const TIME_SLOTS = ['صبح (۸ تا ۱۲)', 'بعدازظهر (۱۲ تا ۱۷)', 'تفاوتی ندارد'];

function kindOf(kind) {
  return KINDS[kind] || null;
}

function statusOf(status) {
  return STATUSES[status] || STATUSES.new;
}

/** کد پیگیری یکتا مثل SRV-8K3M9Q2 */
function makeCode(kind, tries = 0) {
  const prefix = (KINDS[kind] || {}).prefix || 'REQ';
  const abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  let body = '';
  for (let i = 0; i < 7; i += 1) body += abc[crypto.randomInt(0, abc.length)];
  const code = `${prefix}-${body}`;
  if (get('SELECT id FROM requests WHERE code = ?', [code])) {
    if (tries > 6) return `${code}${Date.now().toString(36).slice(-3).toUpperCase()}`;
    return makeCode(kind, tries + 1);
  }
  return code;
}

function digits(v) {
  return U.faToEnDigits(String(v == null ? '' : v)).replace(/[^\d+]/g, '');
}

function clean(v, max = 200) {
  return String(v == null ? '' : v).trim().slice(0, max);
}

/** اعتبارسنجی مشترک فرم‌های عمومی */
function validate(body) {
  const data = {
    name: clean(body.name, 120),
    phone: digits(body.phone).replace(/^\+98/, '0').slice(0, 20),
    email: clean(body.email, 120),
    city: clean(body.city, 80),
    product_id: Number(body.product_id) || null,
    dealer_id: Number(body.dealer_id) || null,
    vin: clean(body.vin, 40).toUpperCase(),
    plate: clean(body.plate, 20),
    mileage: U.faToEnDigits(clean(body.mileage, 12)).replace(/[^\d]/g, ''),
    service_type: clean(body.service_type, 60),
    part_name: clean(body.part_name, 160),
    part_number: clean(body.part_number, 60),
    quantity: Math.min(99, Math.max(1, Number(body.quantity) || 1)),
    preferred_date: U.faToEnDigits(clean(body.preferred_date, 20)).replace(/[^\d/-]/g, ''),
    time_slot: clean(body.time_slot, 40),
    notes: clean(body.notes, 1000),
  };
  const errors = [];
  if (!data.name || data.name.length < 3) errors.push('نام و نام خانوادگی را کامل وارد کنید.');
  if (data.phone.replace(/\D/g, '').length < 10) errors.push('شماره تماس معتبر وارد کنید (مثال: ۰۹۱۲۱۲۳۴۵۶۷).');
  if (data.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(data.email)) errors.push('ایمیل معتبر نیست.');
  if (data.preferred_date && !/^\d{4}[-/]\d{1,2}[-/]\d{1,2}$/.test(data.preferred_date)) data.preferred_date = '';
  return { data, errors };
}

function create(kind, data, meta = {}) {
  const code = makeCode(kind);
  run(
    `INSERT INTO requests
      (code, kind, name, phone, email, city, product_id, dealer_id, vin, plate, mileage,
       service_type, part_name, part_number, quantity, preferred_date, time_slot, notes, source)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`,
    [
      code, kind, data.name, data.phone, data.email || null, data.city || null,
      data.product_id || null, data.dealer_id || null, data.vin || null, data.plate || null,
      data.mileage || null, data.service_type || null, data.part_name || null,
      data.part_number || null, data.quantity || 1, data.preferred_date || null,
      data.time_slot || null, data.notes || null, clean(meta.source || '', 120) || null,
    ]
  );
  return get('SELECT * FROM requests WHERE code = ?', [code]);
}

function updateStatus(id, status, adminNote) {
  const st = STATUSES[status] ? status : 'new';
  if (adminNote !== undefined) {
    run("UPDATE requests SET status = ?, admin_note = ?, updated_at = datetime('now') WHERE id = ?",
      [st, clean(adminNote, 1000), id]);
  } else {
    run("UPDATE requests SET status = ?, updated_at = datetime('now') WHERE id = ?", [st, id]);
  }
}

const SELECT_JOINED = `
  SELECT r.*, p.name AS product_name, p.slug AS product_slug,
         d.name AS dealer_name, d.city AS dealer_city, d.phone AS dealer_phone
  FROM requests r
  LEFT JOIN products p ON p.id = r.product_id
  LEFT JOIN dealers d ON d.id = r.dealer_id`;

function find(code) {
  const c = clean(code, 20).toUpperCase().replace(/\s/g, '');
  if (!c) return null;
  return get(`${SELECT_JOINED} WHERE UPPER(r.code) = ?`, [c]);
}

function byId(id) {
  return get(`${SELECT_JOINED} WHERE r.id = ?`, [Number(id) || 0]);
}

function list({ kind, status, q, limit = 200 } = {}) {
  const where = [];
  const params = [];
  if (kind && KINDS[kind]) { where.push('r.kind = ?'); params.push(kind); }
  if (status && STATUSES[status]) { where.push('r.status = ?'); params.push(status); }
  if (q) {
    where.push('(r.name LIKE ? OR r.phone LIKE ? OR r.code LIKE ? OR r.vin LIKE ? OR r.part_name LIKE ?)');
    const like = `%${q}%`;
    params.push(like, like, like, like, like);
  }
  const sql = `${SELECT_JOINED}${where.length ? ' WHERE ' + where.join(' AND ') : ''} ORDER BY r.id DESC LIMIT ?`;
  params.push(Number(limit) || 200);
  return all(sql, params);
}

function counts() {
  const rows = all("SELECT kind, status, COUNT(*) c FROM requests GROUP BY kind, status");
  const out = { total: 0, new: 0, byKind: {} };
  Object.keys(KINDS).forEach((k) => { out.byKind[k] = { total: 0, new: 0 }; });
  rows.forEach((r) => {
    out.total += r.c;
    if (r.status === 'new') out.new += r.c;
    if (!out.byKind[r.kind]) out.byKind[r.kind] = { total: 0, new: 0 };
    out.byKind[r.kind].total += r.c;
    if (r.status === 'new') out.byKind[r.kind].new += r.c;
  });
  return out;
}

/** توضیح خوانا برای اعلان/پنل */
function describe(r) {
  const K = kindOf(r.kind);
  const lines = [
    `نوع درخواست: ${K ? K.label : r.kind}`,
    `کد پیگیری: ${r.code}`,
    `نام: ${r.name}`,
    `تلفن: ${r.phone}`,
  ];
  if (r.email) lines.push(`ایمیل: ${r.email}`);
  if (r.city) lines.push(`شهر: ${r.city}`);
  if (r.product_name) lines.push(`خودرو: ${r.product_name}`);
  if (r.dealer_name) lines.push(`نمایندگی: ${r.dealer_name}`);
  if (r.vin) lines.push(`شماره شاسی/VIN: ${r.vin}`);
  if (r.plate) lines.push(`پلاک: ${r.plate}`);
  if (r.mileage) lines.push(`کارکرد: ${U.toFa(String(r.mileage))} کیلومتر`);
  if (r.service_type) lines.push(`نوع خدمت: ${r.service_type}`);
  if (r.part_name) lines.push(`قطعه: ${r.part_name}`);
  if (r.part_number) lines.push(`کد قطعه: ${r.part_number}`);
  if (r.quantity && r.quantity > 1) lines.push(`تعداد: ${U.toFa(String(r.quantity))}`);
  if (r.preferred_date) lines.push(`تاریخ پیشنهادی: ${U.toFa(r.preferred_date)}`);
  if (r.time_slot) lines.push(`بازه زمانی: ${r.time_slot}`);
  if (r.notes) lines.push(`توضیحات: ${r.notes}`);
  lines.push(`ثبت: ${U.faDate(r.created_at)}`);
  return lines.join('\n');
}

function csvCell(v) {
  const s = v == null ? '' : String(v);
  return '"' + s.replace(/"/g, '""') + '"';
}

/** خروجی CSV با BOM برای نمایش درست فارسی در اکسل */
function toCsv(rows) {
  const head = [
    'کد پیگیری', 'نوع', 'وضعیت', 'نام', 'تلفن', 'ایمیل', 'شهر', 'خودرو', 'نمایندگی',
    'شاسی/VIN', 'پلاک', 'کارکرد', 'نوع خدمت', 'قطعه', 'کد قطعه', 'تعداد',
    'تاریخ پیشنهادی', 'بازه زمانی', 'توضیحات', 'یادداشت کارشناس', 'تاریخ ثبت',
  ];
  const lines = [head.map(csvCell).join(',')];
  rows.forEach((r) => {
    lines.push([
      r.code, (kindOf(r.kind) || {}).label || r.kind, statusOf(r.status).label, r.name, r.phone,
      r.email, r.city, r.product_name, r.dealer_name, r.vin, r.plate, r.mileage, r.service_type,
      r.part_name, r.part_number, r.quantity, r.preferred_date, r.time_slot, r.notes, r.admin_note,
      String(r.created_at || '').replace('T', ' ').slice(0, 19),
    ].map(csvCell).join(','));
  });
  return '\uFEFF' + lines.join('\r\n');
}

module.exports = {
  KINDS, STATUSES, SERVICE_TYPES, TIME_SLOTS,
  kindOf, statusOf, validate, create, updateStatus, find, byId, list, counts, describe, toCsv, makeCode,
};
