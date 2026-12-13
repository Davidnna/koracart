import { test, expect } from '@playwright/test';

async function signIn(page, email, password) {
    await page.goto('/login');
    await expect(page.getByRole('heading', { name: 'Sign in to KoraCart' })).toBeVisible();
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).not.toHaveURL(/\/login(?:\?.*)?$/);
}

async function assertReadOnlyPages(page, paths) {
    for (const path of paths) {
        const response = await page.goto(path);
        expect(response, `No response received for ${path}`).not.toBeNull();
        expect(response.status(), `${path} returned HTTP ${response.status()}`).toBeLessThan(400);
        await expect(page).not.toHaveURL(/\/login(?:\?.*)?$/);
    }
}

test.describe('KoraCart production public pages', () => {
    test('homepage loads with the KoraCart marketplace identity', async ({ page }) => {
        const response = await page.goto('/');
        expect(response?.status()).toBe(200);
        await expect(page).toHaveTitle(/KoraCart/i);
        await expect(page.getByRole('heading', { name: /Shop from multiple sellers/i })).toBeVisible();

        // Laravel may render an absolute APP_URL-based href or a relative href.
        // Validate the same-origin destination path rather than its string form.
        const exploreProductsLink = page.getByRole('link', { name: /Explore products/i });
        const exploreProductsHref = await exploreProductsLink.getAttribute('href');
        expect(exploreProductsHref).toBeTruthy();
        const exploreProductsUrl = new URL(exploreProductsHref, page.url());
        expect(exploreProductsUrl.origin).toBe(new URL(page.url()).origin);
        expect(exploreProductsUrl.pathname).toBe('/shop');
    });

    test('Laravel health endpoint is healthy', async ({ request }) => {
        const response = await request.get('/up');
        expect(response.status()).toBe(200);
    });

    test('release endpoint exposes the deployed commit identifier', async ({ request }) => {
        const response = await request.get('/health/release');
        expect(response.status()).toBe(200);
        const body = await response.json();
        expect(body.status).toBe('ok');
        expect(body.commit).toMatch(/^[a-f0-9]{40}$/i);
        expect(response.headers()['cache-control']).toContain('no-store');
    });

    test('product catalogue loads and supports a search query', async ({ page }) => {
        const response = await page.goto('/shop');
        expect(response?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: 'Explore products' })).toBeVisible();
        await expect(page.locator('.shop-results')).toBeVisible();

        const searchResponse = await page.goto('/shop?q=koracart-production-smoke-check');
        expect(searchResponse?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: 'Explore products' })).toBeVisible();
    });

    test('published product and seller pages open when catalogue data exists', async ({ page }) => {
        await page.goto('/shop');
        const productLink = page.locator('.product-card a.product-name').first();

        if (await productLink.count() === 0) {
            test.skip(true, 'No published products are currently available in the production catalogue.');
        }

        const productHref = await productLink.getAttribute('href');
        expect(productHref).toBeTruthy();
        const productResponse = await page.goto(productHref);
        expect(productResponse?.status()).toBe(200);
        await expect(page.locator('.product-detail h1')).toBeVisible();

        const storeHref = await page.locator('.seller-line a').getAttribute('href');
        expect(storeHref).toBeTruthy();
        const storeResponse = await page.goto(storeHref);
        expect(storeResponse?.status()).toBe(200);
        await expect(page.getByRole('heading', { name: 'Shop products' })).toBeVisible();
    });

    test('login, registration and password recovery pages render', async ({ page }) => {
        for (const [path, heading] of [
            ['/login', 'Sign in to KoraCart'],
            ['/register', 'Create your account'],
            ['/forgot-password', 'Forgot your password?'],
        ]) {
            const response = await page.goto(path);
            expect(response?.status(), `${path} should load`).toBe(200);
            await expect(page.getByRole('heading', { name: heading })).toBeVisible();
        }
    });

    test('guest users are redirected away from protected account and role pages', async ({ page }) => {
        for (const path of [
            '/cart',
            '/checkout',
            '/orders',
            '/notifications',
            '/account/addresses',
            '/vendor-application',
            '/vendor/dashboard',
            '/admin/dashboard',
            '/delivery/dashboard',
        ]) {
            await page.goto(path);
            await expect(page, `${path} should require authentication`).toHaveURL(/\/login(?:\?.*)?$/);
        }
    });
});

test.describe('KoraCart authenticated read-only smoke checks', () => {
    test('customer can open customer account pages', async ({ page }) => {
        const email = process.env.SMOKE_CUSTOMER_EMAIL;
        const password = process.env.SMOKE_CUSTOMER_PASSWORD;
        test.skip(!email || !password, 'Set KORACART_SMOKE_CUSTOMER_EMAIL and KORACART_SMOKE_CUSTOMER_PASSWORD to enable this check.');

        await signIn(page, email, password);
        await assertReadOnlyPages(page, ['/cart', '/orders', '/notifications', '/account/addresses', '/checkout']);
    });

    test('approved vendor can open Seller Centre pages', async ({ page }) => {
        const email = process.env.SMOKE_VENDOR_EMAIL;
        const password = process.env.SMOKE_VENDOR_PASSWORD;
        test.skip(!email || !password, 'Set KORACART_SMOKE_VENDOR_EMAIL and KORACART_SMOKE_VENDOR_PASSWORD for an approved vendor with an active shop.');

        await signIn(page, email, password);
        await assertReadOnlyPages(page, [
            '/vendor/dashboard',
            '/vendor/shop',
            '/vendor/products',
            '/vendor/products/create',
            '/vendor/orders',
            '/vendor/finance',
        ]);
    });

    test('administrator can open administration pages', async ({ page }) => {
        const email = process.env.SMOKE_ADMIN_EMAIL;
        const password = process.env.SMOKE_ADMIN_PASSWORD;
        test.skip(!email || !password, 'Set KORACART_SMOKE_ADMIN_EMAIL and KORACART_SMOKE_ADMIN_PASSWORD for a dedicated active administrator test account.');

        await signIn(page, email, password);
        await assertReadOnlyPages(page, [
            '/admin/dashboard',
            '/admin/orders',
            '/admin/vendors',
            '/admin/catalog',
            '/admin/users',
            '/admin/deliveries',
            '/admin/finance',
        ]);
    });

    test('delivery personnel can open the delivery dashboard', async ({ page }) => {
        const email = process.env.SMOKE_DELIVERY_EMAIL;
        const password = process.env.SMOKE_DELIVERY_PASSWORD;
        test.skip(!email || !password, 'Set KORACART_SMOKE_DELIVERY_EMAIL and KORACART_SMOKE_DELIVERY_PASSWORD for a dedicated active delivery test account.');

        await signIn(page, email, password);
        await assertReadOnlyPages(page, ['/delivery/dashboard']);
    });
});
