<?php
/** رندر قالب‌ها */
define('VIEWS_DIR', dirname(__DIR__) . '/views');

function view_capture(string $file, array $data): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    include $file;
    return ob_get_clean();
}

function partial(string $name, array $data = []): string
{
    return view_capture(VIEWS_DIR . '/' . $name . '.php', $data);
}

function render_site(string $view, array $vars = [], int $status = 200): void
{
    http_response_code($status);
    $data = array_merge([
        's' => settings(),
        'menu' => menu(),
        'services' => services(),
        'path' => current_path(),
        'year' => U::toFa((int)date('Y')),
        'footerProducts' => $vars['footerProducts'] ?? footer_products(),
        'seo' => $vars['seo'] ?? seo_build([]),
        'extraHead' => '',
        'extraScript' => '',
        'bodyClass' => '',
    ], $vars);

    $data['body'] = view_capture(VIEWS_DIR . '/site/' . $view . '.php', $data);
    echo view_capture(VIEWS_DIR . '/site/layout.php', $data);
}

function render_admin(string $view, array $vars = [], int $status = 200): void
{
    http_response_code($status);
    $admin = auth_user();
    $data = array_merge([
        's' => settings(),
        'admin' => $admin,
        'csrf' => csrf_token(),
        'active' => '',
        'title' => '',
        'flash' => $_SESSION['flash'] ?? null,
        'err' => $_GET['err'] ?? '',
        'ok' => ($_GET['ok'] ?? '') === '1',
    ], $vars);
    unset($_SESSION['flash']);

    $data['body'] = view_capture(VIEWS_DIR . '/admin/' . $view . '.php', $data);
    echo view_capture(VIEWS_DIR . '/admin/layout.php', $data);
}

function redirect(string $url, int $code = 302): void
{
    header('Location: ' . $url, true, $code);
    exit;
}

function not_found(): void
{
    render_site('404', ['seo' => seo_build(['title' => 'صفحه یافت نشد', 'noindex' => true])], 404);
    exit;
}

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
