# Henna Box (Laravel)

Takeaway fresh henna hair colour ordering website, rebuilt in **Laravel + MySQL** to run on cheap **Hostinger shared hosting**.
The old Lovable app (`hennabox` repo) is the reference for every feature and rule.

**Status:** Phases 0, 1 and 3 done — design, home page, database, order tracking, Google sign-in and My account.
The order page (Phase 2) and blog (Phase 6) show "Coming soon" until their phase.

| Part | Choice |
| --- | --- |
| Language | PHP 8.3+ |
| Framework | Laravel 13 |
| Database | MySQL |
| Pages | Blade + Tailwind CSS 4 + Alpine.js |

## Build plan

1. ~~Phase 0 — Setup~~
2. ~~Phase 1 — Database: tables, seed data, models~~
3. Phase 2 — Order flow: order form, price + coupon + soak schedule, ticket + WhatsApp
4. ~~Phase 3 — Track + accounts: track page, Google sign-in, my orders~~
5. Phase 4 — Admin panel: dashboard, orders, soak plan, payments, stock, stores, shades, sizes
6. Phase 5 — Razorpay payments + webhook
7. Phase 6 — Blog, emails, SEO
8. Phase 7 — Tests, data move from Supabase, go-live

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
| `stock` | Boxes per size at `main` stock and at each store, with a low-stock level |
| `stock_moves` | Stock history: add, send, use, adjust |
| `admins` | Which users are admins. No store = owner (all stores) |
| `customer_profiles` | Customer name, phone, Ladies / Gents |
| `users` | Logins (admins with a password, customers with Google) |

Order status: `new` → `soaking` → `ready` → `collected`, or `cancelled`.
Payment status: `due`, `paid`, `refund_due`, `refunded`, `void`.

```sh
php artisan migrate                      # create the tables
php artisan db:seed                      # built-in shades, sizes, stores + empty stock (safe to run again)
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

**Before every commit that changes a view or CSS, run `npm run build` and commit `public/build`.**
Shared hosting has no Node, so the server uses the built files from the repo.
GitHub Actions checks this and runs the tests on every push.

## Deploy to Hostinger (shared plan)

One-time setup:

1. **PHP:** hPanel → Advanced → PHP Configuration → choose **PHP 8.3** (or newer).
2. **Database:** hPanel → Databases → MySQL Databases → create a database and user. Note the name, user and password.
3. **Code:** hPanel → Advanced → **Git** → add `https://github.com/sriharimsbi79-cpu/hennabox-laravel.git`, branch `main`, folder `public_html` (must be empty). For a private repo, add the deploy key hPanel shows to GitHub → repo → Settings → Deploy keys.
4. **SSH:** hPanel → Advanced → SSH Access → turn on, then connect and run:

   ```sh
   cd domains/hennabox.shop/public_html
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   nano .env                  # fill DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan hennabox:admin you@example.com --name="Your name"
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

5. **Scheduler (from Phase 2):** hPanel → Advanced → Cron Jobs → every minute:
   `cd /home/USER/domains/hennabox.shop/public_html && php artisan schedule:run`

The `.htaccess` in the project root sends every request to `public/`, so `.env`, `vendor/` and `storage/` are never reachable from the web.

Every update after that:

1. Push to `main` on GitHub.
2. hPanel → Git → **Deploy** (or turn on auto-deployment with the webhook hPanel gives).
3. Over SSH, if PHP packages or the database changed:

   ```sh
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

## Rules for anyone changing this code

- Every colour comes from the tokens in `resources/css/app.css` (`bg-primary`, `text-accent`, ...). No hard-coded hex in a view; the only exception is a shade swatch, whose colour is data.
- Prices, soak times and order totals are always worked out on the server, never trusted from the browser.
- Never commit `.env` or any secret key.
