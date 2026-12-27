<?php
/** تنظیمات سایت + منوی مشترک */
function settings(bool $force = false): array
{
    static $cache = null;
    if ($cache !== null && !$force) return $cache;
    $rows = all('SELECT key, value FROM settings');
    $s = [];
    foreach ($rows as $r) $s[$r['key']] = $r['value'];
    $cache = $s;
    return $s;
}

function setting_get(string $key, $default = '')
{
    $s = settings();
    return array_key_exists($key, $s) ? $s[$key] : $default;
}

function setting_set(string $key, $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?)
       ON CONFLICT(key) DO UPDATE SET value = excluded.value',
      [$key, $value === null ? '' : (string)$value]);
    settings(true);
}

function settings_set(array $obj): void
{
    tx(function () use ($obj) {
        foreach ($obj as $k => $v) setting_set($k, $v);
    });
}

function menu(): array
{
    return [
        ['title' => 'خانه', 'url' => '/'],
        ['title' => 'محصولات', 'url' => '/products'],
        ['title' => 'اخبار', 'url' => '/news'],
        ['title' => 'بخشنامه‌ها', 'url' => '/circulars'],
        ['title' => 'لیست قیمت', 'url' => '/prices'],
        ['title' => 'نمایندگی‌ها', 'url' => '/dealers'],
        ['title' => 'درباره ما', 'url' => '/p/about'],
        ['title' => 'تماس با ما', 'url' => '/contact'],
    ];
}

function services(): array
{
    return [
        ['title' => 'نوبت سرویس دوره‌ای', 'url' => '/service'],
        ['title' => 'درخواست تست رانندگی', 'url' => '/test-drive'],
        ['title' => 'قطعات یدکی', 'url' => '/parts'],
        ['title' => 'پیگیری درخواست', 'url' => '/track'],
    ];
}
