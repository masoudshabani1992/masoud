<?php
/** نشست، ورود، CSRF */
function auth_boot(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $secure,
        ]);
        session_name('koosha_sid');
        session_start();
    }
}

function auth_user()
{
    static $cached = false;
    if ($cached !== false) return $cached;
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return $cached = null;
    $u = one('SELECT * FROM users WHERE id = ? AND active = 1', [(int)$id]);
    return $cached = $u ?: null;
}

function auth_attempt(string $email, string $password): bool
{
    $u = one('SELECT * FROM users WHERE email = ? AND active = 1', [trim($email)]);
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    run("UPDATE users SET last_login_at = datetime('now') WHERE id = ?", [(int)$u['id']]);
    return true;
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_admin(): void
{
    if (!auth_user()) {
        redirect('/admin/login');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$token)) {
        http_response_code(403);
        echo 'توکن امنیتی نامعتبر است. صفحه را دوباره بارگذاری کنید.';
        exit;
    }
}

function flash(string $msg): void
{
    $_SESSION['flash'] = $msg;
}
