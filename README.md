# DealsIndia — affiliate deals website

A complete deals & coupons website with an admin panel. Visitors browse, search and filter deals; when they click **Get Deal** they are sent to the store (Amazon, Flipkart, Croma, Reliance Digital, Samsung, Tata CLiQ, Myntra…) through **your affiliate link**, and every click is counted.

Built with plain **PHP 8.1+** and **SQLite** (MySQL also supported). No frameworks, no build step, no Composer.

---

## 1. Run it on your computer (Windows)

**Option A — XAMPP (easiest)**
1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8.1 or newer).
2. Copy the `dealsindia` folder into `C:\xampp\htdocs\`.
3. Start **Apache** in the XAMPP control panel.
4. Open **http://localhost/dealsindia/admin** and create your admin account.

**Option B — PHP only**
1. Install PHP 8.1+ (for example from windows.php.net) and make sure `pdo_sqlite`, `curl`, `gd` and `mbstring` are enabled in `php.ini`.
2. In a terminal:
   ```
   cd E:\Projects\dealsindia
   php -S localhost:8000 index.php
   ```
3. Open **http://localhost:8000/admin**.

The database is created automatically on the first visit (`data/dealsindia.sqlite`), with demo deals so you can see how everything looks.

## 2. Put it online (cPanel / Hostinger / any PHP host)

1. Upload all files (including the hidden `.htaccess` files) to `public_html` (or a sub-folder).
2. Make sure the `data/` and `uploads/` folders are **writable** (permission 755 or 775).
3. Visit `https://yoursite.com/admin` and create your admin account.
4. In `config.php` keep `'debug' => false` and change `cron_key` to a long random word.
5. Add a **cron job** that runs every hour (cPanel → Cron Jobs):
   ```
   php /home/USERNAME/public_html/cron.php
   ```
   or, if your host only allows web cron:
   ```
   wget -q -O /dev/null "https://yoursite.com/cron.php?key=YOUR_CRON_KEY"
   ```
   The cron job marks ended deals as expired, deletes old expired deals, and runs your auto-import feeds. (The site also does the expiry clean-up by itself while people visit, so it works even without cron. Feeds need cron.)

**Using MySQL instead of SQLite:** create an empty database, then in `config.php` set `'driver' => 'mysql'` and fill in host, name, user and pass. Tables are created automatically.

**Nginx:** send every request that isn't a real file to `index.php` (`try_files $uri $uri/ /index.php?$query_string;`) and deny access to `/app`, `/data` and `/config.php`.

## 3. Set up your affiliate links (important!)

Admin → **Stores & affiliate**. For each store, fill in **one** of these:

| Programme | What to enter |
|---|---|
| Amazon Associates | Tracking parameter: `tag=yourid-21` |
| Flipkart Affiliate | Tracking parameter: `affid=yourid` |
| Cuelinks / EarnKaro / INRDeals / vCommission / Admitad (link wrappers) | Link template, e.g. `https://linksredirect.com/?cid=12345&source=linkkit&url={url}` |

- `{url}` = the product link (encoded), `{raw_url}` = the product link as-is, `{subid}` = the Sub-ID from Settings.
- Any old tracking codes in a pasted link (someone else's `tag=`, `utm_…`) are removed, and your code is added.
- **Settings → Affiliate & links → Fallback template** applies to any store you haven't configured (handy with Cuelinks-type networks that cover hundreds of stores).
- A single deal can also have its own **Custom affiliate link**, which overrides everything.
- Open a store in the admin to see a **test link** showing exactly where visitors will go.

## 4. Adding deals

- **One deal:** Deals → Add deal → paste the product link → **Fetch details**. Title, image, price, M.R.P. and store are filled in automatically (from the page's product data / Open Graph tags; Amazon pages are also read directly). Check the details, set "Offer ends", save.
- **Many links:** Import deals → paste up to 25 links.
- **Spreadsheet / network export:** Import deals → upload CSV or JSON. Column names are detected automatically (title/name, url/link/deeplink, image, price/sale_price, mrp/list_price, category, store/merchant, coupon, end date, sku/id). Re-importing updates prices instead of duplicating. A sample CSV is available on the import page.
- **Automatic suggestions:** Auto-import feeds → add a CSV/JSON feed link from your affiliate network. With the cron job, new products arrive as **Suggested** deals for you to approve (or publish straight away if you prefer).

Some stores (especially Amazon) sometimes block automatic page reading with a robot check. When that happens you'll see a message, and you can type the details by hand. Every field can always be edited manually.

**Expiry:** each deal has an "Offer ends" time. After it passes, the deal disappears from listings automatically and is marked *Expired*; its page stays reachable (good for Google) with a "this deal has ended" notice and similar deals. Expired deals are deleted after the number of days set in Settings (default 30).

## 5. What the admin controls

- **Deals** — price, M.R.P. (discount % calculated), images, highlights, rich description, coupon code, store, category, start/end time, Editor's pick, Hot badge, status (Live / Suggested / Draft / Expired), bulk actions, duplicate, views and store-visit counts.
- **Coupons & offers** — codes or "no code needed" offers per store, exclusive/verified badges, expiry.
- **Categories** (emoji icon + colour), **Stores** (logo, colour, affiliate settings).
- **Hero slider** — upload banners (1600 × 560 px works best), heading, button, link, schedule.
- **Blog, News, Events, Pages** — rich text editor with image upload, SEO title/description. The page with slug `contact` shows a contact form automatically; messages arrive in **Messages**.
- **Menus** — header navigation and three footer columns.
- **Settings & theme** — site name, logo, footer logo, favicon, announcement bar, colours (with quick themes and live preview), font, corner roundness, custom CSS, home page sections (show/hide and reorder), affiliate options, social links (Telegram, WhatsApp, Instagram, Facebook, X, YouTube, LinkedIn, Pinterest), footer text, SEO and analytics code.
- **Subscribers** — newsletter sign-ups, CSV export for Mailchimp/Brevo.
- **Admin users** — administrators and editors (editors can't change settings or users).
- **Dashboard** — live deals, suggestions to review, deals ending soon, store visits per day and per store, top deals with conversion rate, and a getting-started checklist.

## 6. Visitor features

Home page with hero slider and editor's picks, shop-by-category, Top deals (biggest discount), Latest, Most watched, Most grabbed, coupons, top stores, blog and news; instant search suggestions; filters by category, store, price range, discount and "has coupon"; sorting (latest, discount, most watched, most grabbed, ending soon, price); live countdowns; "Show code" coupons that copy the code and open the store; saved deals (♥, no login needed); WhatsApp/Telegram sharing; a short "Taking you to the store…" page that copies coupon codes (can be turned off); fully mobile-friendly; SEO-friendly URLs, sitemap (`/sitemap.xml`), robots.txt and product structured data.

## 7. Before going live — checklist

- [ ] Dashboard → **Remove demo content**
- [ ] Stores → add your affiliate IDs
- [ ] Settings → logo, colours, social links, contact email
- [ ] Pages → review About, Privacy Policy, Terms and Affiliate Disclosure (Amazon requires the disclosure)
- [ ] `config.php` → `debug` false, change `cron_key`
- [ ] Set up the cron job
- [ ] Back up `data/dealsindia.sqlite` and `uploads/` regularly

## Folder overview

```
index.php          front controller (all pages)
cron.php           hourly tasks
config.php         database + settings
app/               PHP code (bootstrap, public pages, admin, importer, views)
assets/            CSS, JS, images, bundled editor
uploads/           images you upload (scripts can't run here)
data/              SQLite database (blocked from the web)
```

To reset everything to a fresh install, delete `data/dealsindia.sqlite` (and the `uploads/demo` folder).
