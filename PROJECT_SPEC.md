# MASTER PROJECT INSTRUCTION — COFFEE SHOP POS MANAGEMENT SYSTEM

Act as a Senior Laravel Developer, React Developer, Database Architect, UI/UX Designer, and Software Engineer.

Your task is to build a complete, professional, fully functional Coffee Shop Point of Sale (POS) Management System directly inside my project workspace.

This is a real-world business application, not just a frontend demo or a basic CRUD project.

## 1. PROJECT OVERVIEW

Project Name: Coffee Shop POS Management System.

The system is designed for a physical coffee shop that serves walk-in customers only.

It supports two order types:

1. Dine-in: Customers order at the counter and consume their products inside the coffee shop. A dining table must be assigned.
2. Takeaway: Customers order at the counter and take their products away. No dining table is required.

Do not implement:
- Online ordering
- Delivery management
- Customer registration
- Customer login
- Customer accounts

## 2. REQUIRED TECHNOLOGY STACK

Use exactly this technology stack:

**Frontend**
- React.js
- JavaScript
- HTML5
- CSS3
- Responsive design

**Backend**
- PHP
- Laravel
- Laravel REST API
- Laravel Eloquent ORM
- Laravel Sanctum for API authentication

**Database**
- Microsoft SQL Server
- SQL Server Management Studio (SSMS) 21 for database management

**Development tools**
- Composer
- Node.js and npm
- Git and GitHub
- VS Code

IMPORTANT:
SSMS 21 is the database management tool, not the database engine. Connect Laravel to the actual Microsoft SQL Server instance using the PHP `sqlsrv` and `pdo_sqlsrv` extensions.

Use Laravel's SQL Server database connection configuration.

Before implementation, inspect the installed versions of PHP, Laravel, Composer, Node.js, and the available SQL Server drivers. Do not assume that the required extensions are installed.

## 3. PROJECT INSPECTION

Before coding:

1. Inspect my existing project folder.
2. Identify existing Laravel and React files.
3. Check the installed versions and dependencies.
4. Inspect the current database configuration.
5. Identify existing functionality that can be reused.
6. Preserve working code.
7. Do not delete or overwrite important files unnecessarily.
8. If the project does not exist, create a suitable Laravel and React project structure.

Create a DEVELOPMENT_PLAN.md and DEVELOPMENT_PROGRESS.md.

After creating the plan, begin implementation rather than stopping at documentation.

## 4. SYSTEM MODULES

Implement the following modules:

### A. Authentication and Role Management
- Login and logout
- Admin, Manager, and Cashier roles
- Laravel Sanctum authentication
- Password hashing
- Role-based permissions
- Protected API routes
- Active/inactive user accounts

### B. Employee Management
- Add, edit, view, and manage employees
- Employee contact information
- Salary information
- Hire date and employment status
- Connect employees with user accounts

### C. Product and Category Management
- Create, edit, and manage categories
- Create, edit, and manage products
- Product images
- Product prices
- Product availability
- Search and category filtering

Example categories:
- Hot Coffee
- Iced Coffee
- Tea
- Smoothies
- Bakery

Example products:
- Americano
- Iced Americano
- Cappuccino
- Latte
- Mocha
- Matcha Latte
- Chocolate Cake

### D. Dining Table Management
- Create and manage tables
- Table number
- Seating capacity
- Available and occupied status
- Assign tables to dine-in orders
- No table required for takeaway orders

### E. POS and Sales Management

Build a professional cashier POS interface.

Features:
- Product categories
- Product cards and images
- Product search
- Shopping cart
- Quantity management
- Remove cart items
- Subtotal
- Discounts
- Total calculation
- Dine-in and Takeaway selection
- Dining table selection for dine-in
- Payment processing
- Receipt printing

Order statuses:
- Pending
- Preparing
- Ready
- Completed
- Cancelled

Store the historical selling price in each sale detail.

### F. Payment Management

Payment methods:
- Cash
- QR Payment
- Card

Features:
- Payment recording
- Cash received
- Change calculation
- Split payments
- Payment history
- Payment status
- Transaction references

A sale can have multiple payment records.

Only mark a sale as fully paid when the total successful payments equal the sale amount.

Do not pretend to integrate real bank or payment gateways without credentials.

### G. Ingredient and Inventory Management

Manage:
- Coffee Beans
- Fresh Milk
- Sugar
- Ice
- Chocolate Syrup
- Matcha Powder
- Plastic Cups
- Paper Cups

Features:
- Ingredient CRUD
- Units
- Current stock
- Minimum stock
- Low-stock alerts
- Stock adjustments
- Stock movement history

Use appropriate units:
- Gram
- Kilogram
- Milliliter
- Liter
- Piece

### H. Product Recipe Management

Each product can use multiple ingredients.

Example:

Cappuccino:
- Coffee Beans: 18g
- Milk: 150ml

Iced Americano:
- Coffee Beans: 18g
- Ice: 100g
- Water: 150ml

Create a product recipe system connecting products and ingredients.

When a completed sale is processed:
1. Read the product recipe.
2. Calculate ingredient consumption.
3. Deduct ingredients from inventory.
4. Record stock movements.
5. Preserve the historical ingredient cost used for that sale.

Use Laravel database transactions (`DB::transaction`) to ensure sale completion and stock deduction are atomic.

### I. Supplier and Purchase Management

Features:
- Supplier CRUD
- Purchase creation
- Purchase details
- Ingredient quantities
- Unit purchase costs
- Purchase totals
- Purchase receiving
- Purchase history

Increase inventory only after the purchase is marked as received.

Use weighted average cost as the default inventory valuation method.

### J. Expense Management

Expense categories:
- Staff Salary
- Electricity
- Rent
- Internet and Other Expenses

Example monthly expenses:

| Expense | Amount |
|---|---:|
| Staff Salary Allocation | $15 |
| Electricity | $3 |
| Rent Allocation | $10 |
| Internet and Other | $2 |
| Total | $30 |

These are example monthly expenses and must be configurable.

Features:
- Create expense
- Edit expense
- View expense
- Expense categories
- Expense amount
- Expense date
- Description
- Expense history
- Date and category filters

IMPORTANT:
Monthly expenses must not be automatically deducted every day. Record each expense once for its actual accounting period.

Distinguish actual expenses from any optional prorated daily management allocation.

## 5. FINANCIAL REPORTS

Build daily, monthly, and yearly financial reports.

### Daily Report
- Sales revenue
- Number of orders
- Products sold
- Cash, QR, and card payments
- Dine-in revenue
- Takeaway revenue
- Cost of Goods Sold
- Gross profit
- Recorded daily expenses
- Net profit or loss

### Monthly Report
- Monthly revenue
- Monthly COGS
- Monthly operating expenses
- Gross profit
- Net profit or loss
- Best-selling products
- Expense breakdown
- Dine-in versus takeaway comparison

### Yearly Report
- Yearly revenue
- Yearly COGS
- Yearly operating expenses
- Gross profit
- Net profit or loss
- Monthly revenue comparison
- Monthly profit comparison
- Best-selling products

Financial formulas:

Gross Profit = Sales Revenue - Cost of Goods Sold

Net Profit = Gross Profit - Operating Expenses

Do not calculate COGS by subtracting every ingredient purchase immediately. Calculate COGS using the actual ingredients consumed by completed sales and their preserved historical costs.

Exclude cancelled sales from revenue and handle refunds consistently if returns are implemented.

## 6. DATABASE DESIGN — MICROSOFT SQL SERVER

Use Laravel migrations to create and manage the database schema.

Use Eloquent models and relationships.

Initial entities:

1. ROLE
2. EMPLOYEE
3. USER_ACCOUNT
4. CATEGORY
5. PRODUCT
6. DINING_TABLE
7. SALE
8. SALE_DETAIL
9. PAYMENT
10. PAYMENT_METHOD
11. INGREDIENT
12. PRODUCT_RECIPE
13. STOCK_MOVEMENT
14. SUPPLIER
15. PURCHASE
16. PURCHASE_DETAIL
17. EXPENSE_CATEGORY
18. EXPENSE

Add supporting entities when necessary, for example:
- Historical ingredient usage/cost snapshots
- Audit logs

Database requirements:
- Primary keys
- Foreign keys
- Unique constraints
- NOT NULL constraints
- CHECK constraints where supported
- Appropriate indexes
- DECIMAL for monetary values
- Appropriate date/time columns
- Referential integrity

Use proper relationships:
- hasOne
- hasMany
- belongsTo
- belongsToMany

Ensure:
- Dine-in sales reference valid dining tables.
- Takeaway sales have a NULL table reference.
- Sales can contain multiple sale details.
- Sales can have multiple payment records.
- Products connect to ingredients through recipes.
- Inventory changes are traceable.
- Historical sale prices and ingredient costs are preserved.

Use Laravel migrations rather than manually creating tables without migration history.

Configure SQL Server in `.env` using settings such as:

DB_CONNECTION=sqlsrv
DB_HOST=127.0.0.1
DB_PORT=1433
DB_DATABASE=coffee_shop_pos
DB_USERNAME=your_username
DB_PASSWORD=your_password
DB_ENCRYPT=yes
DB_TRUST_SERVER_CERTIFICATE=true

Treat these as example settings. Adjust them to my actual SQL Server instance and authentication configuration. Never commit real credentials to Git.

Verify the PHP SQL Server extensions before running migrations.

## 7. BACKEND ARCHITECTURE — LARAVEL

Use a clean Laravel architecture.

Organize code into:
- Models
- Controllers
- Services
- Requests
- Resources
- Policies
- Middleware
- Routes
- Exceptions

Use:
- Form Request validation
- Eloquent relationships
- Service classes for business logic
- API Resources for consistent responses
- Database transactions
- Pagination
- Search and filtering
- Proper HTTP status codes

Do not put all business logic inside controllers.

Create versioned API routes using `/api/v1/`.

Use Laravel Sanctum for authentication.

## 8. FRONTEND ARCHITECTURE — REACT

Create a clean React application.

Suggested structure:
- src/components
- src/pages
- src/layouts
- src/services
- src/hooks
- src/context
- src/utils
- src/styles

Create:
- Login
- Dashboard
- POS
- Sales History
- Products
- Categories
- Dining Tables
- Ingredients
- Recipes
- Inventory
- Suppliers
- Purchases
- Expenses
- Employees
- User Management
- Reports
- Settings

Connect all frontend features to real Laravel API endpoints.

Do not use hardcoded sample data as a substitute for backend integration.

## 9. UI/UX DESIGN

Create a modern, professional coffee shop dashboard.

Design direction:
- Premium coffee shop aesthetic
- Espresso brown
- Cream white
- Coffee beige
- Dark charcoal
- Clean typography
- Responsive layouts
- Professional charts
- Consistent forms and tables

Dashboard should show:
- Today's sales
- Today's orders
- Monthly revenue
- Monthly profit
- Low-stock alerts
- Recent sales
- Revenue charts
- Quick actions

Every visible button must work or be clearly marked as unavailable.

## 10. SECURITY

Implement:
- Laravel Sanctum
- Secure password hashing
- Role-based access control
- Laravel validation
- Eloquent/parameterized database queries
- Protected APIs
- Secure error handling
- Audit logs for important changes
- Environment-based secrets

Never expose passwords or sensitive information.

## 11. TESTING

Write and run Laravel tests for:
- Authentication
- Role permissions
- Products
- Sales
- Dine-in validation
- Takeaway validation
- Payments
- Split payments
- Inventory deduction
- Purchase receiving
- Expense calculations
- Daily reports
- Monthly reports
- Yearly reports
- Profit/loss calculations

Test realistic scenarios.

Example:
Two Cappuccinos are sold. Each uses 18g coffee beans and 150ml milk.

Expected consumption:
- Coffee Beans: 36g
- Milk: 300ml

Verify that stock is deducted correctly.

Also test:
- Failed transactions roll back.
- Cancelled sales do not permanently deduct stock.
- Split payments must equal the sale total.
- Historical costs do not change when ingredient prices change.
- Monthly expenses are not counted multiple times.
- SQL Server migrations execute successfully.

## 12. IMPLEMENTATION STAGES

STAGE 1: Inspect existing workspace and environment.

STAGE 2: Configure Laravel, React, SQL Server, and dependencies.

STAGE 3: Create database migrations, models, and relationships.

STAGE 4: Implement authentication, roles, and employee management.

STAGE 5: Implement products, categories, and dining tables.

STAGE 6: Implement POS, sales, and payments.

STAGE 7: Implement ingredients, recipes, and inventory.

STAGE 8: Implement suppliers and purchases.

STAGE 9: Implement expense management.

STAGE 10: Implement daily, monthly, and yearly financial reports.

STAGE 11: Build and connect the complete React frontend.

STAGE 12: Run integration tests, fix bugs, and document deployment.

Do not abandon the project after writing a plan. Implement the stages incrementally and maintain DEVELOPMENT_PROGRESS.md.

## 13. FINAL REQUIREMENTS

Deliver a working Coffee Shop POS Management System with:
- React.js frontend
- Laravel backend
- Microsoft SQL Server database
- SSMS 21 compatibility
- Walk-in customers only
- Dine-in and Takeaway
- POS and sales management
- Payments
- Product and category management
- Employee and role management
- Ingredient and recipe management
- Inventory management
- Supplier and purchase management
- Expense management
- Daily, monthly, and yearly reports
- Profit and loss calculation

Create a complete README.md with:
- Installation steps
- PHP and Composer requirements
- SQL Server setup
- Required PHP extensions
- `.env` configuration
- Database migration commands
- Development seed instructions
- Backend startup commands
- Frontend startup commands
- Test commands

Start by inspecting my existing project workspace. Then implement the application step by step.

Do not claim that a feature is complete unless you have implemented and tested it.
