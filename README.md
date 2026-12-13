# KoraCart — Multi-Vendor E-Commerce Marketplace

**Tagline:** Everything you need. One marketplace.

KoraCart is a Laravel-based, multi-vendor e-commerce marketplace. Independent sellers can create shops, list products, manage inventory and fulfil their own orders. Customers can buy products from multiple sellers through one checkout, pay through Paystack and track each seller's shipment independently. Administrators manage vendors, users, products, categories, orders, delivery assignments, commissions and withdrawal requests.

## Technology

- PHP 8.2+
- Laravel 12
- MySQL 8+
- Blade, HTML, CSS and JavaScript
- Bootstrap-inspired responsive interface with a custom KoraCart design system
- Paystack payment API
- Docker for portable cloud deployment

## Main user roles

- **Customer:** Browse, search, add products to a cart, check out, pay, track orders, manage delivery addresses and review delivered products.
- **Vendor:** Apply to sell, manage a shop, products, stock, orders and earnings, and request withdrawals.
- **Administrator:** Approve vendors, manage users and catalogue listings, monitor orders and transactions, configure commission rates, register delivery personnel, assign shipments and settle withdrawals.
- **Delivery personnel:** View assigned shipments and record delivery-status updates.

## Local installation

Requirements: PHP 8.2 or later with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip` and `bcmath`; Composer 2; MySQL 8; and a web server or PHP development server.

1. Create a MySQL database and user for KoraCart.
2. Copy `.env.example` to `.env`.
3. Set `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` to your local database credentials.
4. Set a strong `ADMIN_PASSWORD` and review the other application settings.
5. Install PHP dependencies:

   ```bash
   composer install
   ```

6. Generate the application encryption key:

   ```bash
   php artisan key:generate
   ```

7. Run the database migrations and seed initial roles, categories and the administrator:

   ```bash
   php artisan migrate --seed
   ```

8. Link public file storage:

   ```bash
   php artisan storage:link
   ```

9. Start the local server:

   ```bash
   php artisan serve
   ```

10. In a second terminal, start the queue worker so payment webhooks and queued tasks are processed:

   ```bash
   php artisan queue:work
   ```

11. In a third terminal, start the scheduler so unpaid inventory reservations expire automatically:

   ```bash
   php artisan schedule:work
   ```

12. Open `http://127.0.0.1:8000`.

### Seeded local accounts

The seeder creates the administrator using `ADMIN_EMAIL` and `ADMIN_PASSWORD` from `.env.example`. When `SEED_DEMO_DATA=true`, it also creates a demonstration seller:

- Email: `seller@koracart.local`
- Password: `DemoSeller123!`

The demo seller is a customer and approved vendor, with a sample shop and catalogue. Create ordinary customer accounts through the registration page. Change seeded passwords before exposing any environment publicly. Set `SEED_DEMO_DATA=false` for production.

## Paystack configuration

Create or use a Paystack account and obtain test keys from its dashboard. Add the keys to `.env`:

```dotenv
PAYSTACK_PUBLIC_KEY=pk_test_your_key
PAYSTACK_SECRET_KEY=sk_test_your_key
PAYSTACK_WEBHOOK_SECRET=whsec_your_signing_secret
# During secret rotation, optionally provide active secrets as a comma-separated list.
PAYSTACK_WEBHOOK_SECRETS=
PAYSTACK_PAYMENT_URL=https://api.paystack.co
PAYSTACK_CURRENCY=NGN
```

Configure the Paystack webhook URL as:

`https://YOUR_DOMAIN/payments/paystack/webhook`

The application supports Paystack’s current timestamped `Paystack-Signature` header using the webhook signing secret (`whsec_...`), including a five-minute replay window and multiple active secrets during rotation. It retains compatibility with the legacy `X-Paystack-Signature` header while it is still enabled. Signed payment events are recorded and dispatched to the payment-processing job after the webhook response, avoiding an unnecessary Paystack API verification call before acknowledgement. Local Docker development uses a database queue and a separate worker. When `QUEUE_CONNECTION=sync` on Render Free, KoraCart dispatches payment and notification jobs after the HTTP response, so no paid worker is required. Render Free blocks outbound SMTP ports 25, 465 and 587. KoraCart therefore includes an HTTPS Google Apps Script mail relay that uses the existing `kora.cart.ng@gmail.com` account. Until that relay is deployed and enabled, `MAIL_MAILER=array` and `MAIL_DELIVERY_ENABLED=false` suppress outbound email, and password-reset requests display an explicit unavailable message. Do not put the Paystack secret key in frontend code, commit it to Git, or send it through chat. KoraCart stores payment references and verification metadata, not customers' card numbers or CVVs.

The customer pays once for the combined checkout. KoraCart creates one parent order and separate vendor orders. Commission is calculated per vendor order. Vendor earnings are released to the vendor ledger after the relevant shipment is marked delivered. The first implementation records vendor withdrawals and administrator settlement; it does not automatically transfer money to vendor bank accounts.

## Docker development

1. Copy `.env.example` to `.env`.
2. Set a strong `APP_KEY` by installing dependencies and running `php artisan key:generate`, or generate it in a PHP 8.3 environment before starting containers.
3. Set strong `DB_PASSWORD`, `DB_ROOT_PASSWORD` and `ADMIN_PASSWORD` values in `.env`.
4. Start the application and MySQL:

   ```bash
   docker compose up --build
   ```

5. Open `http://localhost:8080`.

The local Docker Compose app container can run migrations and seed development data at startup. Separate queue-worker and scheduler containers process payment webhooks and scheduled reservation expiry. MySQL data and uploaded public files are stored in Docker volumes. In the zero-cost Render deployment, migrations and idempotent base seeding run from the container entrypoint on startup; the application uses an external TiDB database and ImageKit for uploaded images, so no persistent Render disk is required.

## Zero-cost cloud deployment (Render Free + TiDB + ImageKit)

KoraCart can be demonstrated on a $0/month infrastructure configuration using free tiers. This is suitable for a final-year project demonstration and low-volume evaluation; it is not a production-grade hosting guarantee.

### Free services

- **Render Free Web Service (`koracart`, Singapore):** runs the Laravel Docker container. The free service has 750 instance-hours per workspace each month, sleeps after 15 minutes without inbound traffic, may restart, and can take about a minute to wake. Its filesystem is ephemeral, so KoraCart does not store uploaded images on the Render container.
- **TiDB Cloud Starter (MySQL-compatible):** stores marketplace data. The first five free MySQL-compatible Starter instances in an organisation receive up to 5 GiB row storage and 50 million Request Units per month. Keep the spending limit at $0; when a free quota is exhausted, new connections are denied or operations are throttled until the quota resets. TiDB supports the common MySQL 5.7/8.0 protocol and syntax used by this application, but it is not a drop-in replacement for every MySQL feature. Run the full migration and checkout/payment test suite against the created TiDB instance before accepting the deployment.
- **ImageKit Forever Free:** stores and delivers vendor product/shop images. The published free plan includes 3 GB DAM storage and 20 GB monthly bandwidth. Use its server-side API key only in Render environment variables; never expose the private key in browser code or commit it to Git.
- **Transactional email:** Render Free blocks outbound SMTP ports 25, 465 and 587. KoraCart includes an HTTPS Google Apps Script relay using `kora.cart.ng@gmail.com`; it must be deployed and configured before email delivery is enabled. The consumer Gmail Apps Script quota is 100 recipients per day.

### Render Blueprint setup

1. Create a free Render account and connect the GitHub repository `Davidnna/koracart`.
2. Create a Blueprint from the repository root and select the included `render.yaml`. It provisions exactly one **Free** web service named `koracart` in the Singapore region; it does not create a paid MySQL server, worker, cron job, or persistent disk.
3. Create a free MySQL-compatible TiDB Cloud Starter instance. Set its monthly spending limit to **$0**. Copy its public endpoint, port, database name, username, and password into the Render environment variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. TiDB Starter requires TLS; the Blueprint points PDO at the container's CA bundle using `MYSQL_ATTR_SSL_CA`.
4. Create an ImageKit free account and generate a private API key with media upload/read-write permission. Add it to `IMAGEKIT_PRIVATE_KEY` in Render. The private key must remain a secret; the application uploads server-side and stores the returned public URL and file ID.
5. Add a valid Laravel `APP_KEY`, the KoraCart administrator email and a strong password, plus Paystack **test** public, secret, and webhook signing keys. Generate the key as a 32-byte Laravel key (for example, with `php artisan key:generate --show` in a PHP/Laravel environment, or the PowerShell command in `DEPLOYMENT_CONTEXT.txt`). Enter it only in Render's secret field. Do not put credentials in GitHub or this repository.
6. Keep `RUN_MIGRATIONS=true`, `RUN_SEEDERS=true`, and `SEED_DEMO_DATA=false`. The container entrypoint runs migrations and idempotent base seeding at startup. The first successful start creates the administrator and base categories.
7. Deploy. Use the free `onrender.com` URL generated by Render; do not purchase a domain for the academic demonstration.
8. To enable password-reset and transactional email, deploy `scripts/google-apps-script/Code.gs` as a Web App using the KoraCart Gmail account, set the `KORACART_MAIL_SECRET` Script Property, then add the deployment URL and the same secret to Render as `GOOGLE_APPS_SCRIPT_URL` and `GOOGLE_APPS_SCRIPT_SECRET`. Finally set `MAIL_MAILER=google_apps_script` and `MAIL_DELIVERY_ENABLED=true`. Until these steps are complete, keep the default `array` mailer and email delivery disabled.



### Google Apps Script Gmail relay setup

1. Sign in to [Google Apps Script](https://script.google.com/) using `kora.cart.ng@gmail.com` and create a project named `KoraCart Mail Relay`.
2. Replace the editor contents with `scripts/google-apps-script/Code.gs`.
3. In Project Settings, add a Script Property named `KORACART_MAIL_SECRET`. Generate a random secret of at least 32 characters and keep it private.
4. Run `authoriseKoraCartMail` once from the Apps Script editor and approve the mail permission.
5. Deploy as a Web App, execute as the deploying account, and set access to Anyone. Copy the `/exec` deployment URL.
6. In Render, set `GOOGLE_APPS_SCRIPT_URL` to that URL and `GOOGLE_APPS_SCRIPT_SECRET` to the exact same secret. Set `MAIL_MAILER=google_apps_script` and `MAIL_DELIVERY_ENABLED=true`. Keep `MAIL_FROM_ADDRESS=kora.cart.ng@gmail.com` and `MAIL_FROM_NAME=KoraCart`. Remove the old `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_SCHEME` SMTP variables; an App Password is not used by this relay.

The relay authenticates requests with HMAC-SHA256, a five-minute timestamp window and nonce replay protection. Apps Script's ContentService redirects its response to a one-time `script.googleusercontent.com` URL; the Laravel transport follows that response with GET and retries only the read-only response fetch, never the side-effecting send request. Consumer Gmail Apps Script MailApp is limited to 100 recipients per day, so this is a low-volume project solution rather than a high-volume commercial mail service.

### How the free deployment handles background work and persistence

- Local Docker uses `QUEUE_CONNECTION=database` and its worker container. Render Free uses `QUEUE_CONNECTION=sync`; payment verification and notification email jobs are then dispatched after the HTTP response, so no paid queue worker is required. Paystack webhook events are acknowledged before the verification job runs. Webhook processing remains idempotent; verify it with Paystack test events.
- Reservation expiry is run opportunistically on incoming application traffic, at most once every five minutes using the database cache. This avoids a paid Render cron service. If the site receives no traffic, expiry processing waits until the next request; payment verification independently detects expired reservations and marks late payments for review. This is an intentional free-tier compromise: order expiry is not guaranteed to run at the exact expiry minute when the site is idle.
- Sessions and cache use database-backed tables, so they survive Render container restarts. Product and shop image uploads are sent to ImageKit; the ephemeral Render filesystem is not used for persistent media.
- Render Free blocks outbound SMTP ports 25, 465 and 587. The current Blueprint therefore disables outbound email by default. Deploy the included Google Apps Script relay and enable it explicitly before relying on password resets or customer/vendor email notifications.

### Free-tier limitations and cost boundary

Render Free services are intended for testing, hobby projects and previews; they have no uptime SLA, can sleep/restart, and do not provide persistent disks, workers, cron jobs, or one-off shell commands. TiDB and ImageKit also enforce free usage quotas. Monitor all three dashboards and keep each provider's spending/overage controls disabled where available. If any free quota is exceeded, functionality may be throttled or suspended rather than remaining available at no cost.

The infrastructure subscription target is **$0 per month** while usage remains within these free quotas. Paystack's transaction-processing fees are separate and apply only to successful live transactions; test-mode payments do not settle real funds. A custom domain is also excluded unless one is already owned.

### Pre-launch acceptance checks

Before presenting the application, verify registration and login, administrator seeding, vendor approval, product and shop image upload/replacement, customer checkout, Paystack test callbacks and signed webhooks, inventory reservation and expiry, delivery updates, vendor settlement records, password-reset email (after the Google Apps Script relay is configured), and database export/restore. Keep a separate database export because the free TiDB tier's free usage allowance is not a substitute for an independent backup.

## Important application behaviour

- A parent customer order can contain several vendor orders.
- Each vendor can access only its own shop, products, vendor orders and financial records.
- Each vendor order has its own shipment and tracking history.
- Delivery personnel can update only shipments currently assigned to them.
- Stock is reserved during checkout and deducted only after verified payment.
- Expired unpaid orders release their stock reservations when the expiry command runs. On the zero-cost Render configuration, this cleanup is traffic-triggered and may be delayed while the application is idle.
- Repeated Paystack webhooks are handled idempotently; a second successful payment for an already-paid order is flagged rather than fulfilling the order twice.
- All money is stored as integer kobo to avoid floating-point currency calculations.
- Product and delivery-address snapshots preserve the information used when an order was placed.

## Testing

Run the automated feature tests with:

```bash
php artisan test
```

The test suite covers storefront access, customer registration and role assignment, protected dashboards, vendor product ownership, customer order privacy, splitting a combined checkout into vendor-specific orders, payment idempotency, Paystack webhook signatures, shipment earnings, ImageKit media handling, free-hosting reservation expiry, and seller-portal page rendering. Enable `pdo_sqlite` for the in-memory test database or use a dedicated test database; never point automated tests at production data.


## Production hardening (v2.5.0)

The production-readiness pass added the following safeguards:

- Vendor approval and rejection now run inside database transactions with row locks. Only pending applications can be approved or rejected; an already-approved seller cannot be rejected through the pending-application action.
- Delivery assignment now requires an active account with the delivery role. The check is enforced in both the administrator controller and the shipment service, so direct service calls cannot bypass it. Inactive couriers are disabled in the assignment selector.
- Paystack verification now requires the gateway response reference to exactly match the reference stored for the payment. A mismatch is flagged for manual review and does not settle the order or deduct stock.
- The Google Apps Script relay now requires an HTTPS deployment URL, an exact Apps Script `/exec` path, a 32-character minimum shared secret, and an HTTPS redirect to Google's ContentService host only.
- Added baseline browser security headers and rate limiting for password-reset token submission.
- Added regression tests for vendor state transitions, inactive courier assignment, Paystack reference mismatch, and relay URL/redirect validation.

These are source-level hardening changes. They do not prove that Render environment secrets, live Paystack keys, the deployed Google Apps Script project, ImageKit credentials, or TiDB backups are configured correctly. Those remain release checks.

## Reproducible Composer dependencies

The v2.5.0 source still has no committed `composer.lock`. The `composer.json` constraints allow Composer to resolve newer compatible dependency versions on later builds, so builds are not yet fully reproducible. Run **Generate Composer Lockfile** from GitHub Actions, download the `koracart-composer-lockfile` artifact, place `composer.lock` in the repository root, and commit it. Once committed, both GitHub Actions and the Render Docker build will install the exact locked dependency versions. Do not run `composer update` for routine deployments.

## Production release gates

KoraCart v2.5.0 remains a low-volume academic demonstration deployment, not a commercial production approval. Before accepting real customers and live payments:

1. Complete a real Paystack test-mode transaction on the deployed Render service and confirm the callback, webhook signature, transaction reference, amount, currency, order status and stock deduction. Do not share secret keys in chat or Git.
2. Deploy the included `scripts/google-apps-script/Code.gs` relay from `kora.cart.ng@gmail.com`, then enable it in Render. The Render Blueprint intentionally keeps outbound email disabled until this is done.
3. Perform a real ImageKit upload, replacement and deletion using the Render-configured private key.
4. Configure and test a TiDB backup/export and a restore into a separate database. Preserve the Laravel `APP_KEY`; it is required to decrypt vendor bank details stored by the withdrawal encryption migration.
5. Review Render, TiDB and ImageKit usage and limits. Render Free has no uptime SLA and is explicitly positioned for testing/hobby projects rather than production workloads.
6. Decide whether to add a durable queue worker or payment-reconciliation mechanism. Render Free currently uses the synchronous queue and schedules webhook verification after the HTTP response; if that post-response job fails due to a transient Paystack/API or database error, Laravel's normal durable queue retry mechanism is not available on this service plan.
7. Keep vendor payouts manual unless a separate Paystack Transfers integration is implemented and tested. The current administrator “Mark paid” action records a manual bank payment in the ledger; it does not initiate a bank transfer.
8. Consider email verification and multi-factor authentication for administrator accounts before commercial launch.

The production URL could not be independently reached from the audit execution environment, and production credentials are intentionally not available to the audit. Consequently, live service checks are marked **not externally verified**, not passed.

## Project structure

- `app/Models` — Eloquent models and relationships.
- `app/Http/Controllers` — customer, vendor, administrator, delivery and payment workflows.
- `app/Services` — checkout, cart, payment, shipment, notifications and audit logic.
- `database/migrations` — relational database schema.
- `database/seeders` — roles, administrator, categories and optional demo catalogue.
- `resources/views` — Blade storefront and role-specific dashboards.
- `public/assets` — KoraCart visual identity and responsive styles.
- `routes/web.php` — web routes and access boundaries.
- `Dockerfile` and `docker-compose.yml` — container deployment configuration.

## Brand identity

- Forest green: `#173D35`
- Warm orange: `#F4A340`
- Warm ivory: `#F7F4ED`
- Tagline: **Everything you need. One marketplace.**

### Apache routing on Render

The Docker image enables Apache `mod_rewrite` and `AllowOverride All` for Laravel's `public` document root. Keep `public/.htaccess`; it forwards application URLs to Laravel's front controller. Render's health check uses Laravel's `/up` endpoint.


## Seller Centre pages (v2.2)

The seller portal includes dedicated pages for vendor applications and application status, the approved seller dashboard, shop profile editing, product listing and forms, vendor order list and detail views, and earnings/withdrawal management. These views use the existing vendor controllers and route names; they do not introduce a separate vendor workflow or change the marketplace database schema.

The `VendorPortalViewsTest` feature test exercises the customer application pages and the approved seller's dashboard, shop, product, order and finance pages. Run the complete feature suite in GitHub Actions or another PHP environment with Composer dependencies and `pdo_sqlite` installed before deploying.

### User activation and role access

New user models default to active, matching the `users.is_active` database
column default. Role-protected routes also require an active account and the
appropriate role. Automated feature tests should explicitly set `is_active`
for active test users so authorization assertions exercise the intended role
and resource-ownership rules.

### Email delivery on Render Free

Render Free blocks outbound SMTP ports 25, 465 and 587. KoraCart therefore defaults to `MAIL_MAILER=array` and `MAIL_DELIVERY_ENABLED=false` until its HTTPS Google Apps Script relay is configured. This avoids attempting blocked SMTP connections and avoids writing password-reset links to application logs. The relay source and setup instructions are in `scripts/google-apps-script/Code.gs` and `DEPLOYMENT_CONTEXT.txt`. It uses the `kora.cart.ng@gmail.com` Google account without an App Password. Google consumer Apps Script MailApp currently allows 100 email recipients per day, so this is intended for low-volume project testing rather than a production-scale marketplace.


## Production smoke testing (v2.3.1)

KoraCart includes a read-only Playwright smoke suite for the deployed Render service. It does not create accounts, change products or orders, submit checkout forms, request withdrawals, update delivery statuses, or initiate Paystack transactions.

### When it runs

- Daily at 08:00 West Africa Time (07:00 UTC).
- Manually after a Render deployment from GitHub Actions by selecting **KoraCart Production Smoke Tests** and choosing **Run workflow**. You may supply the deployed full commit SHA as an optional input; the workflow waits until Render reports that exact release before testing.

The default production URL is `https://koracart.onrender.com`. If the production hostname changes, set the repository Actions variable `KORACART_PRODUCTION_URL`.

The public `/health/release` endpoint returns only a status value and the current Render Git commit SHA. It lets a manually triggered run wait for the exact commit shown in Render's Deploys page. It does not expose application configuration or secrets. The smoke workflow is deliberately not triggered by `workflow_run`: Render is configured with `autoDeployTrigger: checksPass`, so a post-CI workflow that waits for deployment could itself be counted as a pending GitHub check and block the deploy.

### Public checks

The Playwright suite checks:
- Laravel health and deployed release identity.
- Homepage branding and navigation.
- Product catalogue and a read-only search request.
- Product detail and seller storefront pages when published products exist.
- Login, registration and password recovery page rendering.
- Guest redirection from customer, vendor, administrator and delivery-only routes.

### Optional authenticated checks

To test the read-only pages behind each role, create dedicated production test accounts and add the following as **GitHub Actions repository secrets** (not repository variables):

| GitHub secret | Required account |
|---|---|
| `KORACART_SMOKE_CUSTOMER_EMAIL` / `KORACART_SMOKE_CUSTOMER_PASSWORD` | Active customer |
| `KORACART_SMOKE_VENDOR_EMAIL` / `KORACART_SMOKE_VENDOR_PASSWORD` | Active, approved vendor with an active shop |
| `KORACART_SMOKE_ADMIN_EMAIL` / `KORACART_SMOKE_ADMIN_PASSWORD` | Dedicated active administrator test account |
| `KORACART_SMOKE_DELIVERY_EMAIL` / `KORACART_SMOKE_DELIVERY_PASSWORD` | Active delivery-personnel test account |

Each role check is skipped when its credentials are not configured. These checks only sign in and open existing pages. They do not submit forms or alter production records. Use dedicated test accounts rather than personal or primary administrator accounts.

### Payment and transactional limitations

The production smoke suite deliberately does not create Paystack transactions or invoke the live webhook. Payment idempotency, webhook signatures, stock reservation, checkout splitting, shipment earnings and mail-relay signing remain covered by Laravel feature tests. A separate controlled Paystack test-mode transaction and delivery lifecycle test should be performed before accepting real customer payments.

### Reading the report

Open the GitHub Actions run named **KoraCart Production Smoke Tests**. The Playwright HTML report, traces and failure screenshots are uploaded as an artifact even when a test fails. A skipped authenticated test means the corresponding GitHub secrets have not been configured; it is not evidence that the role workflow passed.

### Production homepage link assertion

The Playwright homepage smoke test validates the Explore products link by
resolving its URL against the current page, checking that it is same-origin,
and checking its `/shop` pathname. This accepts both relative links and
absolute URLs generated from Laravel's `APP_URL`.

## Isolated browser functional acceptance tests (v2.4.0)

The `Browser functional acceptance tests` job runs a complete browser journey against a fresh, isolated SQLite database inside GitHub Actions. It does **not** connect to the Render production database, use production accounts, or send real payments. The job starts the Laravel application on the GitHub runner and starts `scripts/fake-paystack.mjs`, a local deterministic simulator that implements the Paystack transaction-initialisation and verification endpoints used by the application. The browser completes a clearly labelled simulated test payment.

The functional workflow runs after the Laravel PHPUnit feature suite on pushes to `main` and pull requests. It is pinned to Ubuntu 24.04, installs Chromium, creates fresh QA identities, starts the local application and fake gateway, and uploads its Playwright HTML report, screenshots, videos and traces as a GitHub Actions artifact.

### End-to-end workflows covered

- Customer registration and authenticated session.
- Customer vendor application, pending status and administrator approval.
- Administrator category creation and visibility toggling.
- Vendor product creation, editing and archiving.
- Public product discovery and seller storefront availability.
- Cart add, quantity update and removal.
- Multi-vendor checkout with two different sellers in one order.
- Checkout address capture and persistence.
- Paystack transaction initialisation, test checkout callback and server-side transaction verification through the local simulator.
- Signed webhook acceptance, invalid-signature rejection and duplicate-event handling.
- Vendor order progression from paid to processing and ready for dispatch.
- Administrator assignment of delivery personnel to both seller shipments.
- Delivery personnel updates through picked up, in transit, out for delivery and delivered.
- Customer order tracking and delivered-item review.
- Vendor earnings release after delivery, withdrawal request, administrator approval and payment recording.

The suite uses disposable test identities and a fresh SQLite database. Test data disappears when the GitHub-hosted runner is destroyed. It deliberately does not use Render, TiDB, ImageKit, Gmail, or a real Paystack account. ImageKit uploads and webhook-signature unit coverage remain in the Laravel feature suite.

### Important Paystack distinction

The local simulator validates KoraCart's Paystack integration code path, including request payload, authorization redirect, callback verification, settlement, and webhook handling. It does not prove that the production Paystack keys, webhook URL, merchant account, or network connectivity are configured correctly. Before accepting real payments, perform a separately controlled transaction using Paystack's official test keys on a non-production/staging setup and verify the real webhook delivery.

### Running the functional suite

The suite is run automatically by GitHub Actions as part of **KoraCart CI**. Open the workflow run and inspect the job **Browser functional acceptance tests**. Download the artifact named `koracart-functional-e2e-<run number>` for the HTML report and diagnostics.

The test-only seeder `FunctionalTestSeeder` is intended solely for the isolated CI database. Do not run it against the production database. The QA passwords are test-only values and must never be reused for real accounts.

### Isolated browser functional acceptance tests

The GitHub Actions `browser-functional-tests` job runs the Playwright suite
against a fresh SQLite database and local Laravel server. It uses a local
Paystack simulator; it does not call Paystack or use production records. Each
role runs in a separate browser context. The QA vendor who applies for and
receives approval retains the same authenticated browser session throughout
the lifecycle test; the existing demo seller, customer, administrator and
delivery user use their own contexts. The suite can be run with:

```bash
npm install
npx playwright install chromium
npm run test:functional-e2e
```

The CI workflow provisions PHP dependencies, SQLite, Chromium and the local
fake gateway automatically. Do not run `FunctionalTestSeeder` against the
production database.
