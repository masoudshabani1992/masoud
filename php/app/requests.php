<?php
/** درخواست‌های آنلاین: نوبت سرویس، تست رانندگی، قطعه یدکی */
const REQ_KINDS = [
    'service' => [
        'key' => 'service', 'label' => 'نوبت سرویس دوره‌ای', 'short' => 'نوبت سرویس',
        'prefix' => 'SRV', 'path' => '/service', 'view' => 'service', 'icon' => 'wrench',
        'description' => 'ثبت آنلاین نوبت سرویس دوره‌ای و تعمیرات کیا در شبکهٔ نمایندگی‌های کوشا خودرو؛ انتخاب نمایندگی، تاریخ و نوع خدمت.',
    ],
    'test_drive' => [
        'key' => 'test_drive', 'label' => 'درخواست تست رانندگی', 'short' => 'تست رانندگی',
        'prefix' => 'TDR', 'path' => '/test-drive', 'view' => 'test-drive', 'icon' => 'wheel',
        'description' => 'درخواست تست رانندگی محصولات کیا؛ مدل، نمایندگی و زمان دلخواه را انتخاب کنید تا کارشناس کوشا خودرو هماهنگ کند.',
    ],
    'parts' => [
        'key' => 'parts', 'label' => 'درخواست قطعهٔ یدکی', 'short' => 'قطعه یدکی',
        'prefix' => 'PRT', 'path' => '/parts', 'view' => 'parts', 'icon' => 'gear',
        'description' => 'سفارش و استعلام قیمت قطعات یدکی اصلی کیا با شمارهٔ شاسی؛ ارسال به سراسر کشور توسط کوشا خودرو.',
    ],
];

const REQ_STATUSES = [
    'new' => ['label' => 'جدید', 'tone' => 'new', 'step' => 1],
    'contacted' => ['label' => 'تماس گرفته شد', 'tone' => 'progress', 'step' => 2],
    'scheduled' => ['label' => 'زمان‌بندی شد', 'tone' => 'progress', 'step' => 3],
    'done' => ['label' => 'انجام شد', 'tone' => 'done', 'step' => 4],
    'canceled' => ['label' => 'لغو شد', 'tone' => 'muted', 'step' => 0],
];

function req_service_types(): array
{
    return ['سرویس دوره‌ای', 'تعمیرات و عیب‌یابی', 'صافکاری و نقاشی', 'کارشناسی و معاینه', 'سایر موارد'];
}

function req_time_slots(): array
{
    return ['صبح (۸ تا ۱۲)', 'بعدازظهر (۱۲ تا ۱۷)', 'تفاوتی ندارد'];
}

function req_kind($kind)
{
    return REQ_KINDS[$kind] ?? null;
}

function req_status($status): array
{
    return REQ_STATUSES[$status] ?? REQ_STATUSES['new'];
}

function req_code(string $kind): string
{
    $prefix = REQ_KINDS[$kind]['prefix'] ?? 'REQ';
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 8; $i++) {
        $body = '';
        for ($j = 0; $j < 7; $j++) $body .= $abc[random_int(0, strlen($abc) - 1)];
        $code = $prefix . '-' . $body;
        if (!one('SELECT id FROM requests WHERE code = ?', [$code])) return $code;
    }
    return $prefix . '-' . strtoupper(base_convert((string)time(), 10, 36));
}

function req_validate(array $body): array
{
    $clean = fn($v, $max = 200) => mb_substr(trim((string)($v ?? '')), 0, $max, 'UTF-8');
    $digits = fn($v) => preg_replace('/[^\d+]/', '', U::faToEnDigits((string)($v ?? '')));

    $data = [
        'name' => $clean($body['name'] ?? '', 120),
        'phone' => mb_substr(preg_replace('/^\+98/', '0', $digits($body['phone'] ?? '')), 0, 20),
        'email' => $clean($body['email'] ?? '', 120),
        'city' => $clean($body['city'] ?? '', 80),
        'product_id' => (int)($body['product_id'] ?? 0) ?: null,
        'dealer_id' => (int)($body['dealer_id'] ?? 0) ?: null,
        'vin' => mb_strtoupper($clean($body['vin'] ?? '', 40)),
        'plate' => $clean($body['plate'] ?? '', 20),
        'mileage' => preg_replace('/\D/', '', U::faToEnDigits($clean($body['mileage'] ?? '', 12))),
        'service_type' => $clean($body['service_type'] ?? '', 60),
        'part_name' => $clean($body['part_name'] ?? '', 160),
        'part_number' => $clean($body['part_number'] ?? '', 60),
        'quantity' => max(1, min(99, (int)($body['quantity'] ?? 1))),
        'preferred_date' => preg_replace('/[^\d\/-]/', '', U::faToEnDigits($clean($body['preferred_date'] ?? '', 20))),
        'time_slot' => $clean($body['time_slot'] ?? '', 40),
        'notes' => $clean($body['notes'] ?? '', 1000),
    ];

    $errors = [];
    if ($data['name'] === '' || mb_strlen($data['name'], 'UTF-8') < 3) $errors[] = 'نام و نام خانوادگی را کامل وارد کنید.';
    if (strlen(preg_replace('/\D/', '', $data['phone'])) < 10) $errors[] = 'شماره تماس معتبر وارد کنید (مثال: ۰۹۱۲۱۲۳۴۵۶۷).';
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل معتبر نیست.';
    if ($data['preferred_date'] !== '' && !preg_match('/^\d{4}[-\/]\d{1,2}[-\/]\d{1,2}$/', $data['preferred_date'])) {
        $data['preferred_date'] = '';
    }
    return [$data, $errors];
}

function req_create(string $kind, array $data, array $meta = []): array
{
    $code = req_code($kind);
    insert('INSERT INTO requests
        (code, kind, name, phone, email, city, product_id, dealer_id, vin, plate, mileage,
         service_type, part_name, part_number, quantity, preferred_date, time_slot, notes, source)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$code, $kind, $data['name'], $data['phone'], $data['email'] ?: null, $data['city'] ?: null,
         $data['product_id'], $data['dealer_id'], $data['vin'] ?: null, $data['plate'] ?: null,
         $data['mileage'] ?: null, $data['service_type'] ?: null, $data['part_name'] ?: null,
         $data['part_number'] ?: null, $data['quantity'] ?: 1, $data['preferred_date'] ?: null,
         $data['time_slot'] ?: null, $data['notes'] ?: null, mb_substr($meta['source'] ?? '', 0, 120) ?: null]);
    return one('SELECT * FROM requests WHERE code = ?', [$code]);
}

function req_find(string $code)
{
    $code = trim($code);
    if ($code === '') return null;
    return one('SELECT * FROM requests WHERE code = ?', [mb_strtoupper($code)]);
}

function req_update_status(int $id, string $status, ?string $note = null): void
{
    $st = isset(REQ_STATUSES[$status]) ? $status : 'new';
    if ($note !== null) {
        run("UPDATE requests SET status = ?, admin_note = ?, updated_at = datetime('now') WHERE id = ?",
            [$st, mb_substr($note, 0, 1000), $id]);
    } else {
        run("UPDATE requests SET status = ?, updated_at = datetime('now') WHERE id = ?", [$st, $id]);
    }
}
