<?php
/** First-run data: settings, menus, stores, categories, pages and removable demo content. */

function default_settings(): array
{
    return [
        'site_name' => 'DealsIndia',
        'tagline' => 'Handpicked deals from India’s favourite stores',
        'logo' => '',
        'logo_height' => '40',
        'favicon' => '',
        'contact_email' => 'hello@example.com',
        'contact_phone' => '',
        'about_short' => 'DealsIndia finds the best prices, offers and coupon codes from Amazon, Flipkart, Croma, Tata CLiQ and more, so you save money on every purchase.',
        'announcement' => '🎉 New deals added every hour — join our Telegram channel for instant alerts!',
        'announcement_link' => '',
        // theme
        'color_primary' => '#1d4ed8',
        'color_accent' => '#f97316',
        'color_success' => '#16a34a',
        'color_bg' => '#f5f7fb',
        'color_text' => '#0f172a',
        'color_header_bg' => '#ffffff',
        'color_footer_bg' => '#0b1739',
        'font_family' => 'Plus Jakarta Sans',
        'radius' => '16',
        'custom_css' => '',
        // home sections
        'home_sections' => 'hero,categories,top,latest,coupons,popular,clicked,stores,blog,news,newsletter',
        'home_per_section' => '8',
        'per_page' => '24',
        // affiliate
        'global_affiliate_template' => '',
        'affiliate_subid' => '',
        'redirect_interstitial' => '1',
        'affiliate_disclosure' => 'We may earn a small commission when you buy through links on our site, at no extra cost to you. Prices and availability are accurate as of the time shown and may change.',
        'purge_expired_days' => '30',
        // social
        'social_facebook' => '', 'social_instagram' => '', 'social_x' => '', 'social_youtube' => '',
        'social_telegram' => '', 'social_whatsapp' => '', 'social_linkedin' => '', 'social_pinterest' => '',
        // footer
        'footer_col1_title' => 'Quick Links',
        'footer_col2_title' => 'Top Categories',
        'footer_col3_title' => 'Company',
        'footer_copyright' => '© {year} DealsIndia. All rights reserved.',
        // seo
        'meta_title' => 'DealsIndia — Best Online Deals, Offers & Coupons in India',
        'meta_description' => 'Discover today’s best deals, price drops and coupon codes from Amazon, Flipkart, Croma, Reliance Digital, Tata CLiQ and more.',
        'analytics_code' => '',
        'head_code' => '',
    ];
}

function seed_database(PDO $pdo): void
{
    $now = now();
    foreach (default_settings() as $k => $v) q('INSERT INTO settings (skey, svalue) VALUES (?,?)', [$k, $v]);

    // Stores
    $stores = [
        ['Amazon', 'https://www.amazon.in', 'amazon.in,amzn.to,amzn.in', '#ff9900'],
        ['Flipkart', 'https://www.flipkart.com', 'flipkart.com,fkrt.it,dl.flipkart.com', '#2874f0'],
        ['Croma', 'https://www.croma.com', 'croma.com', '#0f9d8a'],
        ['Reliance Digital', 'https://www.reliancedigital.in', 'reliancedigital.in', '#e42529'],
        ['Samsung', 'https://www.samsung.com/in/', 'samsung.com', '#1428a0'],
        ['Tata CLiQ', 'https://www.tatacliq.com', 'tatacliq.com,luxury.tatacliq.com', '#da1c5c'],
        ['Myntra', 'https://www.myntra.com', 'myntra.com', '#ff3f6c'],
        ['Ajio', 'https://www.ajio.com', 'ajio.com', '#2c4152'],
        ['Nykaa', 'https://www.nykaa.com', 'nykaa.com,nykaafashion.com', '#fc2779'],
        ['Paytm Mall', 'https://paytmmall.com', 'paytmmall.com', '#00baf2'],
    ];
    $sid = [];
    foreach ($stores as $i => [$n, $w, $d, $c]) {
        $sid[$n] = insert('stores', ['name' => $n, 'slug' => slugify($n), 'website' => $w, 'domains' => $d, 'color' => $c, 'affiliate_param' => '', 'affiliate_template' => '', 'description' => "Latest $n deals, offers and coupon codes, verified and updated daily.", 'is_active' => 1, 'is_featured' => 1, 'sort_order' => $i, 'created_at' => $now]);
    }

    // Categories
    $cats = [
        ['Mobiles', '📱', '#6366f1'], ['Laptops', '💻', '#0ea5e9'], ['Electronics', '🎧', '#8b5cf6'],
        ['Appliances', '🔌', '#14b8a6'], ['Fashion', '👕', '#ec4899'], ['Home & Kitchen', '🏠', '#f59e0b'],
        ['Beauty', '💄', '#f43f5e'], ['Grocery', '🛒', '#22c55e'], ['Books', '📚', '#a16207'],
        ['Toys & Baby', '🧸', '#fb923c'], ['Sports & Fitness', '🏏', '#0d9488'], ['Travel', '✈️', '#2563eb'],
    ];
    $cid = [];
    foreach ($cats as $i => [$n, $ic, $c]) {
        $cid[$n] = insert('categories', ['name' => $n, 'slug' => slugify($n), 'icon' => $ic, 'color' => $c, 'description' => "Best $n deals and offers online in India.", 'sort_order' => $i, 'is_active' => 1, 'show_on_home' => 1, 'created_at' => $now]);
    }

    // Menus
    $menus = [
        'header' => [['Home', '/'], ['Today’s Deals', 'deals?sort=latest'], ['Top Deals', 'deals?sort=discount'], ['Coupons', 'coupons'], ['Stores', 'stores'], ['Blog', 'blog'], ['News & Events', 'news']],
        'footer_1' => [['All Deals', 'deals'], ['Top Discounts', 'deals?sort=discount'], ['Most Watched', 'deals?sort=popular'], ['Coupons & Offers', 'coupons'], ['Saved Deals', 'saved']],
        'footer_2' => [['Mobiles', 'category/mobiles'], ['Laptops', 'category/laptops'], ['Electronics', 'category/electronics'], ['Fashion', 'category/fashion'], ['Home & Kitchen', 'category/home-kitchen']],
        'footer_3' => [['About Us', 'page/about-us'], ['Contact Us', 'page/contact'], ['Affiliate Disclosure', 'page/affiliate-disclosure'], ['Privacy Policy', 'page/privacy-policy'], ['Terms of Use', 'page/terms']],
    ];
    foreach ($menus as $loc => $items) foreach ($items as $i => [$l, $u]) insert('menu_items', ['location' => $loc, 'label' => $l, 'url' => $u, 'new_tab' => 0, 'sort_order' => $i, 'is_active' => 1]);

    // Pages
    $site = 'DealsIndia';
    $pages = [
        ['About Us', 'about-us', "<p>$site is a free deals website that helps shoppers across India find genuine price drops, bank offers and coupon codes from trusted online stores.</p><h2>How it works</h2><p>Our team and our automated tools track prices at Amazon, Flipkart, Croma, Reliance Digital, Tata CLiQ and other stores. When we find a good deal, we list it here with the price, the discount and any coupon you need.</p><p>When you click <strong>Get Deal</strong>, you go straight to the store’s own website and buy from them. You never pay us anything.</p>"],
        ['Contact', 'contact', '<p>Have a question, found an expired deal, or want to partner with us? Send us a message and we’ll get back to you within 1–2 working days.</p>'],
        ['Affiliate Disclosure', 'affiliate-disclosure', "<p>$site participates in affiliate programmes of online stores, including the Amazon Associates programme. This means we may earn a small commission when you buy something through a link on our site.</p><p>This does not change the price you pay. Commissions help us keep $site free and allow us to keep hunting for deals.</p><p>As an Amazon Associate we earn from qualifying purchases.</p>"],
        ['Privacy Policy', 'privacy-policy', "<p>We respect your privacy. $site does not require an account to browse deals. If you subscribe to alerts or contact us, we store only the email address and message you send, and we never sell it.</p><p>When you click a deal, the store you visit may set its own cookies to track the referral. Please review each store’s privacy policy.</p>"],
        ['Terms of Use', 'terms', "<p>Prices, offers and availability are set by the stores and can change at any time. Always check the final price on the store’s page before you buy. $site is not responsible for orders, deliveries, returns or warranties; these are handled by the store.</p>"],
    ];
    foreach ($pages as [$t, $s, $c]) insert('posts', ['type' => 'page', 'title' => $t, 'slug' => $s, 'content' => $c, 'excerpt' => excerpt($c, 150), 'status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);

    seed_demo($sid, $cid);
}

/** Demo content so the site looks alive on first run. Removable from Admin → Dashboard. */
function seed_demo(array $sid, array $cid): void
{
    $now = now();
    $dir = ROOT . '/uploads/demo';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);

    $deals = [
        ['Mobiles', 'Amazon', 'Redmi Note 14 5G (8GB RAM, 128GB) — Titan Black', 'redmi note 14 5g', 17999, 24999, '📱', 1, 1],
        ['Mobiles', 'Flipkart', 'Samsung Galaxy S24 FE 5G (8GB, 256GB) — Blue', 'samsung galaxy s24 fe', 35999, 65999, '📱', 1, 1],
        ['Laptops', 'Croma', 'HP 15s Intel Core i5 13th Gen Laptop (16GB/512GB SSD)', 'hp 15s core i5', 52990, 71349, '💻', 0, 1],
        ['Laptops', 'Amazon', 'Apple MacBook Air M3 13-inch (8GB/256GB) — Midnight', 'macbook air m3', 94900, 114900, '💻', 1, 0],
        ['Electronics', 'Amazon', 'boAt Airdopes 141 ANC TWS Earbuds with 42H Playtime', 'boat airdopes 141', 1299, 4490, '🎧', 0, 1],
        ['Electronics', 'Flipkart', 'Sony WH-1000XM5 Wireless Noise Cancelling Headphones', 'sony wh-1000xm5', 24990, 34990, '🎧', 1, 0],
        ['Electronics', 'Reliance Digital', 'Samsung 108 cm (43") Crystal 4K UHD Smart TV', 'samsung 43 inch 4k tv', 27990, 47900, '📺', 0, 1],
        ['Appliances', 'Croma', 'LG 7 kg 5 Star Inverter Front Load Washing Machine', 'lg 7kg front load', 29990, 44990, '🧺', 0, 0],
        ['Appliances', 'Tata CLiQ', 'Philips Air Fryer HD9200 4.1L with Rapid Air Technology', 'philips air fryer', 6499, 9995, '🍟', 0, 1],
        ['Fashion', 'Myntra', 'Levi’s Men Slim Fit Mid-Rise Stretchable Jeans', 'levis slim fit jeans', 1499, 3599, '👖', 0, 0],
        ['Fashion', 'Ajio', 'Puma Unisex Smashic Sneakers — White', 'puma smashic', 1799, 4999, '👟', 0, 1],
        ['Home & Kitchen', 'Amazon', 'Prestige Iris 750W Mixer Grinder with 3 Jars', 'prestige iris mixer grinder', 2399, 4795, '🥣', 0, 0],
        ['Beauty', 'Nykaa', 'Minimalist 10% Niacinamide Face Serum 30ml', 'minimalist niacinamide', 549, 599, '🧴', 0, 0],
        ['Grocery', 'Amazon', 'Tata Tea Gold 1kg Pack — Rich Taste & Aroma', 'tata tea gold 1kg', 499, 720, '🍵', 0, 0],
        ['Books', 'Amazon', 'Atomic Habits by James Clear (Paperback)', 'atomic habits paperback', 399, 799, '📘', 0, 0],
        ['Sports & Fitness', 'Flipkart', 'Boldfit Yoga Mat 6mm Anti-Slip with Carry Strap', 'boldfit yoga mat', 349, 1299, '🧘', 0, 1],
    ];
    $search = [
        'Amazon' => 'https://www.amazon.in/s?k=', 'Flipkart' => 'https://www.flipkart.com/search?q=',
        'Croma' => 'https://www.croma.com/searchB?q=', 'Reliance Digital' => 'https://www.reliancedigital.in/search?q=',
        'Tata CLiQ' => 'https://www.tatacliq.com/search/?searchCategory=all&text=', 'Myntra' => 'https://www.myntra.com/',
        'Ajio' => 'https://www.ajio.com/search/?text=', 'Nykaa' => 'https://www.nykaa.com/search/result/?q=',
    ];
    $palette = ['#6366f1', '#0ea5e9', '#f97316', '#ec4899', '#14b8a6', '#8b5cf6', '#f59e0b', '#22c55e'];
    foreach ($deals as $i => [$cat, $store, $title, $kw, $price, $mrp, $icon, $featured, $hot]) {
        $c1 = $palette[$i % count($palette)];
        $file = 'uploads/demo/deal-' . ($i + 1) . '.svg';
        $short = e(mb_strimwidth($title, 0, 26, '…'));
        file_put_contents(ROOT . '/' . $file, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '" stop-opacity=".16"/><stop offset="1" stop-color="' . $c1 . '" stop-opacity=".04"/></linearGradient></defs><rect width="600" height="600" fill="#fff"/><rect width="600" height="600" fill="url(#g)"/><circle cx="300" cy="270" r="150" fill="' . $c1 . '" opacity=".12"/><text x="300" y="330" font-size="180" text-anchor="middle">' . $icon . '</text><text x="300" y="520" font-family="Arial,Helvetica,sans-serif" font-size="30" font-weight="700" fill="#334155" text-anchor="middle">' . $short . '</text></svg>');
        $hours = [5, 18, 30, 52, 72, 96, 120, 168, 240][$i % 9];
        $features = "Top-rated pick with great reviews\nFree delivery on eligible orders\nNo-cost EMI and bank offers may apply\nPrice checked " . date('j M Y');
        insert('deals', [
            'title' => $title, 'slug' => unique_slug('deals', $title), 'store_id' => $sid[$store] ?? null, 'category_id' => $cid[$cat] ?? null,
            'product_url' => ($search[$store] ?? 'https://www.amazon.in/s?k=') . rawurlencode($kw), 'affiliate_url' => '', 'image' => $file, 'gallery' => '',
            'price' => $price, 'mrp' => $mrp, 'discount' => (int) round(($mrp - $price) / $mrp * 100),
            'coupon_code' => $i % 5 === 0 ? 'SAVE10' : '', 'short_desc' => 'Limited-time price drop at ' . $store . '. Grab it before the offer ends.',
            'description' => '<p>This is <strong>demo content</strong> to show how deals look on your site. Edit or delete it from the admin panel, or remove all demo content in one click from the dashboard.</p>',
            'features' => $features, 'rating' => [4.2, 4.5, 4.1, 4.7, 4.0, 4.3][$i % 6], 'status' => 'published',
            'is_featured' => $featured, 'is_hot' => $hot, 'expires_at' => date('Y-m-d H:i:s', time() + $hours * 3600),
            'views' => [120, 940, 310, 2210, 1580, 470, 860, 205, 1320, 96, 640, 380, 150, 70, 520, 260][$i], 'clicks' => [30, 210, 64, 390, 450, 98, 170, 40, 260, 12, 150, 77, 35, 18, 140, 61][$i],
            'source' => 'manual', 'is_demo' => 1, 'created_at' => date('Y-m-d H:i:s', time() - $i * 2700), 'updated_at' => $now,
        ]);
    }

    // Coupons
    $coupons = [
        ['Amazon', 'Extra 10% off with SBI Credit Card EMI', '', '10% OFF', 'Instant discount on select products with SBI credit card EMI transactions.', 1],
        ['Flipkart', 'Flat ₹200 off on your first order above ₹999', 'FLIPNEW200', '₹200 OFF', 'Valid for new customers on the Flipkart app.', 0],
        ['Myntra', 'Get 15% off on first purchase', 'MYNTRA15', '15% OFF', 'Applicable on first order. Max discount ₹300.', 0],
        ['Ajio', 'Buy 2 get extra 20% off on fashion', 'AJIO20', '20% OFF', 'Valid on select brands and styles.', 1],
        ['Nykaa', 'Free gift on orders above ₹1499', '', 'FREE GIFT', 'Automatically added to cart on eligible orders.', 0],
        ['Croma', 'Up to ₹5,000 off on laptops with bank offers', '', 'UPTO ₹5000', 'Bank discount on HDFC, ICICI and Axis cards.', 0],
    ];
    foreach ($coupons as $i => [$st, $t, $code, $dt, $desc, $ex]) {
        insert('coupons', ['store_id' => $sid[$st] ?? null, 'title' => $t, 'code' => $code, 'discount_text' => $dt, 'description' => $desc, 'url' => '', 'expires_at' => date('Y-m-d H:i:s', time() + (3 + $i * 2) * 86400), 'is_exclusive' => $ex, 'is_verified' => 1, 'is_active' => 1, 'clicks' => 0, 'is_demo' => 1, 'created_at' => $now]);
    }

    // Slides
    $slides = [
        ['Big Savings Days are live', 'Up to 80% off on electronics, fashion & home — handpicked and verified.', 'deals?sort=discount', 'See Top Deals', ['#1d4ed8', '#7c3aed']],
        ['Smartphones at their lowest prices', 'Latest 5G phones with bank offers and no-cost EMI.', 'category/mobiles', 'Shop Mobiles', ['#f97316', '#db2777']],
        ['Fresh coupon codes, every day', 'Copy a code, open the store and save instantly.', 'coupons', 'Browse Coupons', ['#059669', '#0ea5e9']],
    ];
    foreach ($slides as $i => [$t, $s, $l, $b, [$a, $z]]) {
        $file = 'uploads/demo/slide-' . ($i + 1) . '.svg';
        file_put_contents(ROOT . '/' . $file, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 560" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $a . '"/><stop offset="1" stop-color="' . $z . '"/></linearGradient></defs><rect width="1600" height="560" fill="url(#g)"/><circle cx="1320" cy="120" r="260" fill="#fff" opacity=".08"/><circle cx="1450" cy="470" r="180" fill="#fff" opacity=".10"/><circle cx="1080" cy="420" r="90" fill="#fff" opacity=".08"/><rect x="1120" y="170" width="300" height="220" rx="28" fill="#fff" opacity=".14" transform="rotate(-8 1270 280)"/></svg>');
        insert('slides', ['title' => $t, 'subtitle' => $s, 'image' => $file, 'link' => $l, 'button_text' => $b, 'new_tab' => 0, 'sort_order' => $i, 'is_active' => 1, 'is_demo' => 1, 'created_at' => $now]);
    }

    // Blog / news / events
    $posts = [
        ['blog', 'How to spot a genuine deal (and avoid fake discounts)', 'Inflated MRPs are common. Here is a simple 3-step check we use before listing any deal.', '<p>Not every “70% off” is a real saving. Before we list a deal, we check three things:</p><ol><li><strong>Price history.</strong> Has the product sold at this price recently?</li><li><strong>Seller rating.</strong> We prefer items sold or fulfilled by the store itself.</li><li><strong>Total cost.</strong> Delivery fees and bank-offer conditions can change the final price.</li></ol><p>Use the same checks and you will rarely overpay.</p>', null, ''],
        ['blog', 'Bank offers explained: instant discount vs cashback', 'Which one actually saves you more money? A quick guide for online shoppers.', '<p>An <strong>instant discount</strong> reduces the price at checkout. <strong>Cashback</strong> arrives later, usually as store credit or to your card. Always read the minimum order value and the maximum discount cap.</p>', null, ''],
        ['blog', '5 tips to get the best price during sale season', 'Plan ahead, use wishlists and stack offers the smart way.', '<p>Add items to your cart early, compare across stores, keep your cards ready for bank offers, check exchange offers for phones, and follow our Telegram channel for flash deals.</p>', null, ''],
        ['news', 'Year-end sales announced by major online stores', 'Leading stores have announced their year-end sale dates with big discounts on electronics.', '<p>Several top online stores have announced year-end sales. Expect deep discounts on smartphones, TVs and laptops, along with bank offers. We will list the best verified deals here as soon as they go live.</p>', null, ''],
        ['news', 'New: save deals and get price alerts on DealsIndia', 'Tap the heart on any deal to save it to your list.', '<p>You can now tap the ♥ on any deal to save it. Your saved deals stay in your browser so you can come back to them any time.</p>', null, ''],
        ['event', 'Republic Day Mega Sale', 'Big savings across electronics, fashion and home from all major stores.', '<p>The Republic Day sale season brings some of the biggest discounts of the year. Bookmark this page — we will list the best deals as soon as they go live.</p>', date('Y-m-d 00:00:00', strtotime('+45 days')), 'Online — all major stores'],
        ['event', 'Weekend Flash Deals', 'Limited-time flash deals every weekend at noon.', '<p>Every weekend at 12 noon we publish a fresh set of flash deals that last only a few hours.</p>', date('Y-m-d 12:00:00', strtotime('next saturday')), 'DealsIndia'],
    ];
    foreach ($posts as $i => [$type, $t, $ex, $c, $ev, $loc]) {
        insert('posts', ['type' => $type, 'title' => $t, 'slug' => unique_slug('posts', $t), 'excerpt' => $ex, 'content' => $c, 'image' => '', 'event_date' => $ev, 'event_location' => $loc, 'status' => 'published', 'is_demo' => 1, 'published_at' => date('Y-m-d H:i:s', time() - $i * 86400), 'created_at' => $now, 'updated_at' => $now]);
    }
}

function remove_demo_content(): void
{
    foreach (['deals', 'coupons', 'slides', 'posts'] as $t) q("DELETE FROM $t WHERE is_demo=1");
    foreach (glob(ROOT . '/uploads/demo/*') ?: [] as $f) @unlink($f);
    set_setting('demo_removed', '1');
}
