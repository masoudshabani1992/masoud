<?php
/** آپلود و پردازش تصویر/فایل */

const UPLOAD_ALLOWED_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg'];
const UPLOAD_ALLOWED_FILES = ['application/pdf' => 'pdf'];
const UPLOAD_MAX_BYTES = 8 * 1024 * 1024;

function uploads_url(string $rel): string
{
    return '/uploads/' . ltrim($rel, '/');
}

function upload_error_text(int $code): string
{
    $map = [
        UPLOAD_ERR_INI_SIZE => 'حجم فایل از سقف مجاز سرور بیشتر است.',
        UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیش از حد مجاز است.',
        UPLOAD_ERR_PARTIAL => 'آپلود ناقص ماند؛ دوباره تلاش کنید.',
        UPLOAD_ERR_NO_FILE => 'فایلی انتخاب نشده است.',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشهٔ موقت سرور در دسترس نیست.',
        UPLOAD_ERR_CANT_WRITE => 'نوشتن فایل روی سرور ممکن نشد.',
    ];
    return $map[$code] ?? 'آپلود فایل با خطا مواجه شد.';
}

/**
 * فایل آپلودشده را ذخیره و در جدول media ثبت می‌کند.
 * @return array{ok:bool, media?:array, error?:string}
 */
function upload_store(array $file, ?string $alt = null, bool $allowFile = false): array
{
    if (empty($file) || !isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'فایلی ارسال نشده است.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_text((int)$file['error'])];
    }
    if ((int)$file['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'حجم فایل بیشتر از ۸ مگابایت است.'];
    }
    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp) && !defined('KOOSHA_TEST')) {
        return ['ok' => false, 'error' => 'فایل معتبر نیست.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    $allowed = UPLOAD_ALLOWED_IMAGES + ($allowFile ? UPLOAD_ALLOWED_FILES : []);
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'فرمت فایل مجاز نیست.'];
    }
    if ($mime === 'image/svg+xml') {
        $svg = (string)file_get_contents($tmp);
        if (preg_match('/<script|onload=|onerror=/i', $svg)) {
            return ['ok' => false, 'error' => 'فایل SVG ناامن است.'];
        }
    }

    $ext = $allowed[$mime];
    $sub = gmdate('Y/m');
    $dir = rtrim(UPLOAD_DIR, '/') . '/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'ساخت پوشهٔ آپلود ممکن نشد. دسترسی پوشهٔ uploads را بررسی کنید.'];
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    $moved = defined('KOOSHA_TEST') ? @rename($tmp, $dest) : @move_uploaded_file($tmp, $dest);
    if (!$moved) {
        return ['ok' => false, 'error' => 'ذخیرهٔ فایل ممکن نشد.'];
    }
    @chmod($dest, 0644);

    $width = $height = null;
    $size = (int)@filesize($dest);
    if (str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml') {
        $info = @getimagesize($dest);
        if ($info) { $width = (int)$info[0]; $height = (int)$info[1]; }
        // ساخت نسخهٔ بهینه اگر GD و تصویر بزرگ‌تر از ۱۶۰۰ پیکسل باشد
        if ($width && $height && $width > 1600 && function_exists('imagecreatetruecolor')) {
            upload_optimize($dest, $mime, $width, $height);
            clearstatcache(true, $dest);
            $size = (int)@filesize($dest);
            $info = @getimagesize($dest);
            if ($info) { $width = (int)$info[0]; $height = (int)$info[1]; }
        }
    }

    $rel = $sub . '/' . $name;
    $id = insert('INSERT INTO media (filename, original_name, url, mime, size, width, height, alt, created_by)
                  VALUES (?,?,?,?,?,?,?,?,?)', [
        $name,
        mb_substr((string)($file['name'] ?? $name), 0, 200),
        uploads_url($rel),
        $mime,
        $size,
        $width,
        $height,
        $alt !== null && $alt !== '' ? $alt : null,
        auth_user()['id'] ?? null,
    ]);
    return ['ok' => true, 'media' => one('SELECT * FROM media WHERE id = ?', [$id])];
}

function upload_optimize(string $path, string $mime, int $w, int $h): void
{
    $maxW = 1600;
    $ratio = $maxW / $w;
    $nw = $maxW;
    $nh = (int)round($h * $ratio);
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png' => @imagecreatefrompng($path),
        'image/webp' => @imagecreatefromwebp($path),
        default => null,
    };
    if (!$src) return;
    $dst = imagecreatetruecolor($nw, $nh);
    if ($mime === 'image/png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    match ($mime) {
        'image/jpeg' => imagejpeg($dst, $path, 85),
        'image/png' => imagepng($dst, $path, 7),
        'image/webp' => imagewebp($dst, $path, 82),
        default => null,
    };
    imagedestroy($src);
    imagedestroy($dst);
}

function media_delete(int $id): bool
{
    $m = one('SELECT * FROM media WHERE id = ?', [$id]);
    if (!$m) return false;
    $rel = preg_replace('#^/uploads/#', '', (string)$m['url']);
    $path = rtrim(UPLOAD_DIR, '/') . '/' . $rel;
    if (is_file($path) && strpos(realpath($path) ?: '', realpath(UPLOAD_DIR) ?: 'x') === 0) {
        @unlink($path);
    }
    run('DELETE FROM media WHERE id = ?', [$id]);
    return true;
}
