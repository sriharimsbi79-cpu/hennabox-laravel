# Henna Box — notes for coding agents

Laravel 13 + MySQL app that replaces the old Lovable/React app (`sriharimsbi79-cpu/hennabox`).
Read `README.md` first: it has the build plan, the file map and the deploy steps.

- Target is **BigRock cPanel shared hosting**: PHP + MySQL only. No Node, no queue worker, no Redis on the server.
  Background work runs from the Laravel scheduler via a once-a-minute cron.
- `public/build` is committed. After changing any view, CSS or JS, run `npm run build` and commit the result.
- Every colour comes from the semantic tokens in `resources/css/app.css`; never a hard-coded hex in a view
  (a shade swatch from data is the one exception).
- Business rules (store hours, soak window, collect-by, prices, coupons, stock) must match the old app exactly.
  The numbers live in `config/hennabox.php`; write a test for every rule you implement.
- Prices, soak times and totals are calculated on the server. Never trust values posted by the browser.
- Placing an order needs Google sign-in (as in the old app). Tracking an order works without signing in.
- Icons: copy the Lucide SVG into `resources/svg/` and use `<x-icon name="..." />`.
- Never commit `.env` or secrets.
- Emails (`resources/views/mail/`) are the one place with written-out hex colours, because email programs
  cannot read CSS variables. Keep them matching the tokens in `app.css`.
- Error pages (`resources/views/errors/`) must not touch the database, session or sign-in.
