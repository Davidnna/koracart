import { createHmac } from 'node:crypto';
import { test, expect } from '@playwright/test';

const QA = {
    customer: {
        email: process.env.QA_CUSTOMER_EMAIL || 'qa.customer@koracart.test',
        password: process.env.QA_CUSTOMER_PASSWORD || 'CustomerTest123!',
    },
    vendor: {
        email: process.env.QA_VENDOR_EMAIL || 'qa.vendor@koracart.test',
        password: process.env.QA_VENDOR_PASSWORD || 'VendorTest123!',
    },
    demoVendor: {
        email: process.env.QA_DEMO_VENDOR_EMAIL || 'seller@koracart.local',
        password: process.env.QA_DEMO_VENDOR_PASSWORD || 'DemoSeller123!',
    },
    admin: {
        email: process.env.QA_ADMIN_EMAIL || 'qa.admin@koracart.test',
        password: process.env.QA_ADMIN_PASSWORD || 'AdminTest123!',
    },
    delivery: {
        email: process.env.QA_DELIVERY_EMAIL || 'qa.delivery@koracart.test',
        password: process.env.QA_DELIVERY_PASSWORD || 'DeliveryTest123!',
        name: 'KoraCart QA Delivery Personnel',
    },
};

const BASE_URL = process.env.KORACART_BASE_URL || 'http://127.0.0.1:8000';
const WEBHOOK_SECRET = process.env.PAYSTACK_WEBHOOK_SECRET || 'local-functional-webhook-secret';

async function signIn(page, credentials) {
    // Wait for the document itself, not every stylesheet/image/font, before
    // interacting with the login form. This is more reliable in CI.
    await page.goto('/login', { waitUntil: 'domcontentloaded', timeout: 45_000 });
    const loginHeading = page.getByRole('heading', { name: 'Sign in to KoraCart' });

    // Reuse an existing authenticated session when the same role account is
    // already signed in (the vendor remains logged in after admin approval).
    if (await loginHeading.count() > 0) {
        await page.locator('input[name="email"]').fill(credentials.email);
        await page.locator('input[name="password"]').fill(credentials.password);
        await page.getByRole('button', { name: 'Sign in' }).click();
    }

    await expect(page).not.toHaveURL(/\/login(?:\?.*)?$/);
}

async function makeContext(browser) {
    const context = await browser.newContext({ baseURL: BASE_URL });
    // The isolated acceptance suite does not depend on third-party fonts or images.
    await context.route('https://**/*', (route) => route.abort());
    return context;
}

async function progressVendorOrder(page, credentials, vendorOrderNumber, options = {}) {
    // The applicant's browser context has remained authenticated since the
    // application and approval steps. Reuse that session instead of visiting
    // /login again (the authenticated login route redirects to the dashboard).
    if (!options.reuseAuthenticatedSession) {
        await signIn(page, credentials);
    }
    await page.goto('/vendor/orders', { waitUntil: 'domcontentloaded' });

    const row = page.locator('.data-table tbody tr').filter({ hasText: vendorOrderNumber });
    await expect(row, `Vendor order ${vendorOrderNumber} should appear in the seller's order list`).toBeVisible();
    await row.getByRole('link', { name: /View order/i }).click();

    const statusForm = page.locator('form[action*="/status"]');
    await statusForm.locator('select[name="status"]').selectOption('processing');
    await statusForm.getByRole('button', { name: 'Update order' }).click();
    await expect(page.locator('.dashboard-title .status-pill')).toContainText(/processing/i);

    await statusForm.locator('select[name="status"]').selectOption('ready_for_dispatch');
    await statusForm.getByRole('button', { name: 'Update order' }).click();
    await expect(page.locator('.dashboard-title .status-pill')).toContainText(/ready for dispatch/i);
}

async function assignDelivery(adminPage, vendorOrderNumber) {
    await adminPage.goto('/admin/deliveries');
    const readyOrdersTable = adminPage.locator('.table-card').first();
    const row = readyOrdersTable.locator('tbody tr').filter({ hasText: vendorOrderNumber });
    await expect(row, `Ready-for-dispatch order ${vendorOrderNumber} should be available to assign`).toBeVisible();
    await row.locator('select[name="delivery_person_id"]').selectOption({ label: QA.delivery.name });
    await row.getByRole('button', { name: 'Assign' }).click();
    await expect(readyOrdersTable.locator('tbody tr').filter({ hasText: vendorOrderNumber })).toHaveCount(0);
}

async function completeAssignedShipments(deliveryPage) {
    await deliveryPage.goto('/delivery/dashboard');
    const shipmentCards = deliveryPage.locator('.shipment-card');
    await expect(shipmentCards).toHaveCount(2);

    const transitions = [
        ['picked_up', /picked up/i],
        ['in_transit', /in transit/i],
        ['out_for_delivery', /out for delivery/i],
        ['delivered', /delivered/i],
    ];

    for (let index = 0; index < 2; index += 1) {
        const card = shipmentCards.nth(index);
        const trackingNumber = await card.locator('h3').innerText();
        await card.getByRole('link', { name: 'Open delivery' }).click();
        await expect(deliveryPage.getByRole('heading', { name: trackingNumber })).toBeVisible();

        for (const [status, expectedLabel] of transitions) {
            const statusForm = deliveryPage.locator('form[action*="/status"]');
            await statusForm.locator('select[name="status"]').selectOption(status);
            await statusForm.getByRole('button', { name: 'Save delivery update' }).click();
            await expect(deliveryPage.locator('.dashboard-title .status-pill')).toContainText(expectedLabel);
        }

        await deliveryPage.goto('/delivery/dashboard');
    }
}

test.describe('KoraCart isolated full functional acceptance', () => {
    test('customer registration creates an authenticated customer account', async ({ page }) => {
        // This test uses Playwright's page fixture. The full lifecycle test
        // creates and manages its own five isolated browser contexts below.
        await page.route('https://**/*', (route) => route.abort());
        const unique = Date.now();
        const email = `qa-registration-${unique}@koracart.test`;

        await page.goto('/register');
        await page.locator('input[name="name"]').fill('KoraCart Registration QA');
        await page.locator('input[name="email"]').fill(email);
        await page.locator('input[name="phone"]').fill('08000000009');
        await page.locator('input[name="password"]').fill('RegistrationTest123!');
        await page.locator('input[name="password_confirmation"]').fill('RegistrationTest123!');
        await page.getByRole('button', { name: 'Create account' }).click();

        await expect(page).toHaveURL(`${BASE_URL}/`);
        await expect(page.locator('.alert-success')).toContainText('account has been created');
        await expect(page.getByRole('link', { name: 'My orders' })).toBeVisible();
    });

    test('complete multi-vendor purchase, delivery, tracking and settlement lifecycle', async ({ browser, request }) => {
        test.setTimeout(300_000);

        const customerContext = await makeContext(browser);
        const vendorContext = await makeContext(browser);
        const demoVendorContext = await makeContext(browser);
        const adminContext = await makeContext(browser);
        const deliveryContext = await makeContext(browser);

        const customerPage = await customerContext.newPage();
        const vendorPage = await vendorContext.newPage();
        const demoVendorPage = await demoVendorContext.newPage();
        const adminPage = await adminContext.newPage();
        const deliveryPage = await deliveryContext.newPage();

        const unique = Date.now();
        const businessName = `KoraCart QA Store ${unique}`;
        const productName = `KoraCart QA Product ${unique}`;
        const addressLine = `${unique} Automated Test Avenue`;
        let orderId;
        let qaVendorOrderNumber;
        let demoVendorOrderNumber;

        try {
            // 1. Customer applies to become a vendor; administrator approves the application.
            await signIn(vendorPage, QA.vendor);
            await vendorPage.goto('/become-a-vendor');
            await vendorPage.locator('input[name="business_name"]').fill(businessName);
            await vendorPage.locator('input[name="business_phone"]').fill('08000000002');
            await vendorPage.locator('textarea[name="description"]').fill('Temporary vendor profile created by the isolated KoraCart browser acceptance test.');
            await vendorPage.getByRole('button', { name: 'Submit vendor application' }).click();
            await expect(vendorPage).toHaveURL(/\/vendor-application$/);
            await expect(vendorPage.getByText(/awaiting review/i)).toBeVisible();

            await signIn(adminPage, QA.admin);
            await adminPage.goto('/admin/dashboard');
            await expect(adminPage.getByRole('heading', { name: /Welcome, KoraCart QA Administrator/i })).toBeVisible();
            await adminPage.goto('/admin/orders');
            await expect(adminPage.getByRole('heading', { name: 'All customer orders' })).toBeVisible();
            await adminPage.goto('/admin/users');
            await expect(adminPage.getByRole('heading', { name: 'User accounts' })).toBeVisible();
            await adminPage.goto('/admin/catalog');
            const categoryName = `KoraCart QA Category ${unique}`;
            await adminPage.locator('input[name="name"]').first().fill(categoryName);
            await adminPage.locator('textarea[name="description"]').fill('Temporary category created by the isolated functional suite.');
            await adminPage.getByRole('button', { name: 'Add category' }).click();
            const categoryRow = adminPage.locator('.list-row').filter({ hasText: categoryName });
            await expect(categoryRow).toContainText('Visible');
            await categoryRow.getByRole('button', { name: 'Hide' }).click();
            await expect(categoryRow).toContainText('Hidden');
            await categoryRow.getByRole('button', { name: 'Show' }).click();
            await expect(categoryRow).toContainText('Visible');

            await adminPage.goto('/admin/vendors');
            const applicationRow = adminPage.locator('.data-table tbody tr').filter({ hasText: businessName });
            await expect(applicationRow).toBeVisible();
            await applicationRow.getByRole('button', { name: 'Approve' }).click();
            await expect(adminPage.locator('.data-table tbody tr').filter({ hasText: businessName })).toContainText('Approved');

            // 2. Approved vendor creates a product; existing demo vendor supplies the second seller.
            await vendorPage.goto('/vendor/dashboard');
            await expect(vendorPage.getByRole('heading', { name: /Welcome, KoraCart QA Vendor/i })).toBeVisible();
            await vendorPage.goto('/vendor/shop');
            await expect(vendorPage.getByRole('heading', { name: 'Shop profile' })).toBeVisible();
            await vendorPage.goto('/vendor/products/create');
            await vendorPage.locator('input[name="name"]').fill(productName);
            await vendorPage.locator('select[name="category_id"]').selectOption({ label: 'Electronics' });
            await vendorPage.locator('input[name="sku"]').fill(`QA-${unique}`);
            await vendorPage.locator('input[name="price_naira"]').fill('2500');
            await vendorPage.locator('input[name="stock_quantity"]').fill('5');
            await vendorPage.locator('textarea[name="description"]').fill('A temporary product used only by the isolated browser acceptance suite.');
            await vendorPage.getByRole('button', { name: 'Create product' }).click();
            await expect(vendorPage).toHaveURL(/\/vendor\/products$/);
            await expect(vendorPage.locator('.data-table')).toContainText(productName);
            const createdProductRow = vendorPage.locator('.data-table tbody tr').filter({ hasText: productName });
            await createdProductRow.getByRole('link', { name: 'Edit' }).click();
            await vendorPage.locator('textarea[name="description"]').fill('Updated description verified by the KoraCart functional test.');
            await vendorPage.getByRole('button', { name: 'Save product changes' }).click();
            await expect(vendorPage.locator('.data-table')).toContainText(productName);

            // 3. Customer adds products from two different sellers and checks out.
            await signIn(customerPage, QA.customer);
            await customerPage.goto(`/shop?q=${encodeURIComponent(productName)}`);
            const qaProductLink = customerPage.locator('.product-card a.product-name').filter({ hasText: productName });
            await expect(qaProductLink).toBeVisible();
            const qaProductHref = await qaProductLink.getAttribute('href');
            await qaProductLink.click();
            await expect(customerPage.locator('.product-detail h1')).toHaveText(productName);
            const publicShopHref = await customerPage.locator('.seller-line a').getAttribute('href');
            await customerPage.goto(publicShopHref);
            await expect(customerPage.getByRole('heading', { name: 'Shop products' })).toBeVisible();
            await expect(customerPage.locator('.product-card')).toContainText(productName);
            await customerPage.goto(qaProductHref);
            await customerPage.locator('form.add-cart-form input[name="quantity"]').fill('1');
            await customerPage.getByRole('button', { name: /Add to cart/i }).click();

            await customerPage.goto('/products/wireless-headphones-demo');
            await expect(customerPage.locator('.product-detail h1')).toHaveText('Wireless Headphones');
            await customerPage.getByRole('button', { name: /Add to cart/i }).click();
            await customerPage.goto('/cart');
            await expect(customerPage.locator('.cart-item')).toHaveCount(2);
            const qaCartItem = customerPage.locator('.cart-item').filter({ hasText: productName });
            const demoCartItem = customerPage.locator('.cart-item').filter({ hasText: 'Wireless Headphones' });
            await expect(qaCartItem).toBeVisible();
            await expect(demoCartItem).toBeVisible();

            await qaCartItem.locator('input[name="quantity"]').fill('2');
            await qaCartItem.getByRole('button', { name: 'Update' }).click();
            await expect(qaCartItem.locator('input[name="quantity"]')).toHaveValue('2');
            await qaCartItem.locator('input[name="quantity"]').fill('1');
            await qaCartItem.getByRole('button', { name: 'Update' }).click();
            await expect(qaCartItem.locator('input[name="quantity"]')).toHaveValue('1');

            await demoCartItem.locator('form').last().getByRole('button', { name: 'Remove' }).click();
            await expect(customerPage.locator('.cart-item').filter({ hasText: 'Wireless Headphones' })).toHaveCount(0);
            await customerPage.goto('/products/wireless-headphones-demo');
            await customerPage.getByRole('button', { name: /Add to cart/i }).click();
            await customerPage.goto('/cart');
            await expect(customerPage.locator('.cart-item')).toHaveCount(2);

            await customerPage.goto('/checkout');
            await expect(customerPage.getByRole('heading', { name: 'Checkout' })).toBeVisible();
            await customerPage.locator('input[name="recipient_name"]').fill('KoraCart QA Customer');
            await customerPage.locator('input[name="phone"]').fill('08000000001');
            await customerPage.locator('input[name="address_line"]').fill(addressLine);
            await customerPage.locator('input[name="city"]').fill('Abuja');
            await customerPage.locator('input[name="state"]').fill('FCT');
            await customerPage.locator('input[name="postal_code"]').fill('900001');
            await customerPage.locator('input[name="save_address"]').check();
            await customerPage.locator('textarea[name="customer_note"]').fill('Automated functional acceptance test order.');

            await Promise.all([
                customerPage.waitForURL((url) => url.hostname === '127.0.0.1' && url.port === '8081' && url.pathname === '/checkout'),
                customerPage.getByRole('button', { name: /Continue to payment/i }).click(),
            ]);
            await expect(customerPage.locator('#complete-test-payment')).toBeVisible();
            const gatewayUrl = new URL(customerPage.url());
            const paymentReference = gatewayUrl.searchParams.get('reference');
            const paymentAmount = Number(gatewayUrl.searchParams.get('amount'));
            expect(paymentReference).toBeTruthy();
            expect(paymentAmount).toBeGreaterThan(0);

            // 4. The local Paystack simulator completes the callback; no real gateway or money is involved.
            await Promise.all([
                customerPage.waitForURL((url) => url.hostname === '127.0.0.1' && url.port === '8000' && /^\/orders\/\d+$/.test(url.pathname)),
                customerPage.locator('#complete-test-payment').click(),
            ]);
            await expect(customerPage.locator('.alert-success')).toContainText('Payment confirmed');
            orderId = new URL(customerPage.url()).pathname.split('/').pop();

            const sellerCards = customerPage.locator('.seller-order-card');
            await expect(sellerCards).toHaveCount(2);
            const qaVendorCard = sellerCards.filter({ hasText: businessName });
            const demoVendorCard = sellerCards.filter({ hasText: 'Everyday Finds' });
            qaVendorOrderNumber = (await qaVendorCard.locator('h3').innerText()).trim();
            demoVendorOrderNumber = (await demoVendorCard.locator('h3').innerText()).trim();
            expect(qaVendorOrderNumber).toMatch(/^VOR-/);
            expect(demoVendorOrderNumber).toMatch(/^VOR-/);

            // A signed duplicate webhook must be accepted without fulfilling the order twice.
            const webhookPayload = JSON.stringify({
                event: 'charge.success',
                data: { reference: paymentReference, status: 'success', amount: paymentAmount, currency: 'NGN', id: 987654321 },
            });
            const timestamp = Math.floor(Date.now() / 1000).toString();
            const signature = createHmac('sha512', WEBHOOK_SECRET)
                .update(`${timestamp}.${webhookPayload}`)
                .digest('hex');
            const invalidWebhookResponse = await request.post(`${BASE_URL}/payments/paystack/webhook`, {
                data: webhookPayload,
                headers: {
                    'content-type': 'application/json',
                    'Paystack-Signature': `t=${timestamp},v1=${'0'.repeat(128)}`,
                },
            });
            expect(invalidWebhookResponse.status()).toBe(401);

            const webhookHeaders = {
                'content-type': 'application/json',
                'Paystack-Signature': `t=${timestamp},v1=${signature}`,
            };
            const webhookResponse = await request.post(`${BASE_URL}/payments/paystack/webhook`, {
                data: webhookPayload,
                headers: webhookHeaders,
            });
            expect(webhookResponse.status()).toBe(200);
            const duplicateWebhookResponse = await request.post(`${BASE_URL}/payments/paystack/webhook`, {
                data: webhookPayload,
                headers: webhookHeaders,
            });
            expect(duplicateWebhookResponse.status()).toBe(200);
            await expect(customerPage.locator('.payment-history')).toContainText(/success/i);

            // 5. Customer's saved checkout address and account pages remain available.
            await customerPage.goto('/account/addresses');
            const savedAddressCard = customerPage.locator('.address-card').filter({ hasText: addressLine });
            await expect(savedAddressCard).toBeVisible();
            customerPage.once('dialog', (dialog) => dialog.accept());
            await savedAddressCard.getByRole('button', { name: 'Remove address' }).click();
            await expect(customerPage.locator('.address-card').filter({ hasText: addressLine })).toHaveCount(0);
            await customerPage.goto('/notifications');
            await expect(customerPage.getByRole('heading', { name: /Notifications/i })).toBeVisible();

            // 6. Both sellers fulfil their own vendor orders.
            // QA.vendor is already signed in from the application/approval and
            // product-management steps. The demo seller has its own fresh context.
            await progressVendorOrder(vendorPage, QA.vendor, qaVendorOrderNumber, {
                reuseAuthenticatedSession: true,
            });
            await progressVendorOrder(demoVendorPage, QA.demoVendor, demoVendorOrderNumber);

            // 7. Administrator assigns both shipments to the QA delivery account.
            await assignDelivery(adminPage, qaVendorOrderNumber);
            await assignDelivery(adminPage, demoVendorOrderNumber);

            // 8. Delivery personnel record the full status lifecycle for both shipments.
            await signIn(deliveryPage, QA.delivery);
            await completeAssignedShipments(deliveryPage);

            // 9. Customer sees the completed tracking history and can review delivered purchases.
            await customerPage.goto(`/orders/${orderId}`);
            await expect(customerPage.locator('.seller-order-card')).toHaveCount(2);
            await expect(customerPage.locator('.seller-order-card').filter({ hasText: businessName })).toContainText(/delivered/i);
            await expect(customerPage.locator('.seller-order-card').filter({ hasText: 'Everyday Finds' })).toContainText(/delivered/i);

            const reviewForm = customerPage.locator('.review-form').first();
            await expect(reviewForm).toBeVisible();
            await reviewForm.locator('select[name="rating"]').selectOption('5');
            await reviewForm.locator('input[name="comment"]').fill('Verified by the isolated KoraCart browser functional suite.');
            await reviewForm.getByRole('button', { name: /Submit review/i }).click();
            await expect(customerPage.locator('.alert-success')).toContainText('Thank you for reviewing');

            // 10. Delivery confirmation releases the QA vendor's earnings; test withdrawal is approved and closed.
            await vendorPage.goto('/vendor/finance');
            await expect(vendorPage.getByRole('heading', { name: /Earnings & withdrawals/i })).toBeVisible();
            await expect(vendorPage.locator('.data-table')).toContainText(`SALE-${qaVendorOrderNumber}`);
            await vendorPage.locator('input[name="amount_naira"]').fill('1000');
            await vendorPage.locator('input[name="bank_name"]').fill('QA Test Bank');
            await vendorPage.locator('input[name="account_name"]').fill('KoraCart Functional Test');
            await vendorPage.locator('input[name="account_number"]').fill('0123456789');
            await vendorPage.getByRole('button', { name: 'Submit withdrawal request' }).click();
            await expect(vendorPage.locator('.alert-success')).toContainText('withdrawal request has been submitted');

            await adminPage.goto('/admin/finance');
            const withdrawalTable = adminPage.locator('.table-card').first();
            const withdrawalRow = withdrawalTable.locator('tbody tr').filter({ hasText: businessName });
            await expect(withdrawalRow).toBeVisible();
            await withdrawalRow.locator('select[name="decision"]').selectOption('approve');
            await withdrawalRow.getByRole('button', { name: 'Save' }).click();
            await expect(withdrawalTable.locator('tbody tr').filter({ hasText: businessName })).toContainText('Approved');

            const approvedWithdrawalRow = withdrawalTable.locator('tbody tr').filter({ hasText: businessName });
            await approvedWithdrawalRow.locator('select[name="decision"]').selectOption('paid');
            await approvedWithdrawalRow.getByRole('button', { name: 'Save' }).click();
            await expect(withdrawalTable.locator('tbody tr').filter({ hasText: businessName })).toContainText('Paid');

            await vendorPage.goto('/vendor/finance');
            await expect(vendorPage.locator('.data-table').first()).toContainText('Withdrawal paid to vendor bank account.');

            // 11. Archive the QA-only product. Order history remains available.
            await vendorPage.goto('/vendor/products');
            const productRow = vendorPage.locator('.data-table tbody tr').filter({ hasText: productName });
            await expect(productRow).toBeVisible();
            vendorPage.once('dialog', (dialog) => dialog.accept());
            await productRow.getByRole('button', { name: 'Archive' }).click();
            await expect(vendorPage.locator('.data-table tbody tr').filter({ hasText: productName })).toContainText('Archived');
        } finally {
            await Promise.all([
                customerContext.close(),
                vendorContext.close(),
                demoVendorContext.close(),
                adminContext.close(),
                deliveryContext.close(),
            ]);
        }
    });
});
