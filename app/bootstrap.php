<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('VERSION', '1.0.0');
require __DIR__ . '/icons.php';

$CONFIG = require ROOT . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Kolkata');
if (!empty($CONFIG['debug'])) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_name('dealsindia');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

/* ---------------- Base URL ---------------- */
function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        if (in_array(basename($script), ['index.php', 'cron.php'], true)) {
            $b = rtrim(str_replace('\\', '/', dirname($script)), '/');
        } else {
            // e.g. PHP built-in server reports the requested path for URLs with a file extension
            $root = str_replace('\\', '/', (string) realpath(ROOT));
            $doc = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
            $b = ($doc !== '' && str_starts_with($root, $doc)) ? substr($root, strlen($doc)) : '';
        }
        if ($b === '.' || $b === '/') $b = '';
    }
    return $b;
}
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function full_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}
function asset(string $path): string
{
    $f = ROOT . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function request_path(): string
{
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $p = rawurldecode($p);
    $b = base_path();
    if ($b !== '' && str_starts_with($p, $b)) $p = substr($p, strlen($b));
    $p = '/' . trim($p, '/');
    if ($p === '/index.php') $p = '/';
    if (str_starts_with($p, '/index.php/')) $p = substr($p, 10);
    return $p;
}

/* ---------------- Database ---------------- */
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $c = $CONFIG['db'];
    if ($c['driver'] === 'mysql') {
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
    } else {
        $dir = dirname($c['path']);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $fresh = !is_file($c['path']);
        $pdo = new PDO('sqlite:' . $c['path']);
        $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=OFF;');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    ensure_installed($pdo, $c['driver']);
    return $pdo;
}
function db_driver(): string { global $CONFIG; return $CONFIG['db']['driver']; }

function ensure_installed(PDO $pdo, string $driver): void
{
    try { $pdo->query('SELECT 1 FROM settings LIMIT 1'); return; } catch (Throwable $e) {}
    require_once APP . '/schema.php';
    foreach (schema_sql($driver) as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) { /* index may exist */ }
    }
    require_once APP . '/seed.php';
    seed_database($pdo);
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }
function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_map(fn($c) => ":$c", $cols)) . ')';
    q($sql, $data);
    return (int) db()->lastInsertId();
}
function update(string $table, array $data, int $id): void
{
    if (!$data) return;
    $set = implode(',', array_map(fn($c) => "$c=:$c", array_keys($data)));
    $data['__id'] = $id;
    q("UPDATE $table SET $set WHERE id=:__id", $data);
}
function now(): string { return date('Y-m-d H:i:s'); }

/* ---------------- Settings ---------------- */
function settings_all(bool $reload = false): array
{
    static $s = null;
    if ($s === null || $reload) {
        $s = [];
        foreach (rows('SELECT skey, svalue FROM settings') as $r) $s[$r['skey']] = $r['svalue'];
    }
    return $s;
}
function setting(string $key, $default = '') { $s = settings_all(); return (isset($s[$key]) && $s[$key] !== '') ? $s[$key] : $default; }
function set_setting(string $key, $value): void
{
    q('DELETE FROM settings WHERE skey=?', [$key]);
    q('INSERT INTO settings (skey, svalue) VALUES (?,?)', [$key, (string) $value]);
}

/* ---------------- Helpers ---------------- */
function e($s): string { return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('~[^a-z0-9]+~', '-', $s);
    $s = trim((string) $s, '-');
    return $s !== '' ? substr($s, 0, 120) : 'item';
}
function unique_slug(string $table, string $text, ?int $id = null, string $extraWhere = '', array $extraParams = []): string
{
    $base = slugify($text); $slug = $base; $i = 2;
    while (true) {
        $sql = "SELECT id FROM $table WHERE slug=?" . ($id ? ' AND id<>?' : '') . $extraWhere;
        $p = array_merge([$slug], $id ? [$id] : [], $extraParams);
        if (!val($sql, $p)) return $slug;
        $slug = $base . '-' . $i++;
    }
}
/** Indian number format: 1,23,456 */
function inr($n, bool $symbol = true): string
{
    if ($n === null || $n === '') return '';
    $n = (float) $n;
    $dec = fmod($n, 1.0) > 0.001 ? 2 : 0;
    $whole = (string) floor($n);
    $last3 = substr($whole, -3);
    $rest = substr($whole, 0, -3);
    if ($rest !== '' && $rest !== false) $last3 = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last3;
    $out = $last3 . ($dec ? '.' . str_pad((string) round(fmod($n, 1.0) * 100), 2, '0', STR_PAD_LEFT) : '');
    return ($symbol ? '₹' : '') . $out;
}
function img_url(?string $path, string $fallback = 'assets/img/placeholder.svg'): string
{
    $path = trim((string) $path);
    if ($path === '') return url($fallback);
    if (preg_match('~^(https?:)?//~i', $path) || str_starts_with($path, 'data:image/')) return $path;
    return url($path);
}
function time_ago(?string $dt): string
{
    if (!$dt) return '';
    $d = time() - strtotime($dt);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' hr ago';
    if ($d < 86400 * 30) return floor($d / 86400) . ' days ago';
    return date('j M Y', strtotime($dt));
}
function ends_in(?string $dt): string
{
    if (!$dt) return '';
    $d = strtotime($dt) - time();
    if ($d <= 0) return 'Expired';
    if ($d < 3600) return 'Ends in ' . max(1, (int) floor($d / 60)) . ' min';
    if ($d < 86400) return 'Ends in ' . floor($d / 3600) . 'h ' . floor(($d % 3600) / 60) . 'm';
    $days = (int) floor($d / 86400);
    return 'Ends in ' . $days . ' day' . ($days > 1 ? 's' : '');
}
function short_num($n): string
{
    $n = (int) $n;
    if ($n >= 100000) return round($n / 100000, 1) . 'L';
    if ($n >= 1000) return round($n / 1000, 1) . 'k';
    return (string) $n;
}
function excerpt(?string $html, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
    return mb_strlen($t) > $len ? mb_substr($t, 0, $len) . '…' : $t;
}
function redirect(string $to): never { header('Location: ' . (preg_match('~^https?://~', $to) ? $to : url($to))); exit; }
function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string) $t)) { http_response_code(419); exit('Your session expired. Please go back, refresh the page and try again.'); }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function input(string $k, $d = '') { return $_POST[$k] ?? $_GET[$k] ?? $d; }
function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function domain_of(string $url): string
{
    $h = strtolower((string) parse_url($url, PHP_URL_HOST));
    return preg_replace('/^(www\.|m\.)/', '', $h);
}

/* ---------------- Views ---------------- */
function render(string $view, array $vars = [], ?string $layout = 'layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout) include APP . '/views/' . $layout . '.php';
    else echo $content;
}
function partial(string $name, array $vars = []): void { extract($vars, EXTR_SKIP); include APP . '/views/partials/' . $name . '.php'; }

/* ---------------- Domain helpers ---------------- */
function stores_by_id(): array
{
    static $s = null;
    if ($s === null) { $s = []; foreach (rows('SELECT * FROM stores') as $r) $s[(int) $r['id']] = $r; }
    return $s;
}
function categories_by_id(): array
{
    static $c = null;
    if ($c === null) { $c = []; foreach (rows('SELECT * FROM categories ORDER BY sort_order, name') as $r) $c[(int) $r['id']] = $r; }
    return $c;
}
function store_of(array $item): ?array { return stores_by_id()[(int) ($item['store_id'] ?? 0)] ?? null; }

/**
 * Build the outgoing affiliate link for a product/coupon URL.
 * Priority: deal's own affiliate URL > store link template > store tracking parameter > global template > plain URL.
 */
function build_affiliate_url(string $productUrl, ?array $store, string $override = ''): string
{
    if (trim($override) !== '') return trim($override);
    $productUrl = trim($productUrl);
    if ($productUrl === '' && $store) $productUrl = (string) $store['website'];
    $subid = setting('affiliate_subid', '');
    $apply = function (string $tpl) use ($productUrl, $subid) {
        return strtr($tpl, ['{url}' => rawurlencode($productUrl), '{raw_url}' => $productUrl, '{subid}' => rawurlencode($subid)]);
    };
    if ($store && trim((string) $store['affiliate_template']) !== '') return $apply(trim($store['affiliate_template']));
    if ($store && trim((string) $store['affiliate_param']) !== '' && $productUrl !== '') {
        $param = ltrim(trim($store['affiliate_param']), '?&');
        $param = strtr($param, ['{subid}' => rawurlencode($subid)]);
        // replace existing same-named params (e.g. old tag=) so ours wins
        $parts = parse_url($productUrl);
        parse_str($parts['query'] ?? '', $qs);
        parse_str($param, $ours);
        $qs = array_merge($qs, $ours);
        $base = preg_replace('/[?#].*$/', '', $productUrl);
        $frag = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
        return $base . '?' . http_build_query($qs) . $frag;
    }
    $global = trim(setting('global_affiliate_template', ''));
    if ($global !== '' && $productUrl !== '') return $apply($global);
    return $productUrl;
}
function deal_out_url(array $d): string { return build_affiliate_url((string) $d['product_url'], store_of($d), (string) $d['affiliate_url']); }

/** SQL fragment for "live" (visible) deals */
function live_deal_sql(string $alias = 'd'): string
{
    return "$alias.status='published' AND ($alias.expires_at IS NULL OR $alias.expires_at > :__now) AND ($alias.starts_at IS NULL OR $alias.starts_at <= :__now)";
}

/** Periodic maintenance: expire ended deals, optionally purge old ones. Runs at most once per 10 minutes. */
function housekeeping(bool $force = false): array
{
    $last = (int) setting('last_housekeeping', '0');
    if (!$force && time() - $last < 600) return [];
    set_setting('last_housekeeping', (string) time());
    $n = now();
    $exp = q("UPDATE deals SET status='expired' WHERE status='published' AND expires_at IS NOT NULL AND expires_at < ?", [$n])->rowCount();
    q("UPDATE coupons SET is_active=0 WHERE is_active=1 AND expires_at IS NOT NULL AND expires_at < ?", [$n]);
    $purged = 0;
    $days = (int) setting('purge_expired_days', '30');
    if ($days > 0) {
        $cut = date('Y-m-d H:i:s', time() - $days * 86400);
        $purged = q("DELETE FROM deals WHERE status='expired' AND expires_at < ?", [$cut])->rowCount();
    }
    q('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return ['expired' => $exp, 'purged' => $purged];
}

function menu(string $location): array
{
    return rows('SELECT * FROM menu_items WHERE location=? AND is_active=1 ORDER BY sort_order, id', [$location]);
}
function menu_href(string $u): string { return preg_match('~^(https?:|mailto:|tel:|#)~i', $u) ? $u : url($u); }

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = max(1, min($page, $pages));
    return ['total' => $total, 'per' => $per, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $per];
}
function page_link(int $p): string
{
    $q = $_GET; $q['page'] = $p;
    return '?' . http_build_query($q);
}
