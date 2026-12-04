<?php
/**
 * DealsIndia scheduled tasks: expire ended deals/coupons, delete old expired deals, run auto-import feeds.
 *
 * Run every hour, either from the command line:
 *     php /path/to/dealsindia/cron.php
 * or over the web (cPanel "cron job" with wget/curl):
 *     https://yoursite.com/cron.php?key=YOUR_CRON_KEY   (set 'cron_key' in config.php)
 */
require __DIR__ . '/app/bootstrap.php';
require APP . '/importer.php';

if (PHP_SAPI !== 'cli') {
    $key = (string) ($_GET['key'] ?? '');
    if ($CONFIG['cron_key'] === 'change-this-cron-key' || !hash_equals((string) $CONFIG['cron_key'], $key)) { http_response_code(403); exit('Forbidden'); }
    header('Content-Type: text/plain');
}

$r = housekeeping(true);
echo date('Y-m-d H:i:s') . " Expired {$r['expired']} deal(s), deleted {$r['purged']} old deal(s).\n";

foreach (rows('SELECT * FROM feeds WHERE is_active=1') as $feed) {
    $res = run_feed($feed);
    echo "Feed \"{$feed['name']}\": {$res['message']}\n";
}
set_setting('last_cron', now());
echo "Done.\n";
