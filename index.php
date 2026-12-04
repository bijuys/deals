<?php
/**
 * DealsIndia front controller.
 * Apache: .htaccess routes everything here. PHP built-in server: php -S localhost:8000 index.php
 */
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('~^/(app|data)(/|$)|^/config\.php~', $p)) { http_response_code(404); exit('Not found'); }
    if ($p !== '/' && is_file(__DIR__ . $p) && !str_ends_with($p, '.php')) return false;
}

require __DIR__ . '/app/bootstrap.php';
require APP . '/front.php';

$path = request_path();

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require APP . '/admin.php';
    admin_dispatch(substr($path, 6) ?: '/');
    exit;
}

housekeeping();

$routes = [
    '~^/$~' => fn() => page_home(),
    '~^/deals$~' => fn() => page_deals(),
    '~^/search$~' => fn() => page_deals(),
    '~^/deal/([\w-]+)$~' => fn($m) => page_deal($m[1]),
    '~^/category/([\w-]+)$~' => fn($m) => page_deals(['category' => $m[1]]),
    '~^/stores$~' => fn() => page_stores(),
    '~^/store/([\w-]+)$~' => fn($m) => page_store($m[1]),
    '~^/coupons$~' => fn() => page_coupons(),
    '~^/go/(\d+)$~' => fn($m) => go_deal((int) $m[1]),
    '~^/go/c/(\d+)$~' => fn($m) => go_coupon((int) $m[1]),
    '~^/blog$~' => fn() => page_posts('blog'),
    '~^/blog/([\w-]+)$~' => fn($m) => page_post('blog', $m[1]),
    '~^/news$~' => fn() => page_posts('news'),
    '~^/news/([\w-]+)$~' => fn($m) => page_post('news', $m[1]),
    '~^/events$~' => fn() => page_posts('event'),
    '~^/events/([\w-]+)$~' => fn($m) => page_post('event', $m[1]),
    '~^/page/([\w-]+)$~' => fn($m) => page_static($m[1]),
    '~^/saved$~' => fn() => page_saved(),
    '~^/subscribe$~' => fn() => action_subscribe(),
    '~^/api/deals$~' => fn() => api_deals(),
    '~^/api/suggest$~' => fn() => api_suggest(),
    '~^/sitemap\.xml$~' => fn() => sitemap(),
    '~^/robots\.txt$~' => fn() => robots(),
];

try {
    foreach ($routes as $re => $fn) {
        if (preg_match($re, $path, $m)) { $fn($m); exit; }
    }
    // Pretty fallback: /about-us → page
    if (preg_match('~^/([\w-]+)$~', $path, $m) && row("SELECT id FROM posts WHERE type='page' AND slug=? AND status='published'", [$m[1]])) {
        page_static($m[1]); exit;
    }
    not_found();
} catch (Throwable $e) {
    http_response_code(500);
    if (!empty($CONFIG['debug'])) { echo '<pre>' . e($e) . '</pre>'; exit; }
    error_log((string) $e);
    echo 'Something went wrong. Please try again later.';
}
