<?php
/** Admin panel: auth, dashboard, generic CRUD, settings, importers. */
require_once APP . '/importer.php';
require_once APP . '/seed.php';

function admin_url(string $p = ''): string { return url('admin/' . ltrim($p, '/')); }
function admin_redirect(string $p = ''): never { redirect('admin/' . ltrim($p, '/')); }
function current_user(): ?array
{
    static $u = false;
    if ($u === false) $u = !empty($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]) : null;
    return $u;
}
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }

function admin_view(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP . '/admin_views/' . $view . '.php';
    $content = ob_get_clean();
    include APP . '/admin_views/layout.php';
}

/* ---------------- Entity definitions for the generic CRUD ---------------- */
function opts_from(string $table, string $label = 'name', string $where = '1=1'): array
{
    $o = ['' => '— None —'];
    foreach (rows("SELECT id, $label AS l FROM $table WHERE $where ORDER BY $label") as $r) $o[$r['id']] = $r['l'];
    return $o;
}

function entities(): array
{
    static $E = null;
    if ($E) return $E;
    $yesno = ['type' => 'checkbox'];
    $postFields = fn(bool $event = false, bool $page = false) => array_filter([
        'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
        'slug' => ['label' => 'URL slug', 'type' => 'slug', 'from' => 'title', 'help' => 'Leave empty to create it from the title.'],
        'excerpt' => $page ? null : ['label' => 'Short summary', 'type' => 'textarea', 'rows' => 2, 'help' => 'Shown on listing cards.'],
        'image' => ['label' => $page ? 'Banner image (optional)' : 'Cover image', 'type' => 'image'],
        'event_date' => $event ? ['label' => 'Event date & time', 'type' => 'datetime'] : null,
        'event_location' => $event ? ['label' => 'Location', 'type' => 'text', 'placeholder' => 'Online / City'] : null,
        'content' => ['label' => 'Content', 'type' => 'html'],
        'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'side' => true],
        'published_at' => $page ? null : ['label' => 'Publish date', 'type' => 'datetime', 'side' => true, 'help' => 'Leave empty for now.'],
        'meta_title' => ['label' => 'SEO title', 'type' => 'text', 'side' => true],
        'meta_desc' => ['label' => 'SEO description', 'type' => 'textarea', 'rows' => 3, 'side' => true],
    ]);
    $E = [
        'deals' => [
            'table' => 'deals', 'title' => 'Deals', 'single' => 'Deal', 'icon' => 'tag', 'order' => 'id DESC', 'search' => ['title', 'coupon_code'],
            'fields' => [
                'product_url' => ['label' => 'Product link', 'type' => 'url', 'placeholder' => 'https://www.amazon.in/dp/…', 'fetch' => true, 'help' => 'Paste a product page link and press “Fetch details” to fill in the title, image and price automatically.'],
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'slug' => ['label' => 'URL slug', 'type' => 'slug', 'from' => 'title'],
                'short_desc' => ['label' => 'Short description', 'type' => 'textarea', 'rows' => 2, 'help' => 'One line shown under the title.'],
                'price' => ['label' => 'Deal price (₹)', 'type' => 'money', 'half' => true],
                'mrp' => ['label' => 'M.R.P. / original price (₹)', 'type' => 'money', 'half' => true, 'help' => 'Discount % is calculated automatically.'],
                'image' => ['label' => 'Main image', 'type' => 'image'],
                'gallery' => ['label' => 'More images', 'type' => 'textarea', 'rows' => 3, 'help' => 'Optional. One image link per line.'],
                'features' => ['label' => 'Highlights', 'type' => 'textarea', 'rows' => 4, 'help' => 'One highlight per line.'],
                'description' => ['label' => 'Full description', 'type' => 'html'],
                'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'pending' => 'Suggested (needs review)', 'draft' => 'Draft', 'expired' => 'Expired'], 'side' => true],
                'store_id' => ['label' => 'Store', 'type' => 'select', 'options' => fn() => opts_from('stores'), 'side' => true],
                'category_id' => ['label' => 'Category', 'type' => 'select', 'options' => fn() => opts_from('categories'), 'side' => true],
                'expires_at' => ['label' => 'Offer ends', 'type' => 'datetime', 'side' => true, 'help' => 'The deal hides itself automatically after this time.', 'presets' => true],
                'starts_at' => ['label' => 'Show from (optional)', 'type' => 'datetime', 'side' => true],
                'coupon_code' => ['label' => 'Coupon code', 'type' => 'text', 'side' => true],
                'affiliate_url' => ['label' => 'Custom affiliate link', 'type' => 'url', 'side' => true, 'help' => 'Optional. Overrides the store’s affiliate settings for this deal only.'],
                'is_featured' => ['label' => 'Editor’s pick (shown next to the slider)'] + $yesno + ['side' => true],
                'is_hot' => ['label' => 'Mark as 🔥 Hot'] + $yesno + ['side' => true],
                'rating' => ['label' => 'Rating (0–5)', 'type' => 'number', 'step' => '0.1', 'side' => true],
            ],
            'list' => ['image' => 'thumb', 'title' => 'title', 'price' => 'price', 'status' => 'status', 'expires_at' => 'expires', 'views' => 'num', 'clicks' => 'num'],
            'filters' => ['status' => ['published' => 'Live', 'pending' => 'Suggested', 'draft' => 'Draft', 'expired' => 'Expired'], 'store_id' => 'stores', 'category_id' => 'categories'],
            'bulk' => ['publish' => 'Publish', 'draft' => 'Move to draft', 'expire' => 'Mark expired', 'delete' => 'Delete'],
            'view' => fn($r) => url('deal/' . $r['slug']),
        ],
        'categories' => [
            'table' => 'categories', 'title' => 'Categories', 'single' => 'Category', 'icon' => 'grid', 'order' => 'sort_order, name', 'search' => ['name'],
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                'slug' => ['label' => 'URL slug', 'type' => 'slug', 'from' => 'name'],
                'icon' => ['label' => 'Icon (emoji)', 'type' => 'text', 'half' => true, 'placeholder' => '📱', 'help' => 'Paste any emoji, e.g. 📱 💻 👕 🏠'],
                'color' => ['label' => 'Colour', 'type' => 'color', 'half' => true],
                'parent_id' => ['label' => 'Parent category', 'type' => 'select', 'options' => fn() => opts_from('categories')],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'rows' => 2],
                'sort_order' => ['label' => 'Order', 'type' => 'number', 'side' => true],
                'show_on_home' => ['label' => 'Show on home page'] + $yesno + ['side' => true, 'default' => 1],
                'is_active' => ['label' => 'Active'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['icon' => 'emoji', 'name' => 'title', 'sort_order' => 'num', 'show_on_home' => 'bool', 'is_active' => 'bool'],
            'view' => fn($r) => url('category/' . $r['slug']),
        ],
        'stores' => [
            'table' => 'stores', 'title' => 'Stores & affiliate links', 'single' => 'Store', 'icon' => 'store', 'order' => 'sort_order, name', 'search' => ['name'],
            'fields' => [
                'name' => ['label' => 'Store name', 'type' => 'text', 'required' => true],
                'slug' => ['label' => 'URL slug', 'type' => 'slug', 'from' => 'name'],
                'website' => ['label' => 'Website', 'type' => 'url', 'placeholder' => 'https://www.amazon.in'],
                'domains' => ['label' => 'Store domains', 'type' => 'text', 'placeholder' => 'amazon.in, amzn.to', 'help' => 'Comma-separated. Used to recognise this store when you paste a product link.'],
                'affiliate_param' => ['label' => 'Affiliate tracking parameter', 'type' => 'text', 'placeholder' => 'tag=yourid-21', 'help' => 'Added to every product link for this store. Amazon: <code>tag=yourid-21</code> · Flipkart: <code>affid=yourid</code> · Others: as given by the programme. You can use <code>{subid}</code>.'],
                'affiliate_template' => ['label' => 'OR: affiliate link template', 'type' => 'text', 'placeholder' => 'https://linksredirect.com/?cid=12345&source=linkkit&url={url}', 'help' => 'For networks like Cuelinks, EarnKaro, vCommission, Admitad or INRDeals. <code>{url}</code> = encoded product link, <code>{raw_url}</code> = plain link. If filled, this is used instead of the parameter above.'],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'rows' => 2],
                'logo' => ['label' => 'Logo', 'type' => 'image', 'side' => true],
                'color' => ['label' => 'Brand colour', 'type' => 'color', 'side' => true],
                'sort_order' => ['label' => 'Order', 'type' => 'number', 'side' => true],
                'is_featured' => ['label' => 'Show in “Top stores”'] + $yesno + ['side' => true, 'default' => 1],
                'is_active' => ['label' => 'Active'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['logo' => 'thumb', 'name' => 'title', 'affiliate' => 'affiliate', 'is_active' => 'bool'],
            'view' => fn($r) => url('store/' . $r['slug']),
        ],
        'coupons' => [
            'table' => 'coupons', 'title' => 'Coupons & offers', 'single' => 'Coupon', 'icon' => 'gift', 'order' => 'id DESC', 'search' => ['title', 'code'],
            'fields' => [
                'title' => ['label' => 'Offer title', 'type' => 'text', 'required' => true, 'placeholder' => 'Flat ₹200 off on first order'],
                'code' => ['label' => 'Coupon code', 'type' => 'text', 'half' => true, 'help' => 'Leave empty for “no code needed” offers.'],
                'discount_text' => ['label' => 'Badge text', 'type' => 'text', 'half' => true, 'placeholder' => '20% OFF'],
                'description' => ['label' => 'Terms / description', 'type' => 'textarea', 'rows' => 3],
                'url' => ['label' => 'Offer page link', 'type' => 'url', 'help' => 'Optional. Empty = store home page. Your affiliate settings are applied automatically.'],
                'store_id' => ['label' => 'Store', 'type' => 'select', 'options' => fn() => opts_from('stores'), 'side' => true],
                'expires_at' => ['label' => 'Expires', 'type' => 'datetime', 'side' => true, 'presets' => true],
                'is_exclusive' => ['label' => 'Exclusive'] + $yesno + ['side' => true],
                'is_verified' => ['label' => 'Verified'] + $yesno + ['side' => true, 'default' => 1],
                'is_active' => ['label' => 'Active'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['title' => 'title', 'code' => 'code', 'store_id' => 'store', 'expires_at' => 'expires', 'clicks' => 'num', 'is_active' => 'bool'],
            'filters' => ['store_id' => 'stores'],
            'bulk' => ['activate' => 'Activate', 'deactivate' => 'Deactivate', 'delete' => 'Delete'],
        ],
        'slides' => [
            'table' => 'slides', 'title' => 'Hero slider', 'single' => 'Slide', 'icon' => 'image', 'order' => 'sort_order, id',
            'fields' => [
                'image' => ['label' => 'Slide image', 'type' => 'image', 'required' => true, 'help' => 'Best size: 1600 × 560 pixels (wide banner).'],
                'title' => ['label' => 'Heading', 'type' => 'text', 'help' => 'Optional — leave empty if the text is already in your image.'],
                'subtitle' => ['label' => 'Sub-heading', 'type' => 'text'],
                'link' => ['label' => 'Link', 'type' => 'text', 'placeholder' => 'deals?sort=discount  or  https://…'],
                'button_text' => ['label' => 'Button text', 'type' => 'text', 'placeholder' => 'Shop now'],
                'sort_order' => ['label' => 'Order', 'type' => 'number', 'side' => true],
                'starts_at' => ['label' => 'Show from', 'type' => 'datetime', 'side' => true],
                'ends_at' => ['label' => 'Show until', 'type' => 'datetime', 'side' => true],
                'new_tab' => ['label' => 'Open link in new tab'] + $yesno + ['side' => true],
                'is_active' => ['label' => 'Active'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['image' => 'wide', 'title' => 'title', 'sort_order' => 'num', 'is_active' => 'bool'],
        ],
        'blog' => ['table' => 'posts', 'fixed' => ['type' => 'blog'], 'title' => 'Blog posts', 'single' => 'Post', 'icon' => 'file', 'order' => 'published_at DESC, id DESC', 'search' => ['title'], 'fields' => $postFields(), 'list' => ['image' => 'thumb', 'title' => 'title', 'status' => 'status', 'published_at' => 'date', 'views' => 'num'], 'view' => fn($r) => url('blog/' . $r['slug'])],
        'news' => ['table' => 'posts', 'fixed' => ['type' => 'news'], 'title' => 'News', 'single' => 'News item', 'icon' => 'news', 'order' => 'published_at DESC, id DESC', 'search' => ['title'], 'fields' => $postFields(), 'list' => ['image' => 'thumb', 'title' => 'title', 'status' => 'status', 'published_at' => 'date', 'views' => 'num'], 'view' => fn($r) => url('news/' . $r['slug'])],
        'events' => ['table' => 'posts', 'fixed' => ['type' => 'event'], 'title' => 'Events', 'single' => 'Event', 'icon' => 'calendar', 'order' => 'event_date DESC, id DESC', 'search' => ['title'], 'fields' => $postFields(true), 'list' => ['image' => 'thumb', 'title' => 'title', 'event_date' => 'date', 'status' => 'status'], 'view' => fn($r) => url('events/' . $r['slug'])],
        'pages' => ['table' => 'posts', 'fixed' => ['type' => 'page'], 'title' => 'Pages', 'single' => 'Page', 'icon' => 'file', 'order' => 'title', 'search' => ['title'], 'fields' => $postFields(false, true), 'list' => ['title' => 'title', 'slug' => 'link', 'status' => 'status'], 'view' => fn($r) => url('page/' . $r['slug']), 'note' => 'The page with slug <code>contact</code> automatically shows a contact form. Link pages from Menus as <code>page/your-slug</code>.'],
        'menus' => [
            'table' => 'menu_items', 'title' => 'Menus', 'single' => 'Menu link', 'icon' => 'menu', 'order' => 'location, sort_order, id',
            'fields' => [
                'location' => ['label' => 'Menu', 'type' => 'select', 'options' => ['header' => 'Header (main navigation)', 'footer_1' => 'Footer column 1', 'footer_2' => 'Footer column 2', 'footer_3' => 'Footer column 3']],
                'label' => ['label' => 'Link text', 'type' => 'text', 'required' => true],
                'url' => ['label' => 'Link', 'type' => 'text', 'required' => true, 'placeholder' => 'deals?sort=discount  ·  page/about-us  ·  https://…', 'help' => 'Site pages: <code>/</code> home, <code>deals</code>, <code>coupons</code>, <code>stores</code>, <code>blog</code>, <code>news</code>, <code>events</code>, <code>saved</code>, <code>category/slug</code>, <code>store/slug</code>, <code>page/slug</code>, or any full link.'],
                'sort_order' => ['label' => 'Order', 'type' => 'number', 'side' => true],
                'new_tab' => ['label' => 'Open in new tab'] + $yesno + ['side' => true],
                'is_active' => ['label' => 'Active'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['location' => 'menu', 'label' => 'title', 'url' => 'code', 'sort_order' => 'num', 'is_active' => 'bool'],
            'filters' => ['location' => ['header' => 'Header', 'footer_1' => 'Footer 1', 'footer_2' => 'Footer 2', 'footer_3' => 'Footer 3']],
            'note' => 'Footer column headings are set in Settings → Footer.',
        ],
        'feeds' => [
            'table' => 'feeds', 'title' => 'Auto-import feeds', 'single' => 'Feed', 'icon' => 'rss', 'order' => 'id DESC', 'admin' => true,
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true, 'placeholder' => 'Cuelinks electronics feed'],
                'url' => ['label' => 'Feed link (CSV or JSON)', 'type' => 'url', 'required' => true, 'help' => 'A product or offer feed from your affiliate network (Cuelinks, vCommission, Admitad, INRDeals…) or any CSV/JSON link.'],
                'format' => ['label' => 'Format', 'type' => 'select', 'options' => ['auto' => 'Detect automatically', 'csv' => 'CSV', 'json' => 'JSON']],
                'mapping' => ['label' => 'Column mapping (optional)', 'type' => 'textarea', 'rows' => 4, 'placeholder' => "title=Product Name\nprice=Offer Price\nproduct_url=Deep Link", 'help' => 'Common column names are detected automatically. Fields: title, product_url, affiliate_url, image, price, mrp, category, store, short_desc, description, coupon_code, expires_at, id.'],
                'store_id' => ['label' => 'Default store', 'type' => 'select', 'options' => fn() => opts_from('stores'), 'side' => true],
                'category_id' => ['label' => 'Default category', 'type' => 'select', 'options' => fn() => opts_from('categories'), 'side' => true],
                'default_days' => ['label' => 'Days to keep deals (if feed has no end date)', 'type' => 'number', 'side' => true, 'default' => 7],
                'auto_publish' => ['label' => 'Publish immediately (otherwise added as “Suggested” for you to review)'] + $yesno + ['side' => true],
                'is_active' => ['label' => 'Run automatically with cron'] + $yesno + ['side' => true, 'default' => 1],
            ],
            'list' => ['name' => 'title', 'last_run_at' => 'date', 'last_result' => 'text', 'is_active' => 'bool'],
            'row_actions' => fn($r) => '<button class="btn btn-xs btn-soft" formaction="' . admin_url('feeds/run/' . $r['id']) . '">' . icon('refresh', 14) . ' Run now</button>',
        ],
        'messages' => [
            'table' => 'messages', 'title' => 'Messages', 'single' => 'Message', 'icon' => 'inbox', 'order' => 'id DESC', 'search' => ['name', 'email', 'subject'], 'readonly' => true,
            'fields' => [], 'list' => ['is_read' => 'unread', 'name' => 'title', 'email' => 'text', 'subject' => 'text', 'created_at' => 'date'],
            'bulk' => ['read' => 'Mark as read', 'delete' => 'Delete'],
        ],
        'subscribers' => [
            'table' => 'subscribers', 'title' => 'Subscribers', 'single' => 'Subscriber', 'icon' => 'mail', 'order' => 'id DESC', 'search' => ['email'], 'readonly' => true,
            'fields' => [], 'list' => ['email' => 'title', 'created_at' => 'date'], 'bulk' => ['delete' => 'Delete'],
            'note' => '<a href="' . url('admin/subscribers/export') . '">Download all as CSV</a> to import into Mailchimp, Brevo or any email tool.',
        ],
        'users' => [
            'table' => 'users', 'title' => 'Admin users', 'single' => 'User', 'icon' => 'user', 'order' => 'id', 'admin' => true,
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                'email' => ['label' => 'Email (login)', 'type' => 'email', 'required' => true],
                'password' => ['label' => 'Password', 'type' => 'password', 'help' => 'At least 8 characters. Leave empty to keep the current password.'],
                'role' => ['label' => 'Role', 'type' => 'select', 'options' => ['admin' => 'Administrator (everything)', 'editor' => 'Editor (content only, no settings/users)'], 'side' => true],
            ],
            'list' => ['name' => 'title', 'email' => 'text', 'role' => 'text', 'last_login' => 'date'],
        ],
    ];
    return $E;
}

function entity_or_404(string $key): array
{
    $E = entities();
    if (!isset($E[$key])) { http_response_code(404); exit('Unknown section'); }
    if (!empty($E[$key]['admin']) && !is_admin()) { flash('Only administrators can open that section.', 'error'); admin_redirect(); }
    if ($key === 'users' && !is_admin()) admin_redirect();
    return $E[$key] + ['key' => $key];
}

/* ---------------- Uploads ---------------- */
function save_upload(array $f): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (code ' . $f['error'] . '). The file may be too large.');
    if ($f['size'] > 6 * 1024 * 1024) throw new RuntimeException('Image is too large (max 6 MB).');
    $info = @getimagesize($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
    $ext = $map[$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('Please upload a JPG, PNG, WEBP or GIF image.');
    $dir = 'uploads/' . date('Y/m');
    if (!is_dir(ROOT . '/' . $dir)) mkdir(ROOT . '/' . $dir, 0775, true);
    $name = slugify(pathinfo($f['name'], PATHINFO_FILENAME));
    $path = $dir . '/' . substr($name, 0, 40) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/' . $path)) throw new RuntimeException('Could not save the uploaded file. Check that the uploads folder is writable.');
    return $path;
}

/* ---------------- Dispatcher ---------------- */
function admin_dispatch(string $path): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Robots-Tag: noindex');
    $path = '/' . trim($path, '/');

    $noUsers = !val('SELECT COUNT(*) FROM users');
    if ($noUsers && $path !== '/setup') admin_redirect('setup');
    if ($path === '/setup') { admin_setup($noUsers); return; }
    if ($path === '/login') { admin_login(); return; }
    if (!current_user()) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? ''; admin_redirect('login'); }
    if (is_post()) csrf_check();
    housekeeping();

    if ($path === '/logout') { if (is_post()) { session_regenerate_id(true); $_SESSION = []; } redirect('admin/login'); }
    if ($path === '/') { admin_dashboard(); return; }
    if ($path === '/settings') { if (!is_admin()) admin_redirect(); admin_settings(); return; }
    if ($path === '/import') { admin_import(); return; }
    if ($path === '/profile') { admin_profile(); return; }
    if ($path === '/fetch' && is_post()) { json_out(product_fetch((string) input('url'))); }
    if ($path === '/upload' && is_post()) {
        try { $p = save_upload($_FILES['file'] ?? []); json_out(['ok' => (bool) $p, 'path' => $p, 'url' => $p ? url($p) : null]); }
        catch (Throwable $e) { json_out(['ok' => false, 'error' => $e->getMessage()], 400); }
    }
    if ($path === '/demo/remove' && is_post()) { remove_demo_content(); flash('Demo content removed. Your site is ready for real deals!'); admin_redirect(); }
    if ($path === '/housekeeping' && is_post()) { $r = housekeeping(true); flash("Clean-up done: {$r['expired']} deal(s) expired, {$r['purged']} old deal(s) deleted."); admin_redirect(); }
    if ($path === '/subscribers/export') {
        header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
        $o = fopen('php://output', 'w'); fputcsv($o, ['email', 'subscribed_at'], ',', '"', '\\');
        foreach (rows('SELECT email, created_at FROM subscribers ORDER BY id') as $r) fputcsv($o, [$r['email'], $r['created_at']], ',', '"', '\\');
        exit;
    }
    if ($path === '/import/sample.csv') {
        header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="dealsindia-import-sample.csv"');
        echo "title,product_url,image,price,mrp,category,store,coupon_code,expires_at,short_desc\n";
        echo "\"boAt Rockerz 450 Bluetooth Headphones\",https://www.amazon.in/dp/B07PR1CL3S,https://example.com/image.jpg,1299,3990,Electronics,Amazon,,2026-12-31 23:59,\"Up to 15 hours playback\"\n";
        exit;
    }
    if (preg_match('~^/feeds/run/(\d+)$~', $path, $m) && is_post()) {
        $f = row('SELECT * FROM feeds WHERE id=?', [(int) $m[1]]);
        if ($f) { $r = run_feed($f); flash($r['message'], $r['ok'] ? 'success' : 'error'); }
        admin_redirect('c/feeds');
    }
    if (preg_match('~^/messages/(\d+)$~', $path, $m)) {
        $msg = row('SELECT * FROM messages WHERE id=?', [(int) $m[1]]);
        if (!$msg) admin_redirect('c/messages');
        q('UPDATE messages SET is_read=1 WHERE id=?', [$msg['id']]);
        admin_view('message', ['msg' => $msg, 'title' => 'Message']);
        return;
    }
    if (preg_match('~^/c/(\w+)$~', $path, $m)) { admin_list(entity_or_404($m[1])); return; }
    if (preg_match('~^/c/(\w+)/new$~', $path, $m)) { admin_form(entity_or_404($m[1]), null); return; }
    if (preg_match('~^/c/(\w+)/bulk$~', $path, $m) && is_post()) { admin_bulk(entity_or_404($m[1])); return; }
    if (preg_match('~^/c/(\w+)/(\d+)$~', $path, $m)) { admin_form(entity_or_404($m[1]), (int) $m[2]); return; }
    if (preg_match('~^/c/(\w+)/(\d+)/delete$~', $path, $m) && is_post()) {
        $E = entity_or_404($m[1]);
        if ($E['key'] === 'users' && (int) $m[2] === (int) current_user()['id']) { flash('You cannot delete your own account.', 'error'); admin_redirect('c/users'); }
        q("DELETE FROM {$E['table']} WHERE id=?", [(int) $m[2]]);
        flash($E['single'] . ' deleted.');
        admin_redirect('c/' . $E['key']);
    }
    if (preg_match('~^/c/(\w+)/(\d+)/duplicate$~', $path, $m) && is_post()) {
        $E = entity_or_404($m[1]);
        $r = row("SELECT * FROM {$E['table']} WHERE id=?", [(int) $m[2]]);
        if ($r) {
            unset($r['id']);
            if (isset($r['title'])) $r['title'] .= ' (copy)';
            if (isset($r['slug'])) $r['slug'] = unique_slug($E['table'], ($r['title'] ?? $r['name'] ?? 'copy'));
            if (isset($r['name']) && $E['table'] !== 'users') $r['name'] .= ' (copy)';
            foreach (['views', 'clicks'] as $c) if (isset($r[$c])) $r[$c] = 0;
            if (isset($r['status']) && $E['table'] === 'deals') $r['status'] = 'draft';
            if (isset($r['external_id'])) $r['external_id'] = null;
            if (isset($r['is_demo'])) $r['is_demo'] = 0;
            if (array_key_exists('created_at', $r)) $r['created_at'] = now();
            $id = insert($E['table'], $r);
            flash('Copy created — edit it below.');
            admin_redirect('c/' . $E['key'] . '/' . $id);
        }
        admin_redirect('c/' . $E['key']);
    }
    http_response_code(404);
    admin_view('message', ['msg' => null, 'title' => 'Not found']);
}

/* ---------------- Auth ---------------- */
function admin_setup(bool $allowed): void
{
    if (!$allowed) admin_redirect('login');
    $err = '';
    if (is_post()) {
        csrf_check();
        $name = trim((string) input('name')); $email = trim((string) input('email')); $pw = (string) input('password');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter your name and a valid email address.';
        elseif (strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
        elseif ($pw !== input('password2')) $err = 'The two passwords do not match.';
        else {
            $id = insert('users', ['name' => $name, 'email' => strtolower($email), 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'created_at' => now(), 'last_login' => now()]);
            if (trim((string) input('site_name')) !== '') set_setting('site_name', trim((string) input('site_name')));
            session_regenerate_id(true);
            $_SESSION['uid'] = $id;
            flash('Welcome! Your admin account is ready. Start by adding your affiliate IDs under Stores.');
            admin_redirect();
        }
    }
    include APP . '/admin_views/setup.php';
}

function admin_login(): void
{
    if (current_user()) admin_redirect();
    $err = '';
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64);
    if (is_post()) {
        csrf_check();
        $recent = (int) val('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 900)]);
        if ($recent >= 6) $err = 'Too many failed attempts. Please wait 15 minutes and try again.';
        else {
            $u = row('SELECT * FROM users WHERE email=?', [strtolower(trim((string) input('email')))]);
            if ($u && password_verify((string) input('password'), $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $u['id'];
                q('UPDATE users SET last_login=? WHERE id=?', [now(), $u['id']]);
                q('DELETE FROM login_attempts WHERE ip=?', [$ip]);
                $to = $_SESSION['after_login'] ?? '';
                unset($_SESSION['after_login']);
                if ($to && str_starts_with($to, base_path() . '/admin')) { header('Location: ' . $to); exit; }
                admin_redirect();
            }
            insert('login_attempts', ['ip' => $ip, 'created_at' => now()]);
            usleep(400000);
            $err = 'Wrong email or password.';
        }
    }
    include APP . '/admin_views/login.php';
}

function admin_profile(): void
{
    $u = current_user();
    if (is_post()) {
        $name = trim((string) input('name'));
        $data = ['name' => $name ?: $u['name']];
        $pw = (string) input('password');
        if ($pw !== '') {
            if (!password_verify((string) input('current'), $u['password_hash'])) { flash('Your current password is not correct.', 'error'); admin_redirect('profile'); }
            if (strlen($pw) < 8) { flash('New password must be at least 8 characters.', 'error'); admin_redirect('profile'); }
            $data['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        update('users', $data, (int) $u['id']);
        flash('Profile updated.');
        admin_redirect('profile');
    }
    admin_view('profile', ['u' => $u, 'title' => 'My profile']);
}

/* ---------------- Dashboard ---------------- */
function admin_dashboard(): void
{
    $n = now();
    $live = (int) val('SELECT COUNT(*) FROM deals d WHERE ' . live_deal_sql('d'), [':__now' => $n]);
    $stats = [
        ['Live deals', $live, 'tag', 'c/deals?status=published'],
        ['Suggested — to review', (int) val("SELECT COUNT(*) FROM deals WHERE status='pending'"), 'bolt', 'c/deals?status=pending'],
        ['Ending in 24 hours', (int) val("SELECT COUNT(*) FROM deals WHERE status='published' AND expires_at BETWEEN ? AND ?", [$n, date('Y-m-d H:i:s', time() + 86400)]), 'clock', 'c/deals?status=published&sort=ending'],
        ['Store visits today', (int) val('SELECT COUNT(*) FROM clicks WHERE created_at >= ?', [date('Y-m-d 00:00:00')]), 'cursor', ''],
        ['Store visits (30 days)', (int) val('SELECT COUNT(*) FROM clicks WHERE created_at >= ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]), 'trend', ''],
        ['Deal page views', (int) val('SELECT COALESCE(SUM(views),0) FROM deals'), 'eye', ''],
        ['Subscribers', (int) val('SELECT COUNT(*) FROM subscribers'), 'mail', 'c/subscribers'],
        ['Unread messages', (int) val('SELECT COUNT(*) FROM messages WHERE is_read=0'), 'inbox', 'c/messages'],
    ];
    $days = [];
    for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i days"))] = 0;
    foreach (rows('SELECT substr(created_at,1,10) d, COUNT(*) n FROM clicks WHERE created_at >= ? GROUP BY substr(created_at,1,10)', [array_key_first($days) . ' 00:00:00']) as $r) if (isset($days[$r['d']])) $days[$r['d']] = (int) $r['n'];
    $top = rows('SELECT d.id, d.title, d.slug, d.image, d.clicks, d.views, d.status FROM deals d ORDER BY d.clicks DESC LIMIT 6');
    $ending = rows("SELECT id, title, expires_at FROM deals WHERE status='published' AND expires_at > ? ORDER BY expires_at ASC LIMIT 6", [$n]);
    $storesNoAff = rows("SELECT id, name FROM stores WHERE is_active=1 AND (affiliate_param IS NULL OR affiliate_param='') AND (affiliate_template IS NULL OR affiliate_template='') ORDER BY sort_order");
    $demo = (int) val('SELECT COUNT(*) FROM deals WHERE is_demo=1') + (int) val('SELECT COUNT(*) FROM slides WHERE is_demo=1');
    $byStore = rows('SELECT s.name, s.color, COUNT(c.id) n FROM clicks c JOIN stores s ON s.id=c.store_id WHERE c.created_at >= ? GROUP BY s.id, s.name, s.color ORDER BY n DESC LIMIT 6', [date('Y-m-d H:i:s', time() - 30 * 86400)]);
    admin_view('dashboard', compact('stats', 'days', 'top', 'ending', 'storesNoAff', 'demo', 'byStore') + ['title' => 'Dashboard']);
}

/* ---------------- CRUD ---------------- */
function admin_list(array $E): void
{
    $w = ['1=1']; $p = [];
    foreach ($E['fixed'] ?? [] as $k => $v) { $w[] = "$k=?"; $p[] = $v; }
    $s = trim((string) ($_GET['s'] ?? ''));
    if ($s !== '' && !empty($E['search'])) { $w[] = '(' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $E['search'])) . ')'; foreach ($E['search'] as $_) $p[] = "%$s%"; }
    foreach (array_keys($E['filters'] ?? []) as $fk) {
        if (($_GET[$fk] ?? '') !== '') { $w[] = "$fk=?"; $p[] = $_GET[$fk]; }
    }
    $where = implode(' AND ', $w);
    $order = $E['order'];
    if ($E['key'] === 'deals') {
        $sorts = ['ending' => 'CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END, expires_at ASC', 'clicks' => 'clicks DESC', 'views' => 'views DESC', 'discount' => 'discount DESC'];
        $order = $sorts[$_GET['sort'] ?? ''] ?? $order;
    }
    $total = (int) val("SELECT COUNT(*) FROM {$E['table']} WHERE $where", $p);
    $pg = paginate($total, 30, (int) ($_GET['page'] ?? 1));
    $items = rows("SELECT * FROM {$E['table']} WHERE $where ORDER BY $order LIMIT 30 OFFSET {$pg['offset']}", $p);
    $counts = [];
    if ($E['key'] === 'deals') foreach (rows('SELECT status, COUNT(*) n FROM deals GROUP BY status') as $r) $counts[$r['status']] = (int) $r['n'];
    admin_view('list', ['E' => $E, 'items' => $items, 'pg' => $pg, 's' => $s, 'counts' => $counts, 'title' => $E['title']]);
}

function field_options(array $f): array { $o = $f['options'] ?? []; return is_callable($o) ? $o() : $o; }

function admin_form(array $E, ?int $id): void
{
    if (!empty($E['readonly'])) admin_redirect('c/' . $E['key']);
    $item = $id ? row("SELECT * FROM {$E['table']} WHERE id=?", [$id]) : null;
    if ($id && !$item) { flash('Not found.', 'error'); admin_redirect('c/' . $E['key']); }
    if ($item && !empty($E['fixed'])) foreach ($E['fixed'] as $k => $v) if ($item[$k] !== $v) admin_redirect('c/' . $E['key']);
    $errors = [];
    if (is_post()) {
        $data = [];
        foreach ($E['fields'] as $name => $f) {
            $type = $f['type'];
            $v = $_POST[$name] ?? null;
            switch ($type) {
                case 'checkbox': $data[$name] = !empty($v) ? 1 : 0; break;
                case 'number': $data[$name] = ($v === '' || $v === null) ? (isset($f['default']) ? $f['default'] : ($name === 'rating' ? null : 0)) : (str_contains((string) ($f['step'] ?? ''), '.') ? (float) $v : (int) $v); break;
                case 'money': $data[$name] = ($v === '' || $v === null) ? null : parse_price($v); break;
                case 'select': $data[$name] = ($v === '' || $v === null) ? null : $v; break;
                case 'datetime': $data[$name] = ($v && strtotime($v)) ? date('Y-m-d H:i:s', strtotime($v)) : null; break;
                case 'image':
                    try { $up = save_upload($_FILES[$name] ?? ['error' => UPLOAD_ERR_NO_FILE]); }
                    catch (Throwable $e) { $errors[] = $f['label'] . ': ' . $e->getMessage(); $up = null; }
                    $data[$name] = $up ?: trim((string) $v);
                    if (!$up && !empty($_POST[$name . '_download']) && preg_match('~^https?://~', $data[$name])) $data[$name] = download_image($data[$name]);
                    break;
                case 'password':
                    if ((string) $v !== '') { if (strlen((string) $v) < 8) $errors[] = 'Password must be at least 8 characters.'; else $data['password_hash'] = password_hash((string) $v, PASSWORD_DEFAULT); }
                    break;
                case 'html': $data[$name] = (string) $v; break;
                default: $data[$name] = trim((string) $v);
            }
            if (!empty($f['required']) && $type !== 'password' && ($data[$name] ?? '') === '') $errors[] = $f['label'] . ' is required.';
        }
        foreach ($E['fixed'] ?? [] as $k => $v) $data[$k] = $v;
        // slugs
        foreach ($E['fields'] as $name => $f) if ($f['type'] === 'slug') {
            $src = $data[$name] !== '' ? $data[$name] : ($data[$f['from']] ?? '');
            $extra = isset($E['fixed']['type']) ? ' AND type=?' : '';
            $data[$name] = unique_slug($E['table'], $src, $id, $extra, isset($E['fixed']['type']) ? [$E['fixed']['type']] : []);
        }
        // entity specific
        if ($E['table'] === 'deals') {
            $data['discount'] = ($data['price'] && $data['mrp'] && $data['mrp'] > $data['price']) ? (int) round(($data['mrp'] - $data['price']) / $data['mrp'] * 100) : 0;
            $data['updated_at'] = now();
            if ($data['product_url'] === '' && $data['affiliate_url'] === '') $errors[] = 'Please add a product link or a custom affiliate link, so visitors have somewhere to go.';
            if ($data['status'] === 'published' && $data['expires_at'] && strtotime($data['expires_at']) < time()) { $errors[] = 'The “Offer ends” time is in the past. Change it, or set the status to Expired.'; }
        }
        if ($E['table'] === 'posts' && array_key_exists('published_at', $data) && !$data['published_at']) $data['published_at'] = $item['published_at'] ?? now();
        if ($E['table'] === 'posts') $data['updated_at'] = now();
        if ($E['table'] === 'stores') $data['domains'] = strtolower(preg_replace('/\s+/', '', $data['domains']));
        if ($E['table'] === 'users') {
            $data['email'] = strtolower($data['email']);
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
            if (val('SELECT id FROM users WHERE email=? AND id<>?', [$data['email'], $id ?: 0])) $errors[] = 'Another user already uses this email.';
            if (!$id && empty($data['password_hash'])) $errors[] = 'Please set a password for the new user.';
            unset($data['password']);
            if ($id && (int) $id === (int) current_user()['id']) $data['role'] = 'admin';
        }
        if (!$errors) {
            if ($id) update($E['table'], $data, $id);
            else {
                if (in_array($E['table'], ['deals', 'posts', 'stores', 'categories', 'coupons', 'slides', 'users', 'feeds'], true)) $data['created_at'] = now();
                if ($E['table'] === 'deals') $data += ['source' => 'manual', 'views' => 0, 'clicks' => 0];
                $id = insert($E['table'], $data);
            }
            flash($E['single'] . ' saved.');
            if (input('_next') === 'new') admin_redirect('c/' . $E['key'] . '/new');
            if (input('_next') === 'list') admin_redirect('c/' . $E['key']);
            admin_redirect('c/' . $E['key'] . '/' . $id);
        }
        $item = array_merge($item ?? [], $data, ['id' => $id]);
    }
    // prefill from importer
    if (!$item && !empty($_SESSION['prefill'][$E['key']])) { $item = $_SESSION['prefill'][$E['key']]; unset($_SESSION['prefill'][$E['key']]); }
    admin_view('form', ['E' => $E, 'item' => $item, 'id' => $id, 'errors' => $errors, 'title' => ($id ? 'Edit ' : 'Add ') . strtolower($E['single'])]);
}

function admin_bulk(array $E): void
{
    $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])));
    $act = (string) input('action');
    if (!$ids || !isset($E['bulk'][$act])) { flash('Select at least one item and an action.', 'error'); admin_redirect('c/' . $E['key']); }
    $in = implode(',', $ids);
    $t = $E['table'];
    switch ($act) {
        case 'delete': q("DELETE FROM $t WHERE id IN ($in)"); break;
        case 'publish': q("UPDATE $t SET status='published', expires_at=CASE WHEN expires_at < ? THEN NULL ELSE expires_at END WHERE id IN ($in)", [now()]); break;
        case 'draft': q("UPDATE $t SET status='draft' WHERE id IN ($in)"); break;
        case 'expire': q("UPDATE $t SET status='expired' WHERE id IN ($in)"); break;
        case 'activate': q("UPDATE $t SET is_active=1 WHERE id IN ($in)"); break;
        case 'deactivate': q("UPDATE $t SET is_active=0 WHERE id IN ($in)"); break;
        case 'read': q("UPDATE $t SET is_read=1 WHERE id IN ($in)"); break;
    }
    flash(count($ids) . ' item(s) updated.');
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    if ($back && str_contains($back, '/admin/c/' . $E['key'])) { header('Location: ' . $back); exit; }
    admin_redirect('c/' . $E['key']);
}

/* ---------------- Settings ---------------- */
function settings_schema(): array
{
    return [
        'general' => ['General', 'settings', [
            'site_name' => ['Site name', 'text'], 'tagline' => ['Tagline', 'text'],
            'logo' => ['Logo', 'image', 'Leave empty to use the built-in text logo. Best: transparent PNG, about 400 × 100 px.'],
            'logo_footer' => ['Footer logo (light version, optional)', 'image', 'Used on the dark footer. Falls back to the main logo.'],
            'logo_height' => ['Logo height (px)', 'number'], 'favicon' => ['Favicon (browser tab icon)', 'image', 'Square PNG, 64 × 64 px or larger.'],
            'about_short' => ['Short “about” text (footer)', 'textarea'],
            'announcement' => ['Announcement bar text', 'text', 'Thin bar at the very top. Leave empty to hide it.'], 'announcement_link' => ['Announcement link', 'text'],
            'contact_email' => ['Contact email', 'text'], 'contact_phone' => ['Contact phone', 'text'],
        ]],
        'appearance' => ['Appearance', 'palette', [
            'color_primary' => ['Primary colour', 'color', 'Buttons, links and highlights.'], 'color_accent' => ['Accent colour', 'color', 'Coupons, badges and call-outs.'],
            'color_success' => ['Discount / savings colour', 'color'], 'color_bg' => ['Page background', 'color'], 'color_text' => ['Text colour', 'color'],
            'color_header_bg' => ['Header background', 'color'], 'color_footer_bg' => ['Footer background', 'color'],
            'font_family' => ['Font', 'select', '', ['Plus Jakarta Sans' => 'Plus Jakarta Sans (friendly, modern)', 'Inter' => 'Inter (clean)', 'Poppins' => 'Poppins (rounded)', 'Nunito Sans' => 'Nunito Sans (soft)', 'DM Sans' => 'DM Sans (crisp)', 'Manrope' => 'Manrope (elegant)', 'Mukta' => 'Mukta (Indian feel)', 'Outfit' => 'Outfit (geometric)']],
            'radius' => ['Corner roundness (px)', 'number', '0 = square corners, 16 = soft, 24 = very round.'],
            'custom_css' => ['Custom CSS (advanced)', 'code'],
        ]],
        'home' => ['Home page', 'home', [
            'home_sections' => ['Home page sections', 'sections', 'Tick the sections to show and use the arrows to change their order.'],
            'home_per_section' => ['Deals per section', 'number'], 'per_page' => ['Deals per page on listing pages', 'number'],
        ]],
        'affiliate' => ['Affiliate & links', 'link', [
            'global_affiliate_template' => ['Fallback affiliate template (all other stores)', 'text', 'Used for any store without its own affiliate settings. Example for Cuelinks/EarnKaro-style networks: <code>https://linksredirect.com/?cid=XXXX&source=linkkit&url={url}</code>. Per-store settings are under <a href="' . url('admin/c/stores') . '">Stores</a>.'],
            'affiliate_subid' => ['Sub-ID (optional)', 'text', 'Replaces <code>{subid}</code> in your templates — handy for tracking.'],
            'redirect_interstitial' => ['Show a “Taking you to the store…” page for 1 second', 'checkbox', 'Builds trust and copies coupon codes automatically. Turn off to send visitors straight to the store.'],
            'affiliate_disclosure' => ['Affiliate disclosure text', 'textarea', 'Shown in the footer and on deal pages. Amazon and most networks require this.'],
            'purge_expired_days' => ['Delete expired deals after (days)', 'number', 'Expired deals are hidden right away and deleted after this many days. 0 = keep forever.'],
        ]],
        'social' => ['Social media', 'share', [
            'social_telegram' => ['Telegram channel link', 'text'], 'social_whatsapp' => ['WhatsApp channel/group link', 'text'], 'social_instagram' => ['Instagram', 'text'],
            'social_facebook' => ['Facebook', 'text'], 'social_x' => ['X (Twitter)', 'text'], 'social_youtube' => ['YouTube', 'text'], 'social_linkedin' => ['LinkedIn', 'text'], 'social_pinterest' => ['Pinterest', 'text'],
        ]],
        'footer' => ['Footer', 'menu', [
            'footer_col1_title' => ['Column 1 heading', 'text'], 'footer_col2_title' => ['Column 2 heading', 'text'], 'footer_col3_title' => ['Column 3 heading', 'text'],
            'footer_copyright' => ['Copyright line', 'text', '<code>{year}</code> is replaced with the current year. Footer links are managed in <a href="' . url('admin/c/menus') . '">Menus</a>.'],
        ]],
        'seo' => ['SEO & code', 'search', [
            'meta_title' => ['Home page title (Google)', 'text'], 'meta_description' => ['Home page description (Google)', 'textarea'],
            'analytics_code' => ['Analytics code (e.g. Google Analytics)', 'code', 'Paste the full &lt;script&gt; snippet.'],
            'head_code' => ['Extra code in &lt;head&gt;', 'code', 'For site verification tags, ad scripts etc.'],
        ]],
    ];
}

const HOME_SECTIONS = ['hero' => 'Hero slider & editor’s picks', 'categories' => 'Shop by category', 'top' => 'Top deals (biggest discount)', 'latest' => 'Latest deals', 'popular' => 'Most watched', 'clicked' => 'Most grabbed', 'coupons' => 'Coupons & offers', 'stores' => 'Top stores', 'blog' => 'Blog posts', 'news' => 'News & events', 'newsletter' => 'Newsletter sign-up'];

function admin_settings(): void
{
    $schema = settings_schema();
    $tab = isset($schema[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'general';
    if (is_post()) {
        $tab = isset($schema[input('tab')]) ? input('tab') : 'general';
        try {
            foreach ($schema[$tab][2] as $k => $def) {
                $type = $def[1];
                if ($type === 'image') {
                    $up = save_upload($_FILES[$k] ?? ['error' => UPLOAD_ERR_NO_FILE]);
                    set_setting($k, $up ?: trim((string) ($_POST[$k] ?? '')));
                } elseif ($type === 'checkbox') set_setting($k, !empty($_POST[$k]) ? '1' : '0');
                elseif ($type === 'sections') {
                    $order = array_filter(explode(',', (string) ($_POST['home_sections_order'] ?? '')), fn($s) => isset(HOME_SECTIONS[$s]));
                    $on = (array) ($_POST['home_sections'] ?? []);
                    set_setting($k, implode(',', array_values(array_filter($order, fn($s) => in_array($s, $on, true)))));
                } elseif ($type === 'color') {
                    $v = trim((string) ($_POST[$k] ?? ''));
                    if (preg_match('/^#[0-9a-f]{3,8}$/i', $v)) set_setting($k, $v);
                } elseif ($type === 'code' && $k === 'custom_css') set_setting($k, str_ireplace('</style', '', (string) ($_POST[$k] ?? '')));
                else set_setting($k, is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '');
            }
            flash('Settings saved.');
        } catch (Throwable $e) { flash($e->getMessage(), 'error'); }
        admin_redirect('settings?tab=' . $tab);
    }
    admin_view('settings', ['schema' => $schema, 'tab' => $tab, 'title' => 'Settings']);
}

/* ---------------- Import ---------------- */
function admin_import(): void
{
    $results = null; $stats = null;
    if (is_post()) {
        $mode = (string) input('mode');
        if ($mode === 'single') {
            $info = product_fetch((string) input('url'));
            if (!$info['ok']) { flash($info['error'] ?? 'Could not read that page.', 'error'); }
            $_SESSION['prefill']['deals'] = [
                'product_url' => $info['product_url'], 'title' => $info['title'], 'image' => $info['image'], 'gallery' => implode("\n", $info['gallery']),
                'price' => $info['price'], 'mrp' => $info['mrp'], 'short_desc' => mb_substr($info['description'], 0, 200), 'description' => $info['description'] ? '<p>' . e($info['description']) . '</p>' : '',
                'rating' => $info['rating'], 'store_id' => $info['store_id'], 'status' => 'published', 'expires_at' => date('Y-m-d H:i:s', time() + 3 * 86400),
            ];
            foreach ($info['warnings'] as $w) flash($w, 'warn');
            admin_redirect('c/deals/new');
        }
        if ($mode === 'bulk') {
            $urls = array_slice(array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s]+/', (string) input('urls'))), fn($u) => preg_match('~^https?://~', $u)))), 0, 25);
            $results = [];
            foreach ($urls as $u) {
                $info = product_fetch($u);
                if ($info['ok']) {
                    $img = $info['image'];
                    if (!empty($_POST['download_images']) && $img) $img = download_image($img);
                    $id = insert('deals', [
                        'title' => mb_substr($info['title'], 0, 290), 'slug' => unique_slug('deals', $info['title']), 'store_id' => $info['store_id'], 'category_id' => ((int) input('category_id')) ?: null,
                        'product_url' => $info['product_url'], 'affiliate_url' => '', 'image' => $img, 'gallery' => implode("\n", $info['gallery']),
                        'price' => $info['price'], 'mrp' => $info['mrp'], 'discount' => ($info['price'] && $info['mrp'] && $info['mrp'] > $info['price']) ? (int) round(($info['mrp'] - $info['price']) / $info['mrp'] * 100) : 0,
                        'short_desc' => mb_substr($info['description'], 0, 200), 'description' => $info['description'] ? '<p>' . e($info['description']) . '</p>' : '', 'rating' => $info['rating'],
                        'status' => input('status') === 'published' ? 'published' : 'pending', 'expires_at' => date('Y-m-d H:i:s', time() + max(1, (int) input('days', 3)) * 86400),
                        'source' => 'import', 'views' => 0, 'clicks' => 0, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $results[] = ['url' => $u, 'ok' => true, 'id' => $id, 'title' => $info['title'], 'price' => $info['price'], 'warn' => implode(' ', $info['warnings'])];
                } else $results[] = ['url' => $u, 'ok' => false, 'error' => $info['error'] ?? 'Failed'];
            }
        }
        if ($mode === 'csv') {
            try {
                $f = $_FILES['file'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Please choose a CSV or JSON file to upload.');
                if ($f['size'] > 30 * 1024 * 1024) throw new RuntimeException('File is too large (max 30 MB).');
                $rows = feed_rows_from_text((string) file_get_contents($f['tmp_name']), 'auto');
                $stats = import_feed_rows($rows, ['mapping' => (string) input('mapping'), 'store_id' => ((int) input('store_id')) ?: null, 'category_id' => ((int) input('category_id')) ?: null, 'auto_publish' => input('status') === 'published', 'default_days' => (int) input('days', 7), 'prefix' => 'csv', 'download_images' => !empty($_POST['download_images'])]);
            } catch (Throwable $e) { flash($e->getMessage(), 'error'); }
        }
    }
    admin_view('import', ['results' => $results, 'stats' => $stats, 'title' => 'Import deals']);
}
