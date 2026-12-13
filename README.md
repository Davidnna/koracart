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

The application supports Paystack’s current timestamped `Paystack-Signature` header using the webhook signing secret (`whsec_...`), including a five-minute replay window and multiple active secrets during rotation. It retains compatibility with the legacy `X-Paystack-Signature` header while it is still enabled. Signed payment events are dispatched to the payment-processing job and verified server-side. Local Docker development uses a database queue and a separate worker; the zero-cost Render deployment uses `QUEUE_CONNECTION=sync`, so the same job is processed within the web request without a paid worker. The supplied environment example and Render Blueprint contain the KoraCart Gmail SMTP sender settings. However, Render Free blocks outbound SMTP ports 25, 465 and 587, so Gmail SMTP cannot deliver messages from that plan. For live password-reset and transactional email on Render Free, integrate an HTTPS-based transactional email API with an authorised sender. Until that is configured, do not assume email delivery is active. Do not put the Paystack secret key in frontend code, commit it to Git, or send it through chat. KoraCart stores payment references and verification metadata, not customers' card numbers or CVVs.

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
- **Transactional email:** the current source contains Gmail SMTP settings, but Render Free blocks outbound SMTP ports 25, 465 and 587. Configure an HTTPS-based email API and an authorised sender before relying on password resets or customer/vendor email notifications.

### Render Blueprint setup

1. Create a free Render account and connect the GitHub repository `Davidnna/koracart`.
2. Create a Blueprint from the repository root and select the included `render.yaml`. It provisions exactly one **Free** web service named `koracart` in the Singapore region; it does not create a paid MySQL server, worker, cron job, or persistent disk.
3. Create a free MySQL-compatible TiDB Cloud Starter instance. Set its monthly spending limit to **$0**. Copy its public endpoint, port, database name, username, and password into the Render environment variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. TiDB Starter requires TLS; the Blueprint points PDO at the container's CA bundle using `MYSQL_ATTR_SSL_CA`.
4. Create an ImageKit free account and generate a private API key with media upload/read-write permission. Add it to `IMAGEKIT_PRIVATE_KEY` in Render. The private key must remain a secret; the application uploads server-side and stores the returned public URL and file ID.
5. Add a valid Laravel `APP_KEY`, the KoraCart administrator email and a strong password, plus Paystack **test** public, secret, and webhook signing keys. Generate the key as a 32-byte Laravel key (for example, with `php artisan key:generate --show` in a PHP/Laravel environment, or the PowerShell command in `DEPLOYMENT_CONTEXT.txt`). Enter it only in Render's secret field. Do not put credentials in GitHub or this repository.
6. Keep `RUN_MIGRATIONS=true`, `RUN_SEEDERS=true`, and `SEED_DEMO_DATA=false`. The container entrypoint runs migrations and idempotent base seeding at startup. The first successful start creates the administrator and base categories.
7. Deploy. Use the free `onrender.com` URL generated by Render; do not purchase a domain for the academic demonstration.
8. Before relying on password-reset or transactional email, configure an HTTPS-based transactional email API with an authorised sender. The supplied Gmail SMTP settings cannot deliver through Render Free because outbound SMTP ports are blocked.

### How the free deployment handles background work and persistence

- `QUEUE_CONNECTION=sync` processes the Paystack verification job in the web request, so no paid queue worker is required. Webhook processing remains idempotent; verify it with Paystack test events.
- Reservation expiry is run opportunistically on incoming application traffic, at most once every five minutes using the database cache. This avoids a paid Render cron service. If the site receives no traffic, expiry processing waits until the next request; payment verification independently detects expired reservations and marks late payments for review. This is an intentional free-tier compromise: order expiry is not guaranteed to run at the exact expiry minute when the site is idle.
- Sessions and cache use database-backed tables, so they survive Render container restarts. Product and shop image uploads are sent to ImageKit; the ephemeral Render filesystem is not used for persistent media.
- The supplied Render Blueprint contains Gmail SMTP settings, but Render Free blocks outbound SMTP ports 25, 465 and 587. Email delivery is therefore not verified on the current free service; configure an HTTPS-based transactional email API and an authorised sender before relying on password resets or customer/vendor email notifications.

### Free-tier limitations and cost boundary

Render Free services are intended for testing, hobby projects and previews; they have no uptime SLA, can sleep/restart, and do not provide persistent disks, workers, cron jobs, or one-off shell commands. TiDB and ImageKit also enforce free usage quotas. Monitor all three dashboards and keep each provider's spending/overage controls disabled where available. If any free quota is exceeded, functionality may be throttled or suspended rather than remaining available at no cost.

The infrastructure subscription target is **$0 per month** while usage remains within these free quotas. Paystack's transaction-processing fees are separate and apply only to successful live transactions; test-mode payments do not settle real funds. A custom domain is also excluded unless one is already owned.

### Pre-launch acceptance checks

Before presenting the application, verify registration and login, administrator seeding, vendor approval, product and shop image upload/replacement, customer checkout, Paystack test callbacks and signed webhooks, inventory reservation and expiry, delivery updates, vendor settlement records, password-reset email (if Resend is configured), and database export/restore. Keep a separate database export because the free TiDB tier's free usage allowance is not a substitute for an independent backup.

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
