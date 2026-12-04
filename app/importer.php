<?php
/** Product info fetcher (from a product link) and CSV/JSON feed importer. */

function http_get(string $url, int $maxBytes = 3_000_000, int $timeout = 20): array
{
    if (!preg_match('~^https?://~i', $url)) return ['ok' => false, 'error' => 'Please enter a full link starting with http:// or https://'];
    $ch = curl_init($url);
    $buf = '';
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 8, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_ENCODING => '', CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,application/json,text/csv,*/*;q=0.8',
            'Accept-Language: en-IN,en;q=0.9',
        ],
        CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$buf, $maxBytes) { $buf .= $data; return strlen($buf) > $maxBytes ? 0 : strlen($data); },
    ]);
    curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $final = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    if ($buf === '' && $err) return ['ok' => false, 'error' => 'Could not connect: ' . $err];
    if ($code >= 400) return ['ok' => false, 'error' => "The site answered with error $code (it may block automatic fetching).", 'final_url' => $final];
    return ['ok' => true, 'body' => $buf, 'final_url' => $final ?: $url, 'code' => $code];
}

function store_for_url(string $url): ?array
{
    $host = domain_of($url);
    if ($host === '') return null;
    foreach (stores_by_id() as $s) {
        $list = array_filter(array_map('trim', explode(',', strtolower((string) $s['domains'] . ',' . domain_of((string) $s['website'])))));
        foreach ($list as $d) if ($d !== '' && ($host === $d || str_ends_with($host, '.' . $d))) return $s;
    }
    return null;
}

/** Clean product URLs: strip other people's tracking codes, shorten Amazon links to /dp/ASIN. */
function clean_product_url(string $url): string
{
    if (preg_match('~amazon\.[a-z.]+/.*?(?:/dp/|/gp/product/|/gp/aw/d/)([A-Z0-9]{10})~i', $url, $m)) {
        return 'https://' . parse_url($url, PHP_URL_HOST) . '/dp/' . strtoupper($m[1]);
    }
    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) return $url;
    parse_str($parts['query'] ?? '', $qs);
    foreach (array_keys($qs) as $k) {
        if (preg_match('/^(utm_|tag$|affid$|affExtParam|ref$|ref_$|cmpid|gclid|fbclid|affiliate|aff_|clickid|subid|psc$|linkCode|linkId|camp|creative|ascsubtag)/i', (string) $k)) unset($qs[$k]);
    }
    return ($parts['scheme'] ?? 'https') . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . ($parts['path'] ?? '/') . ($qs ? '?' . http_build_query($qs) : '');
}

function parse_price($v): ?float
{
    if ($v === null || $v === '' || is_array($v)) return null;
    $s = preg_replace('/[^\d.,]/', '', (string) $v);
    if ($s === '') return null;
    $s = str_replace(',', '', $s);
    $f = (float) $s;
    return $f > 0 ? $f : null;
}

/** Fetch a product page and pull out title, image, price, MRP, description, rating. */
function product_fetch(string $url): array
{
    $url = trim($url);
    $r = http_get($url);
    $out = ['ok' => false, 'product_url' => $url, 'title' => '', 'image' => '', 'gallery' => [], 'price' => null, 'mrp' => null, 'description' => '', 'rating' => null, 'store_id' => null, 'store' => '', 'warnings' => []];
    $finalUrl = $r['final_url'] ?? $url;
    $out['product_url'] = clean_product_url($finalUrl);
    if ($s = store_for_url($finalUrl)) { $out['store_id'] = (int) $s['id']; $out['store'] = $s['name']; }
    if (!$r['ok']) { $out['error'] = $r['error']; return $out; }
    $html = $r['body'];

    $meta = function (string $prop) use ($html): string {
        if (preg_match('~<meta[^>]+(?:property|name|itemprop)=["\']' . preg_quote($prop, '~') . '["\'][^>]*content=["\']([^"\']*)["\']~i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~<meta[^>]+content=["\']([^"\']*)["\'][^>]*(?:property|name|itemprop)=["\']' . preg_quote($prop, '~') . '["\']~i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return '';
    };

    // 1) JSON-LD Product
    if (preg_match_all('~<script[^>]+application/ld\+json[^>]*>(.*?)</script>~is', $html, $mm)) {
        foreach ($mm[1] as $json) {
            $data = json_decode(html_entity_decode(trim($json), ENT_QUOTES, 'UTF-8'), true);
            if (!$data) $data = json_decode(trim($json), true);
            if (!$data) continue;
            $stack = [$data];
            while ($stack) {
                $n = array_pop($stack);
                if (!is_array($n)) continue;
                $type = $n['@type'] ?? '';
                if ((is_string($type) && strcasecmp($type, 'Product') === 0) || (is_array($type) && in_array('Product', $type, true))) {
                    $out['title'] = $out['title'] ?: trim((string) ($n['name'] ?? ''));
                    $img = $n['image'] ?? '';
                    if (is_array($img)) { $imgs = array_values(array_filter(array_map(fn($i) => is_array($i) ? ($i['url'] ?? '') : $i, isset($img['url']) ? [$img] : $img))); $img = $imgs[0] ?? ''; $out['gallery'] = array_slice($imgs, 1, 6); }
                    $out['image'] = $out['image'] ?: (string) $img;
                    $out['description'] = $out['description'] ?: trim(strip_tags((string) ($n['description'] ?? '')));
                    $offers = $n['offers'] ?? [];
                    if (isset($offers[0])) $offers = $offers[0];
                    $out['price'] = $out['price'] ?? parse_price($offers['price'] ?? $offers['lowPrice'] ?? null);
                    if (!empty($offers['highPrice']) && parse_price($offers['highPrice']) > ($out['price'] ?? 0)) $out['mrp'] = $out['mrp'] ?? parse_price($offers['highPrice']);
                    $rv = $n['aggregateRating']['ratingValue'] ?? null;
                    if ($rv) $out['rating'] = round((float) $rv, 1);
                }
                foreach ($n as $v) if (is_array($v)) $stack[] = $v;
            }
        }
    }

    // 2) Amazon page markup
    if (str_contains(domain_of($finalUrl), 'amazon.')) {
        if (!$out['title'] && preg_match('~id="productTitle"[^>]*>\s*(.*?)\s*</span>~is', $html, $m)) $out['title'] = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        if (!$out['image'] && preg_match('~id="landingImage"[^>]*data-old-hires="([^"]+)"~i', $html, $m)) $out['image'] = $m[1];
        if (!$out['image'] && preg_match('~data-a-dynamic-image="\{&quot;(https://[^&]+)&quot;~i', $html, $m)) $out['image'] = $m[1];
        if ($out['price'] === null && preg_match('~class="a-price[^"]*priceToPay[^"]*".*?class="a-offscreen">([^<]+)<~is', $html, $m)) $out['price'] = parse_price($m[1]);
        if ($out['price'] === null && preg_match('~class="a-price-whole">([\d,]+)~', $html, $m)) $out['price'] = parse_price($m[1]);
        if ($out['mrp'] === null && preg_match('~(?:M\.R\.P\.|List Price)[^<]*<[^>]*>.*?class="a-offscreen">([^<]+)<~is', $html, $m)) $out['mrp'] = parse_price($m[1]);
        if ($out['mrp'] === null && preg_match('~class="a-price a-text-price"[^>]*>\s*<span class="a-offscreen">([^<]+)<~is', $html, $m)) $out['mrp'] = parse_price($m[1]);
        if (preg_match('~(captcha|Type the characters you see)~i', $html) && !$out['title']) $out['warnings'][] = 'Amazon showed a robot check. Please fill in the details by hand, or try again later.';
    }

    // 3) Open Graph / meta fallbacks
    $out['title'] = $out['title'] ?: $meta('og:title') ?: $meta('twitter:title');
    if (!$out['title'] && preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m)) $out['title'] = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
    $out['image'] = $out['image'] ?: $meta('og:image') ?: $meta('twitter:image') ?: $meta('og:image:secure_url');
    $out['description'] = $out['description'] ?: $meta('og:description') ?: $meta('description');
    $out['price'] = $out['price'] ?? parse_price($meta('product:price:amount') ?: $meta('og:price:amount') ?: $meta('price'));
    if ($out['mrp'] !== null && $out['price'] !== null && $out['mrp'] <= $out['price']) $out['mrp'] = null;

    // tidy
    $out['title'] = trim(preg_replace('/\s+/', ' ', preg_replace('/\s*[:|\-–]\s*(Amazon\.in|Flipkart\.com|Buy.*Online.*)$/i', '', $out['title'])));
    $out['description'] = mb_substr(trim(preg_replace('/\s+/', ' ', $out['description'])), 0, 1500);
    if ($out['image'] && str_starts_with($out['image'], '//')) $out['image'] = 'https:' . $out['image'];
    $out['ok'] = $out['title'] !== '';
    if (!$out['ok']) $out['error'] = 'Could not read product details from this page. The store may block automatic fetching — you can still enter the details by hand.';
    if ($out['ok'] && $out['price'] === null) $out['warnings'][] = 'Price not found — please enter it by hand.';
    return $out;
}

/** Download a remote image into uploads/ and return the local path (or the original URL on failure). */
function download_image(string $url): string
{
    if (!preg_match('~^https?://~i', $url)) return $url;
    $r = http_get($url, 8_000_000, 25);
    if (!$r['ok']) return $url;
    $info = @getimagesizefromstring($r['body']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) return $url;
    $dir = 'uploads/' . date('Y/m');
    if (!is_dir(ROOT . '/' . $dir)) mkdir(ROOT . '/' . $dir, 0775, true);
    $path = $dir . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
    file_put_contents(ROOT . '/' . $path, $r['body']);
    return $path;
}

/* ---------------- Feeds ---------------- */
const FEED_ALIASES = [
    'title' => ['title', 'name', 'product_name', 'product_title', 'productname', 'item_name'],
    'product_url' => ['url', 'link', 'product_url', 'producturl', 'product_link', 'landing_url', 'landing_page', 'deeplink', 'deep_link'],
    'affiliate_url' => ['affiliate_url', 'affiliate_link', 'aff_url', 'aff_link', 'tracking_url', 'tracking_link', 'buy_url'],
    'image' => ['image', 'image_url', 'imageurl', 'image_link', 'img', 'img_url', 'thumbnail', 'picture', 'large_image'],
    'price' => ['price', 'sale_price', 'offer_price', 'selling_price', 'special_price', 'final_price', 'deal_price', 'current_price'],
    'mrp' => ['mrp', 'original_price', 'list_price', 'regular_price', 'retail_price', 'strike_price', 'old_price', 'max_price'],
    'category' => ['category', 'category_name', 'product_category', 'categories'],
    'store' => ['store', 'store_name', 'merchant', 'merchant_name', 'advertiser', 'advertiser_name', 'retailer', 'shop'],
    'short_desc' => ['short_desc', 'short_description', 'summary', 'subtitle'],
    'description' => ['description', 'desc', 'long_description', 'details'],
    'coupon_code' => ['coupon', 'coupon_code', 'code', 'promo_code'],
    'expires_at' => ['expires_at', 'expiry', 'expiry_date', 'end_date', 'valid_till', 'valid_until', 'end_time'],
    'id' => ['id', 'external_id', 'sku', 'product_id', 'asin', 'item_id', 'offer_id'],
];

function feed_rows_from_text(string $text, string $format): array
{
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    if ($format === 'json' || ($format === 'auto' && in_array(ltrim($text)[0] ?? '', ['[', '{'], true))) {
        $data = json_decode($text, true);
        if (!is_array($data)) throw new RuntimeException('The feed is not valid JSON.');
        if (!array_is_list($data)) {
            foreach (['products', 'items', 'data', 'deals', 'offers', 'results', 'entries'] as $k) if (isset($data[$k]) && is_array($data[$k])) { $data = $data[$k]; break; }
            if (!array_is_list($data)) { foreach ($data as $v) if (is_array($v) && array_is_list($v)) { $data = $v; break; } }
        }
        return array_values(array_filter($data, 'is_array'));
    }
    $fh = fopen('php://temp', 'r+'); fwrite($fh, $text); rewind($fh);
    $first = fgets($fh); rewind($fh);
    $delim = substr_count((string) $first, "\t") > substr_count((string) $first, ',') ? "\t" : (substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',');
    $head = fgetcsv($fh, 0, $delim, '"', '\\');
    if (!$head) throw new RuntimeException('The CSV file is empty.');
    $head = array_map(fn($h) => trim((string) $h), $head);
    $rows = [];
    while (($r = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
        if ($r === [null]) continue;
        $rows[] = array_combine($head, array_pad(array_slice($r, 0, count($head)), count($head), ''));
    }
    fclose($fh);
    return $rows;
}

function feed_map_row(array $row, array $custom): array
{
    $norm = [];
    foreach ($row as $k => $v) $norm[strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $k)))] = is_array($v) ? (isset($v[0]) && !is_array($v[0]) ? $v[0] : ($v['url'] ?? json_encode($v))) : $v;
    $out = [];
    foreach (FEED_ALIASES as $field => $aliases) {
        if (!empty($custom[$field])) { $ck = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $custom[$field])); $out[$field] = trim((string) ($norm[$ck] ?? '')); continue; }
        foreach ($aliases as $a) if (isset($norm[$a]) && trim((string) $norm[$a]) !== '') { $out[$field] = trim((string) $norm[$a]); break; }
    }
    return $out;
}

function parse_mapping(string $txt): array
{
    $m = [];
    foreach (preg_split('/[\r\n]+/', $txt) as $line) if (str_contains($line, '=')) { [$a, $b] = array_map('trim', explode('=', $line, 2)); if ($a !== '' && $b !== '') $m[$a] = $b; }
    return $m;
}

/** Import rows into deals. Returns stats. */
function import_feed_rows(array $rows, array $opt): array
{
    $stats = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    $custom = parse_mapping((string) ($opt['mapping'] ?? ''));
    $catsByName = [];
    foreach (categories_by_id() as $c) $catsByName[strtolower($c['name'])] = (int) $c['id'];
    $storesByName = [];
    foreach (stores_by_id() as $s) $storesByName[strtolower($s['name'])] = (int) $s['id'];
    $days = max(1, (int) ($opt['default_days'] ?? 7));
    $prefix = $opt['prefix'] ?? 'csv';
    foreach (array_slice($rows, 0, 5000) as $i => $raw) {
        $r = feed_map_row($raw, $custom);
        if (empty($r['title']) || (empty($r['product_url']) && empty($r['affiliate_url']))) { $stats['skipped']++; continue; }
        $url = $r['product_url'] ?? '';
        $storeId = null;
        if (!empty($r['store'])) $storeId = $storesByName[strtolower($r['store'])] ?? null;
        if (!$storeId && $url) $storeId = store_for_url($url)['id'] ?? null;
        if (!$storeId) $storeId = $opt['store_id'] ?: null;
        $catId = null;
        if (!empty($r['category'])) {
            $last = strtolower(trim((string) preg_split('~\s*[>/|]\s*~', $r['category'])[count(preg_split('~\s*[>/|]\s*~', $r['category'])) - 1]));
            $catId = $catsByName[strtolower($r['category'])] ?? $catsByName[$last] ?? null;
        }
        if (!$catId) $catId = $opt['category_id'] ?: null;
        $price = parse_price($r['price'] ?? null);
        $mrp = parse_price($r['mrp'] ?? null);
        if ($mrp !== null && $price !== null && $mrp < $price) $mrp = null;
        $ext = $prefix . ':' . (!empty($r['id']) ? $r['id'] : substr(sha1($url ?: $r['affiliate_url']), 0, 20));
        $exp = !empty($r['expires_at']) && strtotime($r['expires_at']) ? date('Y-m-d H:i:s', strtotime($r['expires_at'])) : date('Y-m-d H:i:s', time() + $days * 86400);
        $data = [
            'title' => mb_substr($r['title'], 0, 290), 'store_id' => $storeId, 'category_id' => $catId,
            'product_url' => $url ? clean_product_url($url) : '', 'affiliate_url' => $r['affiliate_url'] ?? '',
            'image' => $r['image'] ?? '', 'price' => $price, 'mrp' => $mrp,
            'discount' => ($price && $mrp && $mrp > $price) ? (int) round(($mrp - $price) / $mrp * 100) : 0,
            'coupon_code' => mb_substr($r['coupon_code'] ?? '', 0, 80),
            'short_desc' => mb_substr(excerpt($r['short_desc'] ?? '', 240), 0, 490),
            'expires_at' => $exp, 'updated_at' => now(),
        ];
        if (!empty($r['description'])) $data['description'] = '<p>' . e(mb_substr(strip_tags($r['description']), 0, 3000)) . '</p>';
        try {
            $existing = row('SELECT id, status FROM deals WHERE external_id=?', [$ext]);
            if ($existing) {
                if ($existing['status'] === 'expired') $data['status'] = !empty($opt['auto_publish']) ? 'published' : 'pending';
                unset($data['title']);
                update('deals', $data, (int) $existing['id']);
                $stats['updated']++;
            } else {
                $data += ['slug' => unique_slug('deals', $r['title']), 'status' => !empty($opt['auto_publish']) ? 'published' : 'pending', 'source' => 'feed', 'external_id' => $ext, 'created_at' => now(), 'views' => 0, 'clicks' => 0];
                if (!empty($opt['download_images']) && $data['image']) $data['image'] = download_image($data['image']);
                insert('deals', $data);
                $stats['added']++;
            }
        } catch (Throwable $e) {
            if (count($stats['errors']) < 5) $stats['errors'][] = 'Row ' . ($i + 2) . ': ' . $e->getMessage();
        }
    }
    return $stats;
}

function run_feed(array $feed): array
{
    try {
        $r = http_get((string) $feed['url'], 40_000_000, 90);
        if (!$r['ok']) throw new RuntimeException($r['error']);
        $rows = feed_rows_from_text($r['body'], $feed['format'] ?: 'auto');
        $stats = import_feed_rows($rows, ['mapping' => $feed['mapping'], 'store_id' => $feed['store_id'], 'category_id' => $feed['category_id'], 'auto_publish' => $feed['auto_publish'], 'default_days' => $feed['default_days'], 'prefix' => 'feed' . $feed['id']]);
        $msg = "Added {$stats['added']}, updated {$stats['updated']}, skipped {$stats['skipped']}" . ($stats['errors'] ? ' · ' . implode('; ', $stats['errors']) : '');
    } catch (Throwable $e) {
        $stats = null; $msg = 'Failed: ' . $e->getMessage();
    }
    update('feeds', ['last_run_at' => now(), 'last_result' => mb_substr($msg, 0, 490)], (int) $feed['id']);
    return ['ok' => $stats !== null, 'message' => $msg];
}
