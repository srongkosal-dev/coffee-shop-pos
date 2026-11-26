# Development Progress

| Stage | Status | Notes |
|---|---|---|
| 1. Inspect workspace and environment | Done | Versions recorded in DEVELOPMENT_PLAN.md |
| 2. Configure Laravel, React, SQL Server | Done | Laravel 13 + Sanctum, React 19 + Vite 8, SQL Server `coffee_pos` connected |
| 3. Migrations, models, seeders | Done | 21 tables with FKs, CHECK constraints, filtered unique index; 21 models; reference + demo seeders; 5 schema tests pass on SQL Server |
| 4. Auth, roles, employees | Done | Sanctum login/logout/me, role middleware, inactive accounts blocked, employees CRUD, users CRUD (admin), audit log; 15 tests |
| 5. Products, categories, tables | Done | CRUD with validation, image upload to public/uploads/products, search + category filter, delete protection when history exists; 7 tests |
| 6. POS, sales, payments | Done | Checkout in one transaction, historical prices, dine-in/takeaway rules, table occupancy, discounts, status flow, split payments (cash/QR/card), change, void on cancel, SalePolicy; 17 tests |
| 7. Ingredients, recipes, inventory | Done | Ingredient CRUD with opening stock, recipes, stock deduction on completion in DB::transaction, cost snapshots, rollback on shortage, reversal on cancel, adjustments, movement history, low-stock filter; 11 tests |
| 8. Suppliers and purchases | Done | Supplier CRUD, purchases (ordered/received/cancelled), stock only on receive, weighted average cost, edit only while ordered; 7 tests |
| 9. Expenses | Done | Expense CRUD with category/month/date filters and totals, configurable expense categories, each expense counted once on its date; 6 tests |
| 10. Reports | Done | Daily/monthly/yearly reports (revenue, orders, payments by method, dine-in vs takeaway, COGS from saved costs, gross/net profit, best sellers, expense breakdown, monthly comparison, optional prorated allocation), dashboard, settings, audit log; 9 tests |
| 11. React frontend | Done | 18 pages on the real API: login, dashboard with charts, POS with split payments and receipt printing, sales queue/history, products, categories, tables, ingredients, recipes, inventory, suppliers, purchases, expenses, employees, users, reports, settings + audit log. Role-based menu and routes, responsive layout. Builds cleanly; checked in the browser (login, POS checkout, receipt, reports, stock deduction). |
| 12. Tests, fixes, README | Done | Full suite: 77 tests / 418 assertions passing on SQL Server. README with install, SQL Server, extensions, .env, migrations, seeding, startup, tests, deployment. |

## Log

- 2026-11-22: Created backend and frontend projects, enabled PHP extensions, installed SQL Server drivers, connected Laravel to SQL Server, wrote the plan.
- 2026-11-22: Stage 3 done. Tests run on SQL Server database coffee_pos_test.
- 2026-11-22: Stage 4 done (20 tests passing).
- 2026-11-22: Stage 5 done (27 tests passing). Enabled the gd PHP extension for image tests.
- 2026-11-22: Stage 6 done (44 tests passing).
- 2026-11-22: Stage 7 done (55 tests passing).
- 2026-11-22: Stage 8 done (62 tests passing).
- 2026-11-22: Stage 9 done (68 tests passing).
- 2026-11-22: Stage 10 done (77 tests passing). Backend API complete.
- 2026-11-22: Stage 11 done. Browser check: a 2 x Cappuccino cash sale completed, receipt shown, stock and daily report updated (COGS includes cups).
- 2026-11-22: Stage 12 done. Known lint notes: two data-loading effects set a loading flag (harmless).
- 2026-11-22: Added drink options (sugar level, ice level, size, add-ons) as configurable modifier groups. Options change price and stock use, are copied onto sale lines, shown on receipts and in sales history. Product Options admin page. 91 tests passing.
- 2026-11-26: Login help (show password, trim spaces, pos:reset-password command, reset-admin-password.bat). Added riel + dollar payments (exchange rate setting, KHR rounding, rate saved per sale, KHR payments with change, cash drawer by currency in reports, receipt in both currencies). 102 tests passing.
- 2026-11-26: Khmer / English language switch. Translations in frontend/src/i18n/km.js (English text is the key), Kantumruy Pro font for Khmer, choice remembered per browser. Receipts and dates follow the chosen language.
