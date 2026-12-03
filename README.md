# Henna Box (Laravel)

Takeaway fresh henna hair colour ordering website, rebuilt in **Laravel + MySQL** to run on cheap **BigRock cPanel shared hosting**.
The old Lovable app (`hennabox` repo) is the reference for every feature and rule.

**Status:** Phases 0–4 and 6 done — design, home page, database, order page, tracking, Google sign-in, My account, admin panel, blog, emails, SEO and error pages.
Left: Razorpay online payment (Phase 5) and going live on BigRock (Phase 7). There is no old data to move.

| Part | Choice |
| --- | --- |
| Language | PHP 8.3+ |
| Framework | Laravel 13 |
| Database | MySQL |
| Pages | Blade + Tailwind CSS 4 + Alpine.js |

## Build plan

1. ~~Phase 0 — Setup~~
2. ~~Phase 1 — Database: tables, seed data, models~~
3. ~~Phase 2 — Order flow: order form, price + coupon + soak schedule, ticket + WhatsApp~~
4. ~~Phase 3 — Track + accounts: track page, Google sign-in, my orders~~
5. ~~Phase 4 — Admin panel: dashboard, orders, soak plan, payments, stock, stores, shades, sizes~~
6. Phase 5 — Razorpay payments + webhook
7. ~~Phase 6 — Blog, emails, SEO~~
8. Phase 7 — Go live on BigRock, switch the domain (no old data to move)

## Where things are

| What | Where |
| --- | --- |
| Business settings (hours, soak rules, fee, WhatsApp, built-in shades / sizes / stores) | `config/hennabox.php` |
| Catalog + money / time helpers | `app/Support/Catalog.php` |
| Colours and fonts (design tokens) | `resources/css/app.css` |
| Site layout, header, footer, tab bar | `resources/views/components/layouts/site.blade.php`, `resources/views/partials/` |
| Home page | `resources/views/home.blade.php` |
| Icons (Lucide SVGs) | `resources/svg/`, used as `<x-icon name="house" class="size-5" />` |
| Routes | `routes/web.php` |
| Database tables | `database/migrations/` |
| Models (Order, Store, Shade, BoxSize, Coupon, Stock, StockMove, Admin, CustomerProfile) | `app/Models/` |
| Fixed value lists (order status, payment status, ...) | `app/Enums/` |
| Seed data (built-in catalog, empty stock) | `database/seeders/` |
| Make an admin login | `app/Console/Commands/MakeAdmin.php` |
| Track page | `app/Http/Controllers/TrackController.php`, `resources/views/track.blade.php` |
| Order status wording | `app/Support/TrackingText.php`, `resources/views/partials/order-status.blade.php` |
| Google sign-in | `app/Http/Controllers/Auth/GoogleController.php` |
| My account (details, my orders) | `app/Http/Controllers/AccountController.php`, `resources/views/account.blade.php` |
| Orders remembered in this browser | `app/Support/RecentOrders.php` (encrypted cookie, last 5 orders + phone) |
| Admin pages | `app/Http/Controllers/Admin/`, `resources/views/admin/`, layout `resources/views/components/layouts/admin.blade.php` |
| Order status changes (soak, ready, cancel, paid, refunded) | `app/Services/OrderWorkflow.php` |
| Stock changes (add, send, correct, use) | `app/Services/StockService.php` |
| Admin sums, soak groups, CSV | `app/Support/AdminReports.php` |
| Blog | `app/Support/Blog.php`, `resources/blog/`, `resources/views/blog/` |
| Emails | `app/Mail/`, `app/Services/OrderMailer.php`, `resources/views/mail/` |
| Sitemap, robots.txt | `app/Http/Controllers/SeoController.php` |
| Error pages | `resources/views/errors/` |
| Admin access (admin / owner only) | `app/Http/Middleware/EnsureAdmin.php`, `EnsureOwner.php`, `app/Support/AdminScope.php` |

## Admin panel (`/admin`)

Sign in at `/admin/login` with email and password. Make the first owner login on the server:
`php artisan hennabox:admin you@example.com --name="Your name"`. After that the owner adds staff on the **Staff** page.

| Page | Who | What |
| --- | --- | --- |
| Dashboard | all | Orders today, soak now, soaking, ready, money collected today, past collect-by, low stock, next to soak |
| Orders | all | Search (name, phone, ref), date range, payment and status filters; Start soaking → Mark ready → Mark collected, Mark paid, Cancel |
| Soak plan | all | Boxes to mix, grouped by time and shade, with "Start all"; what is soaking now |
| Payments | all | Collected / counter / online / due by day, counter payments to collect, refunds to give, CSV download, Razorpay key check (owner) |
| Box stock | all (owner changes) | Count per size at main stock and each store; add, send to a store, correct a count, warning level; history |
| Stores, Shades, Box sizes | owner | Add, edit, open / close, hide; delete a store (archived if it has orders) |
| Staff | owner | Who can sign in to the admin panel, owner or one store |

Store staff only ever see and change their own store's orders and stock. The owner can look at all stores or pick one in the top bar.
Dashboard, Orders and Soak plan reload every minute (not while someone is typing).

Rules (as in the old app):

- An order only moves forward: new → soaking → ready → collected. Active orders can be cancelled.
- An online order that is not paid yet cannot start soaking.
- Starting to soak uses one box of that size from the store's stock. This is never blocked; a count below zero shows "count is off".
- Cancelling a paid order sets "refund due"; cancelling an unpaid one sets "no payment". Refunds are marked done by hand.
- Sending boxes to a store needs enough boxes in main stock. Stock rows start "not counted yet" with a warning level of 10.

"Forgot password" sends a reset link by email, so it needs `MAIL_*` set in `.env`.

## Order page (`/order`)

Four steps, as in the old app: shade (and Ladies / Gents) → box size and in-store application → pickup store and soak time → name, phone, payment and coupon.
Placing the order needs Google sign-in, as before: a guest's choices are kept while they sign in, and the page opens again at the last step.
The server works out the price, coupon discount, soak start, ready time and collect-by time; nothing typed in the browser is trusted.
After ordering, the ticket page shows the reference with "Track", "WhatsApp the store" and "Copy order details".

| Rule | Where |
| --- | --- |
| Soak start / ready / collect-by times | `app/Services/SoakSchedule.php` (tests: `tests/Feature/SoakScheduleTest.php`) |
| Price, in-store fee, coupons | `app/Services/Pricing.php` |
| Placing the order (checks, reference `HB-XXXXXX`, account details, email) | `app/Services/OrderPlacer.php` |
| Page and ticket | `app/Http/Controllers/OrderController.php`, `resources/views/order/`, `resources/js/order-form.js` |

"Pay online" shows "Coming soon" until the Razorpay keys are in `.env` (Phase 5).

## Blog, emails, SEO

- **Blog (Messy Look):** each post is a Markdown file in `resources/blog/`. How to write one: `resources/blog/README.md`. No posts yet, like the old site.
- **Emails** (new — the old site sent none except password emails):
  - "Ready to collect" when the store marks an order ready.
  - "Order received" — the order page (Phase 2) sends it.
  - Admin "set a new password".
  Every order belongs to a signed-in customer, so the email goes to their Google address. Emails wait in a queue and the scheduler sends them every minute, so the cron job must be set up.
- **SEO:** every page has a title, description, share preview (`public/images/og-image.jpg`) and canonical link; the home page tells Google about the stores and opening hours; `/sitemap.xml` and `/robots.txt` are built from `APP_URL`. Admin, account and sign-in pages are not indexed.
- **Error pages:** `resources/views/errors/` — 404, 500, page expired, too many tries, maintenance. They work even when the database is down.

## Tracking and accounts

- **Track:** the customer enters the order reference and the phone number used for the order. Both must match. The phone is never put in the link; after a successful lookup this browser remembers it, so `/track?ref=HB-XXXXXX` opens straight away next time. Open orders refresh every minute. Lookups are limited to 10 a minute per visitor.
- **Sign in:** Google only, as before. The first sign-in creates the account. Orders placed in this browser are added to the account when their phone number matches.
- **My account:** name, phone and Ladies / Gents; the current order; all orders, with "Order again".

To turn on Google sign-in, in Google Cloud Console create an OAuth client ID (type "Web application") with the authorised redirect URI `https://hennabox.shop/auth/google/callback`, then put `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`. Until then the sign-in page says it is not set up yet.

## Database

Same tables and ids as the old Supabase database, so data can be copied across (Phase 7).

| Table | Holds |
| --- | --- |
| `stores` | Pickup stores. Id is a slug (`siva-saloon`). `archived` = closed, kept for old orders |
| `shades` | Henna colours. Id is the name (`Dark Brown`) |
| `box_sizes` | Small / Medium / Large: grams, price (rupees), description |
| `coupons` | Codes (stored in capitals), flat or percent, minimum order |
| `orders` | Every order: ref `HB-XXXXXX`, customer, shade, size, store, soak times, money, payment, status |
| `stock` | Boxes per size at `main` stock and at each store, with a low-stock level (default 10) |
| `stock_moves` | Stock history: add, send, use, adjust |
| `admins` | Which users are admins. No store = owner (all stores) |
| `customer_profiles` | Customer name, phone, Ladies / Gents |
| `users` | Logins (admins with a password, customers with Google) |

Order status: `new` → `soaking` → `ready` → `collected`, or `cancelled`.
Payment status: `due`, `paid`, `refund_due`, `refunded`, `void`.

```sh
php artisan migrate                      # create the tables
php artisan db:seed                      # built-in shades, sizes and stores (safe to run again)
php artisan hennabox:admin you@example.com --name="Your name"            # owner login
php artisan hennabox:admin staff@example.com --store=siva-saloon         # store admin login
```

## Run on your computer

Needs PHP 8.3+, Composer and Node 22.

```sh
composer install
cp .env.example .env        # for local use set DB_CONNECTION=sqlite, APP_DEBUG=true
php artisan key:generate
php artisan migrate
npm install
npm run dev                 # in one terminal
php artisan serve           # in another, open http://localhost:8000
php artisan test
```

Pretend data for trying it out (never on the live site): `php artisan db:seed --class=DemoSeeder`.
Logins, password `demo-password`: `owner@demo.test` (owner), `siva@demo.test` (store staff), `lakshmi@demo.test` (customer: sign in at `/admin/login`, then open `/account`).

**Screenshots without a computer:** GitHub → Actions → **Screenshots** → Run workflow. Phone and desktop pictures of every page land on the `screenshots` branch.

**Before every commit that changes a view or CSS, run `npm run build` and commit `public/build`.**
Shared hosting has no Node, so the server uses the built files from the repo.
GitHub Actions checks this and runs the tests on every push.

## Deploy to BigRock (cPanel shared hosting)

BigRock Linux hosting uses **cPanel**. Below, `USER` is your cPanel username (BigRock: `sa1792a1`; the home folder is `/home1/sa1792a1`, not `/home/...`).

One-time setup:

1. **Domain:** if `hennabox.shop` was bought somewhere else, point its nameservers to the two BigRock gives in the welcome email. Wait until the domain opens the BigRock default page.
2. **PHP:** cPanel → **Select PHP Version** (or **MultiPHP Manager**) → choose **PHP 8.3** or newer for the domain.
   Under *Extensions* make sure these are ticked: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `dom`, `ctype`, `fileinfo`, `curl`, `intl`, `bcmath`.
3. **Database:** cPanel → **MySQL Database Wizard** → create a database and a user, give the user **All privileges**.
   cPanel adds your username in front, so the names look like `USER_hennabox`. Note the full names and the password.
4. **Code:** cPanel → **File Manager** → *Settings* → tick **Show Hidden Files** → open `public_html` → select everything in it and delete it (Git needs an empty folder).
   Then cPanel → **Git Version Control** → **Create**:
   - Clone URL: `https://github.com/sriharimsbi79-cpu/hennabox-laravel.git`
   - Repository Path: `public_html`
   - If the repo is private: cPanel → **SSH Access** → *Manage SSH Keys* → generate a key, copy the public key to GitHub → repo → Settings → **Deploy keys**, and use the clone URL `git@github.com:sriharimsbi79-cpu/hennabox-laravel.git` instead.
5. **SSH:** cPanel → **SSH Access** (or **Terminal**). If it is off, ask BigRock support to turn on SSH. Then run:

   ```sh
   cd ~/public_html
   php -v                     # must say 8.3 or newer. If not, see "PHP path" below.
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   nano .env                  # fill DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL, MAIL_*, GOOGLE_*
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan hennabox:admin you@example.com --name="Your name"
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

   **PHP path:** on cPanel the `php` command over SSH can be an older version than the website uses.
   If `php -v` is below 8.3, use the full path everywhere instead of `php` — one of these exists:
   `/opt/cpanel/ea-php83/root/usr/bin/php` or `/opt/alt/php83/usr/bin/php` (check with `ls`).
   If `composer` is not found, run `curl -sS https://getcomposer.org/installer | php` once and use `php composer.phar install ...`.

6. **SSL:** cPanel → **SSL/TLS Status** → **Run AutoSSL**. Wait until the domain shows a green lock, then open `https://hennabox.shop`.
7. **Scheduler (needed for emails):** cPanel → **Cron Jobs** → *Once Per Minute* (`* * * * *`), command:
   `cd /home1/sa1792a1/public_html && php artisan schedule:run >> /dev/null 2>&1`
   (use the full PHP path from step 5 if plain `php` was too old).
8. **Email:** cPanel → **Email Accounts** → create `orders@hennabox.shop`. In `.env`: `MAIL_HOST=mail.hennabox.shop`, `MAIL_PORT=465`, `MAIL_USERNAME=orders@hennabox.shop`, `MAIL_PASSWORD=...`.
   Run `php artisan config:cache`, then test with
   `php artisan tinker --execute="Mail::raw('Test', fn (\$m) => \$m->to('you@example.com')->subject('Henna Box test'));"`.
9. **Google sign-in:** in Google Cloud Console add `https://hennabox.shop/auth/google/callback` as an authorised redirect URI, and put the client ID and secret in `.env`. Without this nobody can place an order.

The `.htaccess` in the project root sends every request to `public/`, so `.env`, `vendor/` and `storage/` are never reachable from the web.
Only `/.well-known/` (used by AutoSSL to renew the certificate) is left alone.

### No terminal? Deploy from cPanel only (works on a phone)

If cPanel **Terminal** will not open (for example on a phone browser), skip step 5 above. The repo has `.cpanel.yml` and `scripts/deploy.sh`, which do the same work when you press **Deploy HEAD Commit** in cPanel → **Git Version Control**.

1. Do steps 1–4 (domain, PHP 8.3, database, clone into `public_html`).
2. cPanel → **File Manager** → `public_html` (Show Hidden Files on) → copy `.env.example` to `.env` → **Edit** it and fill `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL`, `MAIL_PASSWORD`, `GOOGLE_*`.
3. Still in File Manager, open `storage/app` → **+ File** → `first-admin.txt` → edit it to two lines: your email on line 1, a password (8+ characters) on line 2. The script uses it once and deletes it.
4. **Git Version Control** → *Manage* → **Pull or Deploy** → **Deploy HEAD Commit**.
5. Open `storage/logs/deploy.log` in File Manager. The last line must say `Deploy finished OK`. If it says `STOP`, the line above it tells you what to fix; fix it and deploy again.

The script installs the PHP packages, creates the app key (once), creates the tables, adds the starting data, makes the owner login and rebuilds the caches. The same button is the update step later.

Every update after that:

1. Push to `main` on GitHub.
2. cPanel → **Git Version Control** → *Manage* → **Pull or Deploy** tab → **Update from Remote**.
3. Over SSH, if PHP packages or the database changed:

   ```sh
   cd ~/public_html
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

   If only views or code changed, `php artisan view:cache && php artisan route:cache` is enough.

## Rules for anyone changing this code

- Every colour comes from the tokens in `resources/css/app.css` (`bg-primary`, `text-accent`, ...). No hard-coded hex in a view; the only exception is a shade swatch, whose colour is data.
- Prices, soak times and order totals are always worked out on the server, never trusted from the browser.
- Never commit `.env` or any secret key.
