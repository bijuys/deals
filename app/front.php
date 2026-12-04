<?php
/** Public site controllers. */

const SORTS = [
    'latest' => ['Latest', 'd.created_at DESC'],
    'discount' => ['Biggest discount', 'd.discount DESC, d.created_at DESC'],
    'popular' => ['Most watched', 'd.views DESC'],
    'clicked' => ['Most grabbed', 'd.clicks DESC'],
    'ending' => ['Ending soon', 'CASE WHEN d.expires_at IS NULL THEN 1 ELSE 0 END, d.expires_at ASC'],
    'price_asc' => ['Price: low to high', 'CASE WHEN d.price IS NULL THEN 1 ELSE 0 END, d.price ASC'],
    'price_desc' => ['Price: high to low', 'd.price DESC'],
];

/** Find live deals. Filters: q, category(slug|id), store (slug|id|array), min, max, off, coupon, featured, hot, ids, sort, limit, offset, exclude */
function find_deals(array $f, bool $countOnly = false)
{
    $w = [live_deal_sql('d')];
    $p = [':__now' => now()];
    if (!empty($f['q'])) {
        foreach (array_slice(preg_split('/\s+/', trim((string) $f['q'])), 0, 6) as $i => $word) {
            $w[] = "(d.title LIKE :q$i OR d.short_desc LIKE :q$i)";
            $p[":q$i"] = '%' . $word . '%';
        }
    }
    if (!empty($f['category'])) {
        $cat = is_numeric($f['category']) ? row('SELECT * FROM categories WHERE id=?', [$f['category']]) : row('SELECT * FROM categories WHERE slug=?', [$f['category']]);
        $ids = $cat ? array_merge([(int) $cat['id']], array_map('intval', array_column(rows('SELECT id FROM categories WHERE parent_id=?', [$cat['id']]), 'id'))) : [0];
        $w[] = 'd.category_id IN (' . implode(',', $ids) . ')';
    }
    if (!empty($f['store'])) {
        $list = (array) $f['store'];
        $ids = [];
        foreach ($list as $s) {
            $id = is_numeric($s) ? (int) $s : (int) val('SELECT id FROM stores WHERE slug=?', [$s]);
            if ($id) $ids[] = $id;
        }
        $w[] = 'd.store_id IN (' . ($ids ? implode(',', $ids) : '0') . ')';
    }
    if (isset($f['min']) && $f['min'] !== '') { $w[] = 'd.price >= :min'; $p[':min'] = (float) $f['min']; }
    if (isset($f['max']) && $f['max'] !== '') { $w[] = 'd.price <= :max'; $p[':max'] = (float) $f['max']; }
    if (!empty($f['off'])) { $w[] = 'd.discount >= :off'; $p[':off'] = (int) $f['off']; }
    if (!empty($f['coupon'])) $w[] = "d.coupon_code IS NOT NULL AND d.coupon_code <> ''";
    if (!empty($f['featured'])) $w[] = 'd.is_featured = 1';
    if (!empty($f['hot'])) $w[] = 'd.is_hot = 1';
    if (!empty($f['exclude'])) { $w[] = 'd.id <> :ex'; $p[':ex'] = (int) $f['exclude']; }
    if (isset($f['ids'])) {
        $ids = array_filter(array_map('intval', (array) $f['ids']));
        $w[] = 'd.id IN (' . ($ids ? implode(',', $ids) : '0') . ')';
    }
    $where = implode(' AND ', $w);
    if ($countOnly) return (int) val("SELECT COUNT(*) FROM deals d WHERE $where", $p);
    $order = SORTS[$f['sort'] ?? 'latest'][1] ?? SORTS['latest'][1];
    $limit = (int) ($f['limit'] ?? 24);
    $offset = (int) ($f['offset'] ?? 0);
    return rows("SELECT d.* FROM deals d WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset", $p);
}

function active_stores(): array { return array_values(array_filter(stores_by_id(), fn($s) => (int) $s['is_active'] === 1)); }
function active_categories(): array { return array_values(array_filter(categories_by_id(), fn($c) => (int) $c['is_active'] === 1)); }

function live_coupons(array $f = []): array
{
    $w = ['c.is_active=1', '(c.expires_at IS NULL OR c.expires_at > ?)'];
    $p = [now()];
    if (!empty($f['store'])) { $w[] = 'c.store_id=?'; $p[] = (int) $f['store']; }
    $limit = (int) ($f['limit'] ?? 200);
    return rows('SELECT c.* FROM coupons c WHERE ' . implode(' AND ', $w) . " ORDER BY c.is_exclusive DESC, c.created_at DESC LIMIT $limit", $p);
}

function not_found(): void
{
    http_response_code(404);
    render('404', ['title' => 'Page not found', 'deals' => find_deals(['sort' => 'discount', 'limit' => 4])]);
}

/* ---------------- Pages ---------------- */
function page_home(): void
{
    $n = max(4, (int) setting('home_per_section', '8'));
    $slides = rows('SELECT * FROM slides WHERE is_active=1 AND (starts_at IS NULL OR starts_at<=?) AND (ends_at IS NULL OR ends_at>?) ORDER BY sort_order, id', [now(), now()]);
    $sections = array_filter(array_map('trim', explode(',', setting('home_sections', 'hero,categories,top,latest'))));
    $catCounts = [];
    foreach (rows('SELECT category_id, COUNT(*) n FROM deals d WHERE ' . live_deal_sql('d') . ' GROUP BY category_id', [':__now' => now()]) as $r) $catCounts[(int) $r['category_id']] = (int) $r['n'];
    render('home', [
        'sections' => $sections,
        'slides' => $slides,
        'featured' => find_deals(['featured' => 1, 'sort' => 'latest', 'limit' => 3]),
        'top' => find_deals(['sort' => 'discount', 'limit' => $n]),
        'latest' => find_deals(['sort' => 'latest', 'limit' => $n]),
        'popular' => find_deals(['sort' => 'popular', 'limit' => $n]),
        'clicked' => find_deals(['sort' => 'clicked', 'limit' => $n]),
        'coupons' => live_coupons(['limit' => 6]),
        'categories' => array_filter(active_categories(), fn($c) => (int) $c['show_on_home'] === 1),
        'catCounts' => $catCounts,
        'stores' => array_filter(active_stores(), fn($s) => (int) $s['is_featured'] === 1),
        'posts' => rows("SELECT * FROM posts WHERE type='blog' AND status='published' ORDER BY published_at DESC LIMIT 3"),
        'news' => rows("SELECT * FROM posts WHERE type IN ('news','event') AND status='published' ORDER BY COALESCE(event_date, published_at) DESC LIMIT 4"),
        'liveCount' => find_deals([], true),
        'is_home' => true,
    ]);
}

function page_deals(array $preset = []): void
{
    $f = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'category' => $preset['category'] ?? ($_GET['category'] ?? ''),
        'store' => $preset['store'] ?? array_filter((array) ($_GET['store'] ?? [])),
        'min' => $_GET['min'] ?? '', 'max' => $_GET['max'] ?? '',
        'off' => (int) ($_GET['off'] ?? 0),
        'coupon' => !empty($_GET['coupon']),
        'sort' => isset(SORTS[$_GET['sort'] ?? '']) ? $_GET['sort'] : ($preset['sort'] ?? 'latest'),
    ];
    $category = null;
    if ($f['category']) {
        $category = row('SELECT * FROM categories WHERE slug=? OR id=?', [$f['category'], (int) $f['category']]);
        if (!$category && isset($preset['category'])) { not_found(); return; }
    }
    $per = max(6, (int) setting('per_page', '24'));
    $total = find_deals($f, true);
    $pg = paginate($total, $per, (int) ($_GET['page'] ?? 1));
    $deals = find_deals($f + ['limit' => $per, 'offset' => $pg['offset']]);
    $title = $category ? $category['name'] . ' Deals' : ($f['q'] !== '' ? 'Results for “' . $f['q'] . '”' : (SORTS[$f['sort']][0] === 'Latest' ? 'All Deals' : SORTS[$f['sort']][0] . ' Deals'));
    render('deals', compact('f', 'deals', 'pg', 'category', 'title') + [
        'store' => $preset['store_row'] ?? null,
        'meta_desc' => $category ? ($category['description'] ?: '') : '',
        'preset' => $preset,
    ]);
}

function page_deal(string $slug): void
{
    $d = row("SELECT * FROM deals WHERE slug=? AND status IN ('published','expired')", [$slug]);
    if (!$d) { not_found(); return; }
    $seen = $_SESSION['seen'] ?? [];
    if (!in_array((int) $d['id'], $seen, true)) {
        q('UPDATE deals SET views=views+1 WHERE id=?', [$d['id']]);
        $seen[] = (int) $d['id']; $_SESSION['seen'] = array_slice($seen, -200);
    }
    $expired = $d['status'] === 'expired' || ($d['expires_at'] && strtotime($d['expires_at']) < time());
    $related = find_deals(['category' => $d['category_id'] ?: 0, 'exclude' => $d['id'], 'sort' => 'discount', 'limit' => 8]);
    if (count($related) < 4) $related = array_merge($related, find_deals(['exclude' => $d['id'], 'sort' => 'popular', 'limit' => 8 - count($related)]));
    $store = store_of($d);
    $category = categories_by_id()[(int) $d['category_id']] ?? null;
    $coupons = $store ? live_coupons(['store' => $store['id'], 'limit' => 3]) : [];
    render('deal', [
        'd' => $d, 'store' => $store, 'category' => $category, 'related' => $related, 'expired' => $expired, 'coupons' => $coupons,
        'title' => $d['title'], 'meta_desc' => $d['short_desc'] ?: excerpt($d['description']), 'og_image' => img_url($d['image']),
    ]);
}

function page_stores(): void
{
    $counts = [];
    foreach (rows('SELECT store_id, COUNT(*) n FROM deals d WHERE ' . live_deal_sql('d') . ' GROUP BY store_id', [':__now' => now()]) as $r) $counts[(int) $r['store_id']] = (int) $r['n'];
    $ccounts = [];
    foreach (rows('SELECT store_id, COUNT(*) n FROM coupons WHERE is_active=1 AND (expires_at IS NULL OR expires_at > ?) GROUP BY store_id', [now()]) as $r) $ccounts[(int) $r['store_id']] = (int) $r['n'];
    render('stores', ['stores' => active_stores(), 'counts' => $counts, 'ccounts' => $ccounts, 'title' => 'All Stores']);
}

function page_store(string $slug): void
{
    $s = row('SELECT * FROM stores WHERE slug=? AND is_active=1', [$slug]);
    if (!$s) { not_found(); return; }
    $per = max(6, (int) setting('per_page', '24'));
    $f = ['store' => [$s['id']], 'sort' => isset(SORTS[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'latest', 'q' => trim((string) ($_GET['q'] ?? ''))];
    $total = find_deals($f, true);
    $pg = paginate($total, $per, (int) ($_GET['page'] ?? 1));
    render('store', ['s' => $s, 'deals' => find_deals($f + ['limit' => $per, 'offset' => $pg['offset']]), 'pg' => $pg, 'f' => $f, 'coupons' => live_coupons(['store' => $s['id']]), 'title' => $s['name'] . ' Deals & Coupons', 'meta_desc' => $s['description']]);
}

function page_coupons(): void
{
    $storeId = (int) ($_GET['store'] ?? 0);
    $coupons = live_coupons(['store' => $storeId ?: null]);
    $withCoupons = array_unique(array_column(live_coupons(), 'store_id'));
    render('coupons', ['coupons' => $coupons, 'storeId' => $storeId, 'stores' => array_filter(active_stores(), fn($s) => in_array($s['id'], $withCoupons)), 'title' => 'Coupons & Offers']);
}

function page_posts(string $type): void
{
    $labels = ['blog' => 'Blog', 'news' => 'News', 'event' => 'Events'];
    $per = 9;
    if ($type === 'news') {
        // News & events hub
        $total = (int) val("SELECT COUNT(*) FROM posts WHERE type='news' AND status='published'");
        $pg = paginate($total, $per, (int) ($_GET['page'] ?? 1));
        $posts = rows("SELECT * FROM posts WHERE type='news' AND status='published' ORDER BY published_at DESC LIMIT $per OFFSET {$pg['offset']}");
        $events = rows("SELECT * FROM posts WHERE type='event' AND status='published' AND (event_date IS NULL OR event_date >= ?) ORDER BY event_date ASC LIMIT 6", [date('Y-m-d 00:00:00')]);
        render('posts', ['type' => $type, 'posts' => $posts, 'events' => $events, 'pg' => $pg, 'title' => 'News & Events']);
        return;
    }
    if ($type === 'event') {
        $up = rows("SELECT * FROM posts WHERE type='event' AND status='published' AND (event_date IS NULL OR event_date >= ?) ORDER BY event_date ASC", [date('Y-m-d 00:00:00')]);
        $past = rows("SELECT * FROM posts WHERE type='event' AND status='published' AND event_date < ? ORDER BY event_date DESC LIMIT 12", [date('Y-m-d 00:00:00')]);
        render('posts', ['type' => $type, 'posts' => $up, 'past' => $past, 'events' => [], 'pg' => null, 'title' => 'Events']);
        return;
    }
    $total = (int) val('SELECT COUNT(*) FROM posts WHERE type=? AND status=\'published\'', [$type]);
    $pg = paginate($total, $per, (int) ($_GET['page'] ?? 1));
    $posts = rows("SELECT * FROM posts WHERE type=? AND status='published' ORDER BY published_at DESC LIMIT $per OFFSET {$pg['offset']}", [$type]);
    render('posts', ['type' => $type, 'posts' => $posts, 'events' => [], 'pg' => $pg, 'title' => $labels[$type]]);
}

function page_post(string $type, string $slug): void
{
    $p = row("SELECT * FROM posts WHERE type=? AND slug=? AND status='published'", [$type, $slug]);
    if (!$p) { not_found(); return; }
    q('UPDATE posts SET views=views+1 WHERE id=?', [$p['id']]);
    $more = rows("SELECT * FROM posts WHERE type=? AND status='published' AND id<>? ORDER BY published_at DESC LIMIT 3", [$type, $p['id']]);
    render('post', ['p' => $p, 'more' => $more, 'deals' => find_deals(['sort' => 'discount', 'limit' => 4]), 'title' => $p['meta_title'] ?: $p['title'], 'meta_desc' => $p['meta_desc'] ?: ($p['excerpt'] ?: excerpt($p['content'])), 'og_image' => $p['image'] ? img_url($p['image']) : null]);
}

function page_static(string $slug): void
{
    $p = row("SELECT * FROM posts WHERE type='page' AND slug=? AND status='published'", [$slug]);
    if (!$p) { not_found(); return; }
    $sent = false; $errors = [];
    if ($slug === 'contact' && is_post()) {
        csrf_check();
        $name = trim((string) input('name')); $email = trim((string) input('email')); $msg = trim((string) input('message'));
        if (!empty($_POST['website'])) { $sent = true; } // honeypot
        elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5) $errors[] = 'Please enter your name, a valid email and a message.';
        else {
            insert('messages', ['name' => mb_substr($name, 0, 150), 'email' => $email, 'subject' => mb_substr(trim((string) input('subject')), 0, 250), 'message' => mb_substr($msg, 0, 5000), 'is_read' => 0, 'created_at' => now()]);
            $sent = true;
        }
    }
    render('page', ['p' => $p, 'sent' => $sent, 'errors' => $errors, 'title' => $p['meta_title'] ?: $p['title'], 'meta_desc' => $p['meta_desc'] ?: excerpt($p['content'])]);
}

function page_saved(): void { render('saved', ['title' => 'Saved Deals']); }

/* ---------------- Outbound ---------------- */
function log_click(?int $deal, ?int $coupon, ?int $store): void
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp/', $ua)) return;
    insert('clicks', ['deal_id' => $deal, 'coupon_id' => $coupon, 'store_id' => $store, 'referrer' => mb_substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 500), 'created_at' => now()]);
}

function go_deal(int $id): void
{
    $d = row('SELECT * FROM deals WHERE id=?', [$id]);
    if (!$d) { not_found(); return; }
    $target = deal_out_url($d);
    if (!preg_match('~^https?://~i', $target)) { redirect('deal/' . $d['slug']); }
    q('UPDATE deals SET clicks=clicks+1 WHERE id=?', [$id]);
    log_click($id, null, $d['store_id'] ? (int) $d['store_id'] : null);
    outbound($target, store_of($d), $d['coupon_code'] ?? '');
}

function go_coupon(int $id): void
{
    $c = row('SELECT * FROM coupons WHERE id=?', [$id]);
    if (!$c) { not_found(); return; }
    $store = store_of($c);
    $target = build_affiliate_url((string) $c['url'], $store);
    if (!preg_match('~^https?://~i', $target)) { redirect('coupons'); }
    q('UPDATE coupons SET clicks=clicks+1 WHERE id=?', [$id]);
    log_click(null, $id, $c['store_id'] ? (int) $c['store_id'] : null);
    outbound($target, $store, $c['code'] ?? '');
}

function outbound(string $target, ?array $store, string $code): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer-when-downgrade');
    if (setting('redirect_interstitial', '1') !== '1' || isset($_GET['direct'])) {
        header('Location: ' . $target, true, 302); exit;
    }
    render('redirect', ['target' => $target, 'store' => $store, 'code' => $code, 'title' => 'Taking you to ' . ($store['name'] ?? 'the store')], null);
}

/* ---------------- Actions & API ---------------- */
function action_subscribe(): void
{
    if (!is_post()) redirect('/');
    csrf_check();
    $email = trim((string) input('email'));
    $ok = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    if ($ok && !val('SELECT id FROM subscribers WHERE email=?', [$email])) insert('subscribers', ['email' => $email, 'created_at' => now()]);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) json_out(['ok' => $ok, 'message' => $ok ? 'You’re subscribed! Watch your inbox for the best deals.' : 'Please enter a valid email address.']);
    flash($ok ? 'You’re subscribed! Watch your inbox for the best deals.' : 'Please enter a valid email address.', $ok ? 'success' : 'error');
    redirect($_SERVER['HTTP_REFERER'] ?? '/');
}

function deal_json(array $d): array
{
    $s = store_of($d);
    return ['id' => (int) $d['id'], 'title' => $d['title'], 'url' => url('deal/' . $d['slug']), 'go' => url('go/' . $d['id']), 'image' => img_url($d['image']), 'price' => $d['price'] !== null ? inr($d['price']) : '', 'mrp' => $d['mrp'] ? inr($d['mrp']) : '', 'discount' => (int) $d['discount'], 'store' => $s['name'] ?? ''];
}

function api_deals(): void
{
    $ids = array_slice(array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? '')))), 0, 100);
    ob_start();
    foreach (find_deals(['ids' => $ids, 'limit' => 100]) as $d) partial('deal-card', ['d' => $d]);
    json_out(['html' => ob_get_clean()]);
}

function api_suggest(): void
{
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) json_out(['items' => []]);
    $items = array_map('deal_json', find_deals(['q' => $q, 'sort' => 'popular', 'limit' => 6]));
    $cats = array_map(fn($c) => ['name' => $c['name'], 'url' => url('category/' . $c['slug'])], rows('SELECT name, slug FROM categories WHERE is_active=1 AND name LIKE ? LIMIT 3', ['%' . $q . '%']));
    $stores = array_map(fn($s) => ['name' => $s['name'], 'url' => url('store/' . $s['slug'])], rows('SELECT name, slug FROM stores WHERE is_active=1 AND name LIKE ? LIMIT 3', ['%' . $q . '%']));
    json_out(['items' => $items, 'categories' => $cats, 'stores' => $stores]);
}

function sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $u = [full_url(''), full_url('deals'), full_url('coupons'), full_url('stores'), full_url('blog'), full_url('news'), full_url('events')];
    foreach (active_categories() as $c) $u[] = full_url('category/' . $c['slug']);
    foreach (active_stores() as $s) $u[] = full_url('store/' . $s['slug']);
    foreach (find_deals(['limit' => 5000]) as $d) $u[] = full_url('deal/' . $d['slug']);
    foreach (rows("SELECT type, slug FROM posts WHERE status='published'") as $p) {
        $u[] = full_url(['blog' => 'blog/', 'news' => 'news/', 'event' => 'events/', 'page' => 'page/'][$p['type']] . $p['slug']);
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($u as $l) echo '<url><loc>' . e($l) . '</loc></url>';
    echo '</urlset>';
}
function robots(): void
{
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /go/\nSitemap: " . full_url('sitemap.xml') . "\n";
}
