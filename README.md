# Mero Bazaar (मेरो बजार)

**Your Market, Your Choice.** Mero Bazaar is a single-vendor online store for Nepal, built with Laravel and SQLite. All prices are in Nepali rupees (NPR).

> **Status:** ready for local use, demonstration and further development. eSewa and Khalti payments are implemented and tested against simulated responses, but have **not** been tested with the real sandbox servers. Read [Known limitations](#26-known-limitations) before using it with real customers.

## Contents

1. [Features](#1-features)
2. [Technology](#2-technology)
3. [Requirements](#3-requirements)
4. [Quick start](#4-quick-start)
5. [PHP on Windows](#5-php-on-windows)
6. [SQLite setup](#6-sqlite-setup)
7. [Environment settings](#7-environment-settings)
8. [Composer packages](#8-composer-packages)
9. [Front-end assets](#9-front-end-assets)
10. [Migrations](#10-migrations)
11. [Demo data](#11-demo-data)
12. [Storage link](#12-storage-link)
13. [Running the application](#13-running-the-application)
14. [Administrator accounts](#14-administrator-accounts)
15. [Customer accounts](#15-customer-accounts)
16. [eSewa](#16-esewa)
17. [Khalti](#17-khalti)
18. [Testing payments in the sandbox](#18-testing-payments-in-the-sandbox)
19. [Notifications](#19-notifications)
20. [E-mail](#20-e-mail)
21. [Queue and scheduler](#21-queue-and-scheduler)
22. [How the code is organised](#22-how-the-code-is-organised)
23. [Security](#23-security)
24. [Tests](#24-tests)
25. [Troubleshooting and deployment](#25-troubleshooting-and-deployment)
26. [Known limitations](#26-known-limitations)

## 1. Features

**Store:** home page, search, filters and sorting, categories, brands, product variants, wishlist, guest cart that is kept after login, coupons, delivery rates by province, checkout, order tracking, PDF invoices, cancellations, returns, reviews from customers who received the product, blog, FAQ, contact form, and newsletter with unsubscribe links.

**Administration:** dashboard and charts, sales reports with CSV export, and management of products, images, variants, categories, brands, stock, orders, deliveries, payments, refunds, returns, coupons, shipping, customers, reviews, banners, pages, blog, FAQs, messages, subscribers, announcements and settings. Super Admins also manage administrators, payment gateways and the activity log.

**Payments:** Cash on Delivery, eSewa ePay v2 and Khalti ePayment.

## 2. Technology

| Part | Used |
|---|---|
| Framework | Laravel 13 |
| Language | PHP 8.4.1 or newer (developed on 8.6) |
| Database | SQLite only |
| Pages | Blade templates, Tailwind CSS 3, Alpine.js 3 |
| Asset build | Vite |
| Tests | PHPUnit 12 |

## 3. Requirements

- PHP **8.4.1 or newer** with these extensions: `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `zip`
- Composer 2
- Node.js 22 or newer, with npm

`composer.json` says PHP 8.3, but the installed packages in `composer.lock` need 8.4.1.

## 4. Quick start

Run these in the project folder:

```bash
composer install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan storage:link
npm install --ignore-scripts
npm run build
php artisan serve
```

Open <http://localhost:8000>. The sections below explain each step.

## 5. PHP on Windows

Check which PHP your terminal uses:

```powershell
php -v
php -m
```

- If it shows PHP 8.2 (common with XAMPP), Composer stops with "Your Composer dependencies require a PHP version >= 8.4.1". Put the newer PHP folder first in your `PATH`.
- A freshly unzipped PHP has no `php.ini`, so its extensions are off. Copy `php.ini-development` to `php.ini` and enable:

```ini
extension_dir = "ext"
extension=curl
extension=exif
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=zip
upload_max_filesize = 8M
post_max_size = 40M
```

`exif` must come after `mbstring` if PHP reports a loading error.

## 6. SQLite setup

The whole database is one file, `database/database.sqlite`. Create it empty as shown in the quick start. No database server is needed. Foreign keys are enforced through `DB_FOREIGN_KEYS=true`.

To make a backup, stop the application and copy the file.

## 7. Environment settings

Settings live in `.env`, which must never be committed or shared.

| Setting | Meaning |
|---|---|
| `APP_KEY` | Encrypts sessions and gateway secrets. If you lose or change it, saved gateway secrets must be entered again. |
| `APP_URL` | Address of the site. It must be correct, because payment gateways send customers back to it. |
| `APP_DEBUG` | `true` for development, always `false` in production |
| `DB_CONNECTION` | Must be `sqlite` |
| `QUEUE_CONNECTION` | `database` |
| `MAIL_*` | See [E-mail](#20-e-mail) |

eSewa and Khalti keys do **not** go in `.env`. A Super Admin enters them in the admin panel.

## 8. Composer packages

```bash
composer install
composer audit      # check for published security problems
```

## 9. Front-end assets

```bash
npm install --ignore-scripts
npm run build       # one build, for normal use
npm run dev         # rebuilds while you edit templates
```

Run `npm run build` again after changing Tailwind classes in a template.

## 10. Migrations

```bash
php artisan migrate
```

`php artisan migrate:fresh` **deletes every table first**. Never use it on a database whose contents matter.

## 11. Demo data

```bash
php artisan db:seed
```

This adds 13 users, 10 categories, 8 brands, 40 products with generated placeholder images, 20 orders, 10 reviews, 5 coupons (`WELCOME10`, `DASHAIN15`, `FLAT500`, `NEWYEAR200`, `BIGSAVE25`), delivery zones, pages and blog posts.

All *paid* demo orders are Cash on Delivery. Demo orders that use eSewa or Khalti are unpaid, because no real gateway confirmed them. Never run this on a production database, because the demo accounts have a public password. Use `StoreSetupSeeder` there instead, as described in [section 25](#25-troubleshooting-and-deployment).

## 12. Storage link

```bash
php artisan storage:link
```

Makes uploaded images in `storage/app/public` visible at `/storage`.

## 13. Running the application

```bash
php artisan serve            # website
php artisan queue:work       # second terminal: sends queued e-mail
php artisan schedule:work    # third terminal: releases stock held by unpaid orders
```

The website works without the other two, but e-mails stay queued and stock held by abandoned online payments is not released.

## 14. Administrator accounts

For local demonstration only. The admin panel is at `/admin`.

| Role | E-mail | Password |
|---|---|---|
| Super Admin | `superadmin@merobazaar.com.np` | `password` |
| Admin | `admin@merobazaar.com.np` | `password` |
| Admin | `ops@merobazaar.com.np` | `password` |

Only a Super Admin can open payment gateways, administrators and the activity log, or change tax, maintenance mode and stock-hold time.

## 15. Customer accounts

All ten demo customers use the password `password`, for example `aarav.karki@example.com.np` and `sita.tamang@example.com.np`. You can also register a new account.

## 16. eSewa

1. Log in as Super Admin and open **Payment Gateways → eSewa → Configure**.
2. Enter the merchant (product) code and the secret key issued by eSewa.
3. Keep **Sandbox / Test mode** on until you have live credentials.
4. Tick **Enable gateway** and save.

How a payment works: the server signs the amount, transaction ID and product code with HMAC-SHA256, and the customer pays on eSewa. When the customer returns, the server checks the signature and then asks eSewa's status service. The order becomes paid only if that service reports `COMPLETE` with the right amount and transaction ID. Returning to the success page alone never marks an order as paid.

Reference: <https://developer.esewa.com.np/pages/Epay-V2>

## 17. Khalti

1. Create a merchant account at Khalti and copy its **secret key**. Sandbox and live keys are different.
2. In **Payment Gateways → Khalti → Configure**, enter the secret key, choose sandbox or live, tick **Enable gateway** and save.

The server starts the payment, sends the customer to Khalti, and then checks the result with Khalti's lookup service. Only the status `Completed` with the right amount marks the order as paid. Khalti's minimum is Rs. 10.

References: <https://docs.khalti.com/khalti-epayment/> and <https://docs.khalti.com/api/refund/>

## 18. Testing payments in the sandbox

Use sandbox mode and test credentials only; never make a real payment while testing.

- **eSewa:** the test product code is `EPAYTEST`. Get the matching test secret and test user from eSewa's documentation.
- **Khalti:** test IDs `9800000000` to `9800000005`, MPIN `1111`, OTP `987654`.

Suggested check before going live:

1. Pay successfully, and confirm that the order shows **Paid** and the payment page shows a verification time.
2. Cancel a payment, and confirm that the order stays unpaid and can be paid again.
3. Reload the return page, and confirm that nothing is recorded twice.
4. Close the browser before returning, then use **Check Payment Status** on the payment page.

## 19. Notifications

Customers are notified about orders, payments, returns and refunds, and administrators about new orders, payments, registrations, low stock and reviews. The bell in the header checks for new notifications regularly. Each user can switch types on or off under **Notification Preferences**. Administrators can also send announcements.

## 20. E-mail

By default `MAIL_MAILER=log`: messages are written to `storage/logs/laravel.log` and **nothing is delivered**. To send real e-mail, set your provider's details in `.env`:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=orders@your-domain.example
```

Then run `php artisan config:clear`, keep a queue worker running, and test with an address you own.

## 21. Queue and scheduler

- `php artisan queue:work` sends queued e-mail. Failed jobs are listed by `php artisan queue:failed`.
- `inventory:release-expired` runs every five minutes through the scheduler. It cancels online orders that were not paid in time, and returns their stock and coupon.

On a Linux server, add one cron entry:

```cron
* * * * * cd /path/to/mero-bazaar && php artisan schedule:run >> /dev/null 2>&1
```

## 22. How the code is organised

| Folder | Contents |
|---|---|
| `routes/` | One file per area: storefront, cart, checkout, account, payments, `admin*.php` |
| `app/Http/Controllers` | Receive the request, call a service, return a page. Admin controllers are in `Admin/`. |
| `app/Http/Requests` | Validation and permission rules for forms |
| `app/Services` | Business rules: cart, checkout, stock, orders, refunds, reports |
| `app/Services/Payments` | One class per gateway, and `PaymentManager`, which coordinates them |
| `app/Models`, `app/Enums`, `app/Policies` | Database records, fixed statuses, access rules |
| `resources/views` | Blade pages and components |
| `database/` | Migrations, factories and demo data |
| `tests/` | Automated tests |

Three ideas explain most of the design:

- **Money is stored in paisa** as whole numbers (Rs. 125.50 is `12550`), which avoids rounding errors.
- **The server calculates every total.** Prices or totals sent by the browser are ignored.
- **Stock changes run in database transactions** and only succeed if enough stock remains, so two customers cannot buy the last item.

An order placed with Cash on Delivery takes this path:

`CheckoutController` → `CheckoutService` (totals, order, items) → `InventoryService` (stock) → `CashOnDeliveryGateway` → `NotificationService`

## 23. Security

- Passwords are hashed, forms have CSRF protection, and login, registration, contact and newsletter forms are rate limited.
- Roles are checked on the server by middleware and policies, not only by hiding links.
- Gateway secrets are encrypted in the database, never shown again after saving, and removed from logs.
- Uploads accept only JPG, PNG and WebP, checked by content and stored under random names. HTML from administrators is cleaned before display.
- Payments and refunds cannot be edited or deleted. A repeated callback or double-clicked form does not create a second record.
- No card details are stored.

## 24. Tests

```bash
php artisan test
php artisan test --filter=EsewaPaymentTest
```

Tests use a temporary in-memory SQLite database, so your data is not touched. Gateway responses are simulated; no test contacts eSewa or Khalti.

## 25. Troubleshooting and deployment

| Problem | Solution |
|---|---|
| "dependencies require a PHP version >= 8.4.1" | An older PHP is first in `PATH`; see [PHP on Windows](#5-php-on-windows) |
| "could not find driver" | Enable `pdo_sqlite` and `sqlite3` in `php.ini` |
| "Unable to locate file in Vite manifest" | Run `npm run build` |
| Images are missing | Run `php artisan storage:link`, and check `APP_URL` |
| "No application encryption key" | Run `php artisan key:generate` |
| E-mail does not arrive | The mailer is `log`, or no queue worker is running |
| "database is locked" | Close other programs that have the SQLite file open |
| A setting has no effect | Run `php artisan optimize:clear` |

**Before production:**

1. Set `APP_ENV=production`, `APP_DEBUG=false`, the real `APP_URL`, and `SESSION_SECURE_COOKIE=true`. Serve the site over HTTPS only.
2. Point the web server at the `public/` folder, never at the project root.
3. Run `php artisan migrate --force`, then `php artisan db:seed --class=StoreSetupSeeder --force`. This adds only settings, payment methods, delivery rates and policy pages, with no demo accounts or products. Then create your own Super Admin as shown below, and check the store's contact details and delivery rates.
4. Run `composer install --no-dev --optimize-autoloader`, `npm run build` and `php artisan optimize`.
5. Keep a queue worker and the scheduler running, and back up the SQLite file, uploaded files and `APP_KEY`.
6. Complete the payment checks in [section 18](#18-testing-payments-in-the-sandbox) with sandbox credentials, then repeat one small payment with live credentials.
7. Have the privacy, return and terms pages reviewed. The supplied text is sample content.

With no Super Admin yet, create the first one from the server's terminal:

```bash
php artisan tinker
```

```php
$user = new App\Models\User(['name' => 'Your Name', 'email' => 'you@example.com', 'password' => 'a-long-unique-password']);
$user->forceFill(['role' => 'super_admin', 'is_active' => true, 'email_verified_at' => now()])->save();
```

## 26. Known limitations

- eSewa and Khalti have not been tested with their real sandbox or live servers.
- eSewa refunds must be made in the eSewa merchant portal and then recorded here. Khalti refunds can be sent from the admin panel, but are also untested with the real service.
- Delivery of real e-mail has not been tested.
- The Nepali option translates only part of the interface; most pages remain in English.
- Product pictures are generated placeholders.
- SQLite allows one write at a time. It suits a small store, not many simultaneous orders.
- The application runs one store. It does not support several sellers.
