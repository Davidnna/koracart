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

The application supports Paystack’s current timestamped `Paystack-Signature` header using the webhook signing secret (`whsec_...`), including a five-minute replay window and multiple active secrets during rotation. It retains compatibility with the legacy `X-Paystack-Signature` header while it is still enabled. Signed payment events are queued for processing; a queue worker must be running. Successful transactions are then verified server-side. Configure `MAIL_MAILER=smtp` and your SMTP host, port, username and password to deliver transactional email and password-reset messages; the default local mailer writes messages to the log. Do not put the secret key in frontend code, commit it to Git, or send it through chat. KoraCart stores payment references and verification metadata, not customers' card numbers or CVVs.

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

The local Docker Compose app container can run migrations and seed development data at startup. Separate queue-worker and scheduler containers process payment webhooks and scheduled reservation expiry. MySQL data and uploaded public files are stored in Docker volumes. In the Render deployment, migrations run as a pre-deploy command and the initial administrator/categories are seeded once after the first successful deploy; routine container restarts do not reseed production data.

## Cloud deployment (Render)

KoraCart includes a Render Blueprint (`render.yaml`) for a multi-service cloud deployment. It provisions:

- A public Laravel web service with HTTPS and a `/up` health check.
- A private MySQL 8.4 service with a persistent database disk.
- A dedicated queue worker for payment and background jobs.
- A scheduled job that runs Laravel's scheduler every minute.
- Persistent storage for uploaded product and shop images.

The deployment uses Render's Frankfurt region. Database migrations run as a pre-deploy operation, while the initial administrator and base categories are seeded once after the first successful deployment. Demo catalogue seeding is disabled in production. Production seeding refuses to use the development fallback administrator password.

To deploy, place the contents of this project at the root of a GitHub repository, connect that repository to Render, and create a new Blueprint using `render.yaml`. During Blueprint creation, provide an administrator email, a strong administrator password, Paystack test public/secret keys, and the Paystack test webhook signing secret (`whsec_...`). The `PAYSTACK_WEBHOOK_SECRET` variable is included in the Blueprint and is required for the modern `Paystack-Signature` header. Test and live webhook signing secrets are separate; configure the matching secret for each environment. Keep all credentials in Render's environment settings; never commit them to the repository or send them through chat. Use Paystack test credentials for acceptance testing and switch to live credentials only after successful verification and approval.

The Blueprint uses paid Render compute and persistent disks. The smallest proposed configuration is an estimate only; confirm the current Render price and your workspace billing before provisioning. The application initially uses the `log` mail driver, so outbound email and password-reset delivery require SMTP credentials to be configured before those features are used operationally.

The GitHub Actions workflow runs the Laravel feature tests on pushes and pull requests. Render is configured to deploy after repository checks pass. Before public launch, verify registration, vendor approval, product uploads, checkout, Paystack callbacks and signed webhooks, stock reservation and release, delivery updates, vendor settlement, password reset and database backup/restore. Because the MySQL service is self-managed on a persistent disk, configure regular logical backups with `mysqldump` and test restoration; do not use a Render disk snapshot as the recovery method for the live MySQL data directory.

## Important application behaviour

- A parent customer order can contain several vendor orders.
- Each vendor can access only its own shop, products, vendor orders and financial records.
- Each vendor order has its own shipment and tracking history.
- Delivery personnel can update only shipments currently assigned to them.
- Stock is reserved during checkout and deducted only after verified payment.
- Expired unpaid orders release their stock reservations.
- Repeated Paystack webhooks are handled idempotently; a second successful payment for an already-paid order is flagged rather than fulfilling the order twice.
- All money is stored as integer kobo to avoid floating-point currency calculations.
- Product and delivery-address snapshots preserve the information used when an order was placed.

## Testing

Run the automated feature tests with:

```bash
php artisan test
```

The test suite covers storefront access, customer registration and role assignment, protected dashboards, vendor product ownership, customer order privacy and splitting a combined checkout into vendor-specific orders. Enable `pdo_sqlite` for the in-memory test database or use a dedicated test database; never point automated tests at production data.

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
