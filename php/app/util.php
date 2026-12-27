<?php
/**
 * ابزارهای مشترک: اعداد فارسی، تاریخ شمسی، اسلاگ، متن، پول
 */
class U
{
    const FA = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];

    public static function faToEnDigits($str = '')
    {
        $str = (string)$str;
        $str = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
                           ['0','1','2','3','4','5','6','7','8','9'], $str);
        $str = str_replace(['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
                           ['0','1','2','3','4','5','6','7','8','9'], $str);
        return str_replace('٬', '', $str);
    }

    public static function toFa($str = '')
    {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], self::FA, (string)$str);
    }

    public static function slugify($input = '')
    {
        $s = self::faToEnDigits((string)$input);
        $s = trim(mb_strtolower($s, 'UTF-8'));
        $s = str_replace(["\u{200c}", "\u{200f}", "\u{200e}"], '-', $s);   // نیم‌فاصله
        $s = str_replace(["'", '"', '“', '”', '‘', '’', '«', '»'], '', $s);
        $s = preg_replace('/[\s_]+/u', '-', $s);
        $s = preg_replace('/[^\p{L}\p{N}-]+/u', '', $s);
        $s = preg_replace('/-{2,}/', '-', $s);
        $s = trim($s, '-');
        return $s !== '' ? $s : 'item-' . base_convert((string)time(), 10, 36);
    }

    public static function uniqueSlug($table, $base, $ignoreId = null)
    {
        $allowed = ['posts', 'products', 'categories', 'dealers', 'price_lists', 'pages'];
        if (!in_array($table, $allowed, true)) $table = 'posts';
        $slug = $base; $i = 2;
        while (true) {
            if ($ignoreId) {
                $row = one("SELECT id FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId]);
            } else {
                $row = one("SELECT id FROM $table WHERE slug = ?", [$slug]);
            }
            if (!$row) return $slug;
            $slug = $base . '-' . $i++;
        }
    }

    /* ---------- تاریخ ---------- */
    public static function toJalali($gy, $gm, $gd)
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + ($gy2 - 1) * 365 + intdiv($gy2, 4) - intdiv($gy2, 100)
              + intdiv($gy2, 400) + $g_d_m[$gm - 1] + $gd;
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }

    const MONTHS = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                    'مهر','آبان','آذر','دی','بهمن','اسفند'];

    /** تبدیل رشتهٔ تاریخ ذخیره‌شده (UTC) به اجزای تاریخ تهران */
    private static function parts($dateStr)
    {
        if (!$dateStr) return null;
        $s = (string)$dateStr;
        $ts = strtotime(strpos($s, 'T') !== false ? $s : str_replace(' ', 'T', $s) . 'Z');
        if ($ts === false) return null;
        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('Asia/Tehran'));
        return $dt;
    }

    public static function faDate($dateStr, $withTime = false)
    {
        $dt = self::parts($dateStr);
        if (!$dt) return '—';
        [$jy, $jm, $jd] = self::toJalali((int)$dt->format('Y'), (int)$dt->format('n'), (int)$dt->format('j'));
        $out = self::toFa($jd) . ' ' . self::MONTHS[$jm - 1] . ' ' . self::toFa($jy);
        if ($withTime) {
            $out .= ' — ' . self::toFa($dt->format('H:i'));
        }
        return $out;
    }

    public static function faDateShort($dateStr)
    {
        $dt = self::parts($dateStr);
        if (!$dt) return '—';
        [$jy, $jm, $jd] = self::toJalali((int)$dt->format('Y'), (int)$dt->format('n'), (int)$dt->format('j'));
        return self::toFa(sprintf('%04d/%02d/%02d', $jy, $jm, $jd));
    }

    public static function faDateTime($dateStr)
    {
        return self::faDate($dateStr, true);
    }

    public static function nowISO()
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function money($n)
    {
        if ($n === null || $n === '' || $n === 0) return null;
        return self::toFa(number_format((float)$n, 0, '.', '٬'));
    }

    /** مبلغ به تومان با واحد */
    public static function toman($n)
    {
        $m = self::money($n);
        return $m === null ? null : $m . ' تومان';
    }

    /* ---------- متن ---------- */
    public static function stripTags($html = '')
    {
        $s = preg_replace('/<script[\s\S]*?<\/script>/i', ' ', (string)$html);
        $s = preg_replace('/<style[\s\S]*?<\/style>/i', ' ', $s);
        $s = preg_replace('/<[^>]+>/', ' ', $s);
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    public static function truncate($str, $n = 160)
    {
        $s = self::stripTags($str);
        if (mb_strlen($s, 'UTF-8') <= $n) return $s;
        $cut = mb_substr($s, 0, $n - 1, 'UTF-8');
        $cut = preg_replace('/\s+\S*$/u', '', $cut);
        return $cut . '…';
    }

    public static function esc($str = '')
    {
        return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function readingTime($html = '')
    {
        $words = preg_split('/\s+/u', self::stripTags($html), -1, PREG_SPLIT_NO_EMPTY);
        return max(1, (int)round(count($words) / 200));
    }

    public static function faBytes($bytes)
    {
        if (!$bytes) return '۰';
        $units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
        $i = 0; $n = (float)$bytes;
        while ($n >= 1024 && $i < count($units) - 1) { $n /= 1024; $i++; }
        return self::toFa(number_format($n, $i === 0 ? 0 : 1)) . ' ' . $units[$i];
    }

    public static function digitsOnly($s)
    {
        return preg_replace('/\D/', '', self::faToEnDigits((string)$s));
    }

    public static function jdate($ts)
    {
        return self::faDate(gmdate('Y-m-d H:i:s', $ts), true);
    }
}

const STATUS_LABELS = [
    'draft' => 'پیش‌نویس', 'published' => 'منتشر شده', 'scheduled' => 'زمان‌بندی شده',
    'available' => 'موجود', 'soon' => 'به‌زودی', 'out' => 'ناموجود',
    'new' => 'جدید', 'done' => 'بررسی شده',
];
const TYPE_LABELS = ['news' => 'خبر', 'circular' => 'بخشنامه', 'page' => 'صفحه', 'product' => 'محصول'];

function status_label($s) { return STATUS_LABELS[$s] ?? $s; }
function type_label($t) { return TYPE_LABELS[$t] ?? $t; }
