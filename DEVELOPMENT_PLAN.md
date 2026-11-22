# Development Plan — Coffee Shop POS

This plan turns `PROJECT_SPEC.md` into concrete design decisions. Progress is tracked in `DEVELOPMENT_PROGRESS.md`.

## Environment (Stage 1 inspection, 2026-11-22)

| Item | Found |
|---|---|
| OS | Windows 11 |
| PHP | 8.5.12 TS x64 (php.ini at `%USERPROFILE%\php-config\php.ini`, loaded through the `PHPRC` variable) |
| SQL Server PHP drivers | sqlsrv + pdo_sqlsrv 5.14.0 |
| ODBC | ODBC Driver 17 for SQL Server |
| SQL Server | 2017 (14.0.2150), default instance `localhost:1433` |
| Composer | 2.10.2 |
| Laravel | 13.x with Sanctum 4 (`php artisan install:api`) |
| Node / npm | 22.17.0 / 10.9.2 |
| React / Vite | React 19, Vite 8 |

## Folder layout

```
coffee-shop-pos/
  backend/    Laravel REST API (/api/v1)
  frontend/   React + Vite single page app
  PROJECT_SPEC.md, DEVELOPMENT_PLAN.md, DEVELOPMENT_PROGRESS.md, README.md
```

## Key design decisions

1. **Database.** SQL Server database `coffee_pos` (development) and `coffee_pos_test` (automated tests). All tables come from Laravel migrations. Money is `DECIMAL(12,2)`, stock quantities are `DECIMAL(14,3)`, unit costs are `DECIMAL(14,4)`. SQL Server specific CHECK constraints and filtered unique indexes are added with raw SQL inside migrations, only when the driver is `sqlsrv`.
2. **Users and roles.** The Laravel `users` table is the USER_ACCOUNT entity. Each user has one role (admin, manager, cashier) and can optionally be linked to one employee. Inactive users cannot log in, and their tokens are revoked.
3. **Authentication.** Sanctum personal access tokens (Bearer token). The React app stores the token and sends it with every request.
4. **Permissions.** A `role` middleware protects route groups:
   - Admin: everything, including user management and settings.
   - Manager: everything except user accounts and settings.
   - Cashier: POS, sales, payments, and read-only product, category, table and ingredient lists.
5. **Sale lifecycle.** `pending → preparing → ready → completed`, or `cancelled` from any non-completed status (managers can also cancel a completed sale, which reverses stock and voids payments).
   - Checkout creates the sale, its details (with the historical selling price) and any payments in one transaction.
   - A sale can only be completed when it is fully paid.
   - **Stock is deducted at completion**, inside `DB::transaction`. Each ingredient used is saved in `sale_ingredient_usages` with the average cost at that moment, so COGS never changes later.
   - If any ingredient is short, completion fails and everything rolls back.
   - Cancelling a completed sale puts the stock back with `sale_reversal` movements.
   - Dine-in sales mark their table occupied; completion or cancellation frees it.
6. **Payments.** Methods: Cash, QR Payment, Card (records only, no real gateway). A sale can have many payments (split payments). The total of successful payments can never exceed the sale total. For cash, `amount_received` and `change_amount` are stored. `payment_status` is `unpaid`, `partial` or `paid`, and becomes `paid` only when successful payments equal the total.
7. **Inventory.** Each ingredient has one unit (g, kg, ml, l, pcs). Recipe and purchase quantities use that same unit. Every stock change writes a `stock_movements` row with the balance after the change.
8. **Purchases.** Status `ordered → received` (or `cancelled`). Stock increases only when a purchase is received, and the ingredient's average cost is updated with the weighted average formula: `new_avg = (old_stock × old_avg + qty × cost) / (old_stock + qty)`.
9. **Expenses.** Each expense is recorded once with its `expense_date` (the accounting date). Reports count it only in the period containing that date. The daily report also shows an optional, clearly labelled *prorated allocation* (this month's expenses ÷ days in the month) that does not affect the real net profit.
10. **Reports.** Revenue and COGS come only from completed sales (by `completed_at`). Gross profit = revenue − COGS. Net profit = gross profit − expenses in the period.
11. **Time zone.** `APP_TIMEZONE` (default `Asia/Phnom_Penh`) so daily reports follow the shop's local day.
12. **Audit log.** Important changes (users, products, prices, stock adjustments, purchases received, sale cancellations, expenses) are written to `audit_logs`.
13. **Images.** Product images are uploaded to `backend/public/uploads/products` (no symlink needed on Windows).

## Entities

roles, employees, users, categories, products, dining_tables, sales, sale_details, payments, payment_methods, ingredients, product_recipes, stock_movements, sale_ingredient_usages (historical cost snapshot), suppliers, purchases, purchase_details, expense_categories, expenses, audit_logs, settings.

## Backend structure

- `app/Models` — Eloquent models and relationships
- `app/Http/Controllers/Api/V1` — thin controllers
- `app/Http/Requests` — Form Request validation
- `app/Http/Resources` — API Resources (JSON shape)
- `app/Http/Middleware/EnsureUserHasRole.php` — role checks
- `app/Policies/SalePolicy.php` — who can cancel a sale
- `app/Services` — business logic (SaleService, PaymentService, InventoryService, PurchaseService, ReportService, AuditLogger)
- `app/Exceptions/BusinessRuleException.php` — 422 errors for broken business rules
- `routes/api.php` — `/api/v1/...`

## Frontend structure

`src/components`, `src/pages`, `src/layouts`, `src/services` (API client), `src/hooks`, `src/context` (auth), `src/utils` (formatting), `src/styles` (coffee theme). Libraries: react-router-dom, recharts.

## Stages

1. Inspect workspace and environment
2. Configure Laravel, React, SQL Server, dependencies
3. Migrations, models, relationships, seeders
4. Authentication, roles, employees, users
5. Categories, products, dining tables
6. POS, sales, payments
7. Ingredients, recipes, inventory
8. Suppliers and purchases
9. Expenses
10. Reports
11. React frontend
12. Full test run, bug fixes, README
