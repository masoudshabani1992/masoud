<?php
/** اعلان سرنخ‌ها با ایمیل و تلگرام (بدون وابستگی خارجی) */
function notify_log(string $channel, string $target, string $subject, string $body, string $status, string $error = '', $requestId = null): void
{
    run('INSERT INTO notifications (channel, target, subject, body, status, error, request_id)
         VALUES (?,?,?,?,?,?,?)',
        [$channel, $target, $subject, $body, $status, $error, $requestId ? (int)$requestId : null]);
}

function notify_config(): array
{
    $s = settings();
    return [
        'to' => trim((string)($s['notify_email'] ?? '')),
        'from' => trim((string)($s['smtp_from'] ?? ($s['email'] ?? ''))),
        'telegram_token' => trim((string)($s['telegram_token'] ?? '')),
        'telegram_chat' => trim((string)($s['telegram_chat'] ?? '')),
        'enabled' => ($s['notify_enabled'] ?? '1') === '1',
    ];
}

function notify_send(string $subject, string $body, $requestId = null): void
{
    $c = notify_config();
    if (!$c['enabled']) return;

    if ($c['telegram_token'] && $c['telegram_chat']) {
        $url = 'https://api.telegram.org/bot' . $c['telegram_token'] . '/sendMessage';
        $payload = json_encode(['chat_id' => $c['telegram_chat'], 'text' => $subject . "\n\n" . $body], JSON_UNESCAPED_UNICODE);
        $status = 'failed'; $err = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 300) $status = 'sent';
            else $err = 'HTTP ' . $code . ' ' . substr((string)$res, 0, 200);
        } else {
            $err = 'curl در دسترس نیست';
        }
        notify_log('telegram', $c['telegram_chat'], $subject, $body, $status, $err, $requestId);
    }

    if ($c['to']) {
        $headers = "From: " . ($c['from'] ?: 'no-reply@localhost') . "\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n";
        $ok = false; $err = '';
        try {
            $ok = @mail($c['to'], '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
            if (!$ok) $err = 'mail() ناموفق بود';
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
        notify_log('email', $c['to'], $subject, $body, $ok ? 'sent' : 'failed', $err, $requestId);
    }
}

function notify_request(array $row): void
{
    $subject = 'درخواست جدید: ' . ($row['code'] ?? '');
    $lines = [
        'کد پیگیری: ' . $row['code'],
        'نوع: ' . $row['kind'],
        'نام: ' . $row['name'],
        'تلفن: ' . $row['phone'],
    ];
    if (!empty($row['city'])) $lines[] = 'شهر: ' . $row['city'];
    if (!empty($row['service_type'])) $lines[] = 'نوع خدمت: ' . $row['service_type'];
    if (!empty($row['part_name'])) $lines[] = 'قطعه: ' . $row['part_name'];
    if (!empty($row['preferred_date'])) $lines[] = 'تاریخ: ' . $row['preferred_date'];
    if (!empty($row['notes'])) $lines[] = 'یادداشت: ' . $row['notes'];
    notify_send($subject, implode("\n", $lines), $row['id'] ?? null);
}

function notify_inquiry(array $inquiry, string $productName = ''): void
{
    $subject = 'استعلام جدید' . ($productName ? ' — ' . $productName : '');
    $lines = [
        'نام: ' . $inquiry['name'],
        'تلفن: ' . $inquiry['phone'],
    ];
    if (!empty($inquiry['city'])) $lines[] = 'شهر: ' . $inquiry['city'];
    if (!empty($inquiry['message'])) $lines[] = 'پیام: ' . $inquiry['message'];
    notify_send($subject, implode("\n", $lines));
}
