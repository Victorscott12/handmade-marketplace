# Handmade Market

**Development of a Handmade and Art Products Marketplace Platform**: final group project for the PHP course (team of 5).

Handmade Market is an online marketplace where artisans sell handmade and art products. It has three roles: **buyers** browse the catalog, keep a wishlist, check out from several shops at once and track their orders; **sellers (artisans)** run a shop with its own story and manage their products, orders and reviews; **admins** approve shops and products, manage users and categories, and moderate reviews.

## Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Database | MySQL / MariaDB (XAMPP), SQLite in memory for tests |
| Frontend | Blade templates, Bootstrap 5 and Bootstrap Icons via CDN (no npm or build step needed), Chart.js for dashboards |
| Email | PHPMailer (`phpmailer/phpmailer`), log/preview mode by default |
| Payments | Cash on delivery, bank transfer with VietQR code, VNPay sandbox (or a built-in mock gateway) |
| Tests | PHPUnit 11 (`php artisan test`) |

---

## 1. First-time setup (Windows + XAMPP)

### Requirements

| Software | Notes |
|---|---|
| **XAMPP** with PHP **8.2 or newer** | Open the XAMPP Control Panel and start **Apache** and **MySQL** |
| **Composer** | Download from getcomposer.org; during install point it to `C:\xampp\php\php.exe` |
| **Git** | Download from git-scm.com |

Check in a terminal (CMD, PowerShell or Git Bash): `php -v` must show 8.2 or newer, and `composer -V` must work.

> **Common problem:** Composer complains that the `zip`, `fileinfo` or `intl` extension is missing. Open `C:\xampp\php\php.ini`, find `;extension=zip` (and likewise `;extension=fileinfo`, `;extension=intl`), **remove the leading `;`**, save, then stop and start Apache again.

### Steps

```bash
# 1. Get the code (replace with the team's repository URL)
git clone <repository-url>
cd handmade-marketplace

# 2. Install PHP dependencies (takes a few minutes the first time)
composer install

# 3. Create your local config file
copy .env.example .env        # Windows CMD / PowerShell
# cp .env.example .env        # Git Bash / macOS / Linux

php artisan key:generate
```

**4. Create the database:** open http://localhost/phpmyadmin → **New** → name `handmade_market`, collation `utf8mb4_unicode_ci` → **Create**.

`.env.example` already uses `DB_USERNAME=root` with an empty `DB_PASSWORD`, which matches a default XAMPP install. If your MySQL has a password, change it in your own `.env`.

```bash
# 5. Create the tables and sample data
php artisan migrate:fresh --seed

# 6. (Optional) add 5 sample orders in every status for buyer@example.com
php artisan db:seed --class=OrderDemoSeeder

# 7. Make uploaded images publicly visible
php artisan storage:link

# 8. Start the app
php artisan serve
```

Open **http://127.0.0.1:8000**.

### Test accounts (password for all: `password`)

| Email | Role | Notes |
|---|---|---|
| admin@example.com | Admin | |
| seller@example.com | Seller | Approved shop with 8 sample products |
| seller2@example.com | Seller | Shop **pending approval** (for testing shop approval) |
| buyer@example.com | Buyer | Target of `OrderDemoSeeder` |

---

## 2. Features

### Buyer
- Home page, product listing with keyword search, filters (category, shop, price range) and sorting (newest, price ascending/descending).
- Product detail page with images, details and reviews; artisan (shop) page with the shop's story and products.
- Wishlist (add/remove with one click).
- Cart split by shop, with per-shop subtotal and shipping fee (free above a threshold); "Buy now".
- Checkout with a saved or new address; one order is created per shop. Payment by **COD**, **bank transfer (VietQR code)** or **VNPay** (sandbox, or a mock gateway when no keys are set).
- "My orders": filter by status, search by code, detail page with progress bar and timeline, cancel a pending order, pay again, reorder.
- Address book with a default address.
- Reviews for products from completed orders (1 to 5 stars + comment).
- Order confirmation and cancellation emails.

### Seller (artisan)
- Register as a seller (or upgrade from buyer), create a shop and wait for admin approval.
- Shop profile with description, story, logo and banner.
- Product CRUD with multiple images (add, replace, delete images).
- Order management for their own shop, with only valid status transitions (pending → confirmed → shipping → completed, or cancelled).
- Dashboard with revenue from completed orders and best-selling products.
- View and reply to reviews of their products.

### Admin
- Dashboard with KPIs (users, shops, products, orders, revenue), monthly revenue chart and recent orders.
- Users: search, filter by role, lock/unlock accounts (an admin cannot lock themselves).
- Shops: approve, reject (reason required) or suspend.
- Products: approve, reject (reason required) or hide.
- Categories: create, edit, delete (blocked while products still use the category).
- Reviews: hide or restore violating reviews (product rating is recalculated).

### Common
- Login, registration (buyer or seller), logout, forgot/reset password, login rate limiting (5 attempts per minute).
- Profile page with avatar and password change; locked accounts are signed out.
- Role-based redirect after login and role-based navigation.

---

## 3. Team and responsibilities

| Member | Responsibilities | Route file | Controllers / views |
|---|---|---|---|
| TV1 Minh Vũ (team lead) | Database and ERD, authentication and roles, shared layout, Git integration | `web.php`, `auth.php` | `Auth/`, `ProfileController` · `auth/`, `layouts/`, `profile/` |
| TV2 Linh | Seller module: shop profile, product CRUD, shop orders, dashboard | `seller.php` | `Seller/` · `seller/` |
| TV3 Lưu | Home page, catalog, search/filter, product detail, artisan page, wishlist | `public.php`, TV3 section of `shop.php` | `Catalog/` · `catalog/` |
| TV4 Quỳnh | Cart, checkout, payments, customer orders, address book, emails | TV4 section of `shop.php` | `Buyer/` · `buyer/`, `emails/` |
| TV5 Kiệt | Admin module, reviews, testing and security, final report | `admin.php`, TV5 sections of `public.php`, `shop.php`, `seller.php` | `Admin/`, review controllers · `admin/`, `reviews/` |

Module documentation:
- [docs/CONVENTIONS.md](docs/CONVENTIONS.md): folder ownership, naming, coding rules, Git workflow, PR checklist
- [docs/ERD.md](docs/ERD.md): database diagram, design decisions, enum values
- [docs/TV4-CART-CHECKOUT-ORDERS.md](docs/TV4-CART-CHECKOUT-ORDERS.md): cart, checkout, payments, orders
- [docs/TV5-ADMIN-REVIEWS-QA.md](docs/TV5-ADMIN-REVIEWS-QA.md): admin, reviews, test cases, security checks

---

## 4. Running the tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database, so `extension=pdo_sqlite` (and `extension=sqlite3`) must be enabled in `php.ini`. Your MySQL data is never touched.

---

## 5. Optional configuration (`.env`)

**Never commit `.env`.** It holds your local secrets. After changing it, run `php artisan config:clear`.

### Real email through Gmail
By default `MAIL_MAILER=log`: nothing is sent, emails are written to `storage/logs/laravel.log` and an HTML preview is saved in `storage/app/private/mail-preview/`. To send real email:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-gmail@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_FROM_ADDRESS=your-gmail@gmail.com
MAIL_FROM_NAME="Handmade Market"
```

`MAIL_PASSWORD` is a Google **App Password** (2-step verification must be enabled), not your normal Gmail password.

### VNPay sandbox
Register at https://sandbox.vnpayment.vn/devreg/ and set `VNPAY_TMN_CODE` and `VNPAY_HASH_SECRET`. If they are empty and `APP_DEBUG=true`, the VNPay button opens a clearly labelled mock gateway; if they are empty and `APP_DEBUG=false`, VNPay is disabled.

### Bank transfer and shipping
| Variable | Meaning |
|---|---|
| `BANK_ID`, `BANK_NAME` | Bank code and name used for the VietQR code (e.g. `MB`) |
| `BANK_ACCOUNT_NO` | Account number |
| `BANK_ACCOUNT_NAME` | Account holder name (uppercase, no diacritics) |
| `SHIPPING_FEE`, `SHIPPING_FREE_THRESHOLD` | Shipping fee per order and free-shipping threshold (VND) |

---

## 6. Git workflow

```bash
git checkout develop
git pull origin develop
composer install                 # in case new packages were added
php artisan migrate              # in case new tables/columns were added
git checkout -b feature/<name>
# ... code, commit ...
git push origin feature/<name>
```

Then open a **Pull Request into `develop`** on GitHub. `main` and `develop` are protected: only the team lead merges PRs. When `develop` is stable, it is merged into `main` for submission. See [docs/CONVENTIONS.md](docs/CONVENTIONS.md) for details.

---

## 7. Useful Artisan commands

| Command | Purpose |
|---|---|
| `php artisan serve` | Start the development server |
| `php artisan migrate:fresh --seed` | Drop all tables, recreate them and load sample data |
| `php artisan db:seed --class=OrderDemoSeeder` | Add sample orders for buyer@example.com |
| `php artisan migrate` | Run new migrations after pulling |
| `php artisan route:list` | List all routes |
| `php artisan make:controller Seller/ProductController --resource` | Create a controller |
| `php artisan make:request StoreProductRequest` | Create a Form Request (validation class) |
| `php artisan make:migration add_xxx_to_yyy_table --table=yyy` | Add a column (never edit old migrations) |
| `php artisan storage:link` | Link `public/storage` to uploaded files |
| `php artisan tinker` | Try code against the database |
| `php artisan optimize:clear` | Clear caches when `.env` or route changes do not take effect |
| `php artisan test` | Run the test suite |
