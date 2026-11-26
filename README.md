# Coffee Shop POS Management System

A point of sale and back-office system for a walk-in coffee shop (dine-in and takeaway).

- **Backend:** Laravel 13 REST API (`/api/v1`), Eloquent, Sanctum token auth
- **Frontend:** React 19 + Vite 8 (JavaScript, CSS), React Router, Recharts
- **Database:** Microsoft SQL Server (managed with SSMS 21)

```
coffee-shop-pos/
  backend/     Laravel API
  frontend/    React app
  PROJECT_SPEC.md          the original requirements
  DEVELOPMENT_PLAN.md      design decisions
  DEVELOPMENT_PROGRESS.md  what was built, stage by stage
```

## Features

Khmer / English language switch (top bar and login page) · Login with roles (admin, manager, cashier) · employees and user accounts · products with photos, categories, dining tables · POS with dine-in/takeaway, drink options (sugar level 0-125%, ice level, size, add-ons such as an extra shot), discounts, split payments (cash, QR, card), change and receipt printing · order queue (pending → preparing → ready → completed, or cancelled) · ingredients, recipes and automatic stock deduction · stock adjustments and movement history · suppliers and purchases with weighted average cost · expenses · daily, monthly and yearly profit and loss reports · dashboard · audit log.

## Quick start (Windows, after installation)

Double-click **start-pos.bat** (or the *Coffee Shop POS* desktop shortcut). It starts the API and the website in two minimized windows and opens http://localhost:4173. Double-click **stop-pos.bat** to stop.

## 1. Requirements

| Tool | Version used |
|---|---|
| PHP | 8.3 or newer (built with 8.5, Thread Safe x64) |
| Composer | 2.x |
| Node.js / npm | Node 20+ (built with 22) |
| Microsoft SQL Server | 2017 or newer (any edition, Express works) |
| ODBC Driver for SQL Server | 17 or 18 |
| SSMS | 21 (to manage the database) |

### Required PHP extensions

`openssl`, `mbstring`, `fileinfo`, `curl`, `zip`, `pdo_sqlite`, `gd` (image tests), `intl`, and the Microsoft SQL Server drivers **`sqlsrv`** and **`pdo_sqlsrv`**.

On Windows:

1. Download "Microsoft Drivers for PHP for SQL Server" and copy the DLLs that match your PHP version and thread safety, e.g. `php_sqlsrv_85_ts_x64.dll` and `php_pdo_sqlsrv_85_ts_x64.dll`, into PHP's `ext` folder.
2. In `php.ini` add `extension=sqlsrv_85_ts_x64` and `extension=pdo_sqlsrv_85_ts_x64`, and enable the other extensions listed above.
3. Check with `php -m`. You should see `sqlsrv` and `pdo_sqlsrv`.

> On this computer `php.ini` lives at `%USERPROFILE%\php-config\php.ini` and is found through the `PHPRC` environment variable. `backend\serve.bat` sets it for you.

## 2. SQL Server setup

1. Open SSMS and connect to your server (this project uses the default instance, `localhost`, port 1433).
2. Make sure **SQL Server and Windows Authentication mode** is enabled and TCP/IP is on (SQL Server Configuration Manager).
3. Create two databases: `coffee_pos` (the app) and `coffee_pos_test` (automated tests).
4. Use a SQL login that owns both databases. A dedicated login is safer than `sa`.

## 3. Backend installation

```powershell
cd backend
composer install
copy .env.example .env
php artisan key:generate
```

Edit `backend\.env`:

```
DB_CONNECTION=sqlsrv
DB_HOST=localhost
DB_PORT=1433
DB_DATABASE=coffee_pos
DB_USERNAME=your_sql_login
DB_PASSWORD=your_password
APP_TIMEZONE=Asia/Phnom_Penh
```

If your server forces encryption with a self-signed certificate, also uncomment `encrypt` / `trust_server_certificate` in `config/database.php` and set `DB_ENCRYPT=yes` and `DB_TRUST_SERVER_CERTIFICATE=true`.

`.env` is ignored by Git. Never commit real credentials.

### Database migrations and seed data

```powershell
php artisan migrate                 # create all tables
php artisan db:seed                 # reference data + development demo data
php artisan migrate:fresh --seed    # start over (DELETES all data)
```

The demo seeder creates a menu, recipes, tables, ingredients, suppliers, this month's example expenses, and three **development-only** accounts, all with the password `password`:

| Role | Email |
|---|---|
| Admin | admin@coffeepos.test |
| Manager | manager@coffeepos.test |
| Cashier | cashier@coffeepos.test |

Change these passwords (User Management) or deactivate the accounts before real use. On this PC they were already replaced with random passwords, saved in `HOSTING_LOGINS.txt`. To set your own: `php artisan pos:reset-password admin@coffeepos.test`. For production, run only `php artisan db:seed --class=ReferenceDataSeeder` and create your own admin user.

### Start the backend

```powershell
cd backend
.\serve.bat
```

The API runs at http://127.0.0.1:8000/api/v1.

## 4. Frontend installation

```powershell
cd frontend
npm install
npm run dev
```

Open http://localhost:5173. The Vite dev server forwards `/api` and `/uploads` to Laravel on port 8000, so start the backend first.

Production build: `npm run build` (output in `frontend/dist`). If the API is on another address, set `VITE_API_URL` (e.g. `https://pos.example.com/api/v1`) before building and configure CORS in Laravel.

## 5. Tests

Tests run against the SQL Server database `coffee_pos_test` (see `backend/phpunit.xml`); each test runs inside a transaction that is rolled back.

```powershell
cd backend
php artisan test
```

91 tests cover drink options (sugar/ice/size/add-ons and their stock effect), authentication, role permissions, employees and users, products, dine-in and takeaway rules, payments and split payments, inventory deduction (2 Cappuccinos = 36 g beans + 300 ml milk), rollback when stock is short, cancelled sales returning stock, historical costs not changing, purchase receiving with weighted average cost, expenses counted once, daily/monthly/yearly reports and profit/loss, and the SQL Server schema (tables, CHECK constraints, unique keys).

Frontend checks: `npm run lint` and `npm run build`.

## 6. Key business rules

- **Dine-in** orders need a free table; **takeaway** orders never have one (also enforced by a database CHECK constraint).
- Each sale line stores the **price at the time of sale**.
- A sale is **paid** only when successful payments equal the total. Payments can never exceed the total. Cash records the amount received and change.
- **Riel and dollars**: prices and reports are in USD; every sale also shows its total in riel (rate set in Settings, default 4,100 ៛ = $1, rounded to the nearest 100 ៛) and keeps the rate of that day. Payments can be in USD or KHR (cash or QR), split across both; paying the whole riel balance settles the bill; change can be given in riel. Daily reports show the cash in the drawer per currency.
- **Drink options** are asked in a popup when a drink is tapped. Each option can add to the price and change stock use: sugar and ice levels scale those ingredients, size scales the measured ingredients (not cups), add-ons add extra ingredients. The chosen options are copied onto the sale line, printed on the receipt and shown in sales history. Manage them under Product Options.
- **Stock is deducted when a sale is completed**, inside one database transaction. If any ingredient is short, nothing is saved.
- The ingredient cost at that moment is saved per sale (`sale_ingredient_usages`), so **COGS never changes later**.
- **Cancelling** a sale voids its payments and, if it was completed, returns its stock.
- **Purchases** add stock only when marked received, and update the **weighted average cost**.
- **Expenses** are counted once, in the period of their expense date. The daily report shows an optional prorated allocation separately; it is not part of net profit.
- Gross profit = revenue − COGS. Net profit = gross profit − expenses. Cancelled sales are excluded.

## 7. API overview

All endpoints are under `/api/v1` and need `Authorization: Bearer <token>` except login.

| Area | Endpoints |
|---|---|
| Auth | `POST auth/login`, `GET auth/me`, `POST auth/logout` |
| POS & sales | `GET/POST sales`, `GET sales/{id}`, `PATCH sales/{id}/status`, `POST sales/{id}/cancel`, `POST sales/{id}/payments`, `GET payments`, `GET payment-methods` |
| Menu | `categories`, `products`, `modifier-groups` (drink options) (POST `products/{id}` for image upload), `dining-tables` |
| Stock | `ingredients`, `GET/PUT products/{id}/recipe`, `POST ingredients/{id}/adjust`, `GET stock-movements` |
| Purchasing | `suppliers`, `purchases`, `POST purchases/{id}/receive`, `POST purchases/{id}/cancel` |
| Finance | `expenses`, `expense-categories`, `GET reports/daily?date=`, `reports/monthly?month=`, `reports/yearly?year=`, `GET dashboard` |
| Admin | `users`, `roles`, `GET/PUT settings`, `GET audit-logs` |

Cashiers can use the POS, sales and payments. Managers can also manage the menu, stock, purchases, expenses, employees and reports. Admins can do everything, including users and settings.

## 8. Deployment notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, a strong `APP_KEY`, and real database credentials in `.env`.
- Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`.
- Serve `backend/public` with IIS or Nginx + PHP-FPM, and serve `frontend/dist` as static files (route unknown paths to `index.html`).
- Make `backend/public/uploads` writable for product photos.
- Back up the SQL Server database regularly (SSMS → Tasks → Back Up).
