// Screenshots of every page with demo data (GitHub workflow "Screenshots").
// Needs the site running at BASE with DemoSeeder data.
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const OUT = process.env.OUT || 'shots';
mkdirSync(OUT, { recursive: true });

const phone = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true };
const desktop = { viewport: { width: 1280, height: 860 }, deviceScaleFactor: 1 };

const errors = [];

async function shot(page, name, { full = true } = {}) {
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(300);
    await page.screenshot({ path: `${OUT}/${name}.png`, fullPage: full });
    console.log('saved', name);
}

async function run(device, tag) {
    const browser = await chromium.launch();
    const ctx = await browser.newContext({ ...device, locale: 'en-IN', timezoneId: 'Asia/Kolkata' });
    const page = await ctx.newPage();
    page.on('console', (m) => m.type() === 'error' && errors.push(`${tag} ${page.url()}: ${m.text()}`));
    page.on('pageerror', (e) => errors.push(`${tag} ${page.url()}: ${e.message}`));
    const go = async (path) => {
        const r = await page.goto(BASE + path);
        if (r && r.status() >= 500) errors.push(`${tag} ${path}: HTTP ${r.status()}`);
    };

    // Public pages (guest).
    await go('/'); await shot(page, `${tag}-01-home`);
    await go('/order'); await shot(page, `${tag}-02-order-step1`);
    await page.click('text=Dark Brown'); await page.click('button:has-text("Next")'); await shot(page, `${tag}-03-order-step2`, { full: false });
    await page.click('button:has-text("Next")');
    await page.selectOption('#f-store', 'siva-saloon'); await shot(page, `${tag}-04-order-step3`);
    await page.click('button:has-text("Next")'); await shot(page, `${tag}-05-order-step4`);
    await go('/track'); await shot(page, `${tag}-06-track-empty`, { full: false });
    await page.fill('#t-ref', 'HB-DEMO01'); await page.fill('#t-phone', '9876543210');
    await Promise.all([page.waitForNavigation(), page.click('button:has-text("Track")')]);
    await shot(page, `${tag}-07-track-order`);
    await go('/auth'); await shot(page, `${tag}-08-sign-in`, { full: false });
    await go('/blog'); await shot(page, `${tag}-09-blog`, { full: false });
    await go('/no-such-page'); await shot(page, `${tag}-10-not-found`, { full: false });

    if (tag === 'phone') {
        await go('/'); await page.click('button[aria-label="Open menu"]'); await shot(page, `${tag}-11-menu`, { full: false });
    }

    // Customer signed in (demo customer has a password, so the admin sign-in form works for it).
    await go('/admin/login');
    if (tag === 'phone') await shot(page, `${tag}-20-admin-login`, { full: false });
    await page.fill('#a-email', 'lakshmi@demo.test'); await page.fill('#a-pass', 'demo-password');
    await Promise.all([page.waitForNavigation(), page.click('button:has-text("Sign in")')]);
    await go('/account'); await shot(page, `${tag}-12-account`);
    await go('/order/HB-DEMO01'); await shot(page, `${tag}-13-ticket`);
    await go('/order'); await shot(page, `${tag}-14-order-signed-in`, { full: false });
    await ctx.clearCookies();

    // Owner admin.
    await go('/admin/login');
    await page.fill('#a-email', 'owner@demo.test'); await page.fill('#a-pass', 'demo-password');
    await Promise.all([page.waitForNavigation(), page.click('button:has-text("Sign in")')]);
    for (const [n, path] of [['21-dashboard', '/admin'], ['22-orders', '/admin/orders'], ['23-soak', '/admin/soak'], ['24-payments', '/admin/payments'], ['25-stock', '/admin/stock'], ['26-stores', '/admin/stores'], ['27-shades', '/admin/shades'], ['28-sizes', '/admin/sizes'], ['29-staff', '/admin/staff']]) {
        await go(path); await shot(page, `${tag}-${n}`);
    }
    if (tag === 'phone') {
        await go('/admin'); await page.click('button[aria-label="Open menu"]'); await shot(page, `${tag}-30-admin-menu`, { full: false });
    }

    await browser.close();
}

await run(phone, 'phone');
await run(desktop, 'desktop');

if (errors.length) {
    console.log('\nPAGE ERRORS:\n' + errors.join('\n'));
} else {
    console.log('\nNo page errors.');
}
