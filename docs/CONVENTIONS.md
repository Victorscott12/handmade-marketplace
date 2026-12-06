# Coding conventions and team workflow

Goal: five people code in parallel while **touching each other's files as little as possible**. Everyone reads this file before writing code.

## 1. Folder ownership (each member has their own area)

| Member | Area | Controllers | Views (Blade) | Routes |
|---|---|---|---|---|
| TV1 Minh Vũ (lead) | Database, auth, layout, integration | `Auth/`, `ProfileController` | `auth/`, `layouts/`, `profile/`, `errors/` | `web.php`, `auth.php` |
| TV2 Linh | Seller module | `Controllers/Seller/` (except `ReviewController`) | `views/seller/` | `routes/seller.php` |
| TV3 Lưu | Home, catalog, wishlist | `Controllers/Catalog/` | `views/catalog/`, home page | `routes/public.php`, TV3 section of `routes/shop.php` |
| TV4 Quỳnh | Cart, checkout, payments, orders, emails | `Controllers/Buyer/` (Cart, Checkout, Payment, MyOrder, Address) | `views/buyer/`, `views/emails/` | TV4 section of `routes/shop.php` |
| TV5 Kiệt | Admin, reviews, testing | `Controllers/Admin/`, `Buyer/ReviewController`, `Seller/ReviewController` | `views/admin/`, `views/reviews/` | `routes/admin.php`, TV5 sections of `public.php`, `shop.php`, `seller.php` |

**Golden rules:**
- Only edit files in your own area. To change someone else's file (models, layout, migrations), **message that person or TV1** first; do not edit and push on your own.
- **Models and migrations belong to TV1.** If you need a new column or table, tell TV1, or create a new migration yourself (see section 6) and tell the team.
- Nobody except TV1 edits `routes/web.php` or `layouts/app.blade.php`.
- In shared route files (`shop.php`, `public.php`, `seller.php`), keep your routes under the comment with your member code (`// ===== TV4: ... =====`) to avoid merge conflicts.

## 2. Shared code to reuse (do not reimplement)

| What | Use it for |
|---|---|
| `App\Services\OrderService::transition($order, $status, $user, $note, $cancelReason)` | **Every** order status change (seller, buyer, admin). It validates the transition, writes `order_status_histories`, restocks on cancel, updates `sold_count` and marks COD orders as paid on completion. Catch `App\Exceptions\CheckoutException` and show its message. |
| `App\Support\OrderLabels` | Order/payment status labels, badge colours and money formatting. |
| `<x-order-status-badge :order="$order" />`, `<x-payment-status-badge :order="$order" />` | Status badges in any order list. |
| `App\Services\CartService` | Reading or changing the cart (e.g. the cart count in the navbar). |
| `App\Services\ReviewSummaryService`, `@include('reviews._section', ['product' => $product])` | Rating summary and review section on product pages. |
| Model scopes and helpers | `Product::public()`, `Order::canTransitionTo()`, status constants. |

## 3. Naming

| Item | Convention | Example |
|---|---|---|
| Model | Singular, PascalCase | `Product`, `OrderItem` |
| Table | Plural, snake_case | `order_items` |
| Controller | PascalCase + `Controller` | `Seller\ProductController` |
| Resource methods | Laravel standard | `index, create, store, show, edit, update, destroy` |
| Route name | `area.resource.action` | `seller.products.index`, `shop.cart.add`, `admin.users.index` |
| View | Folder per area, snake_case | `seller/products/index.blade.php` |
| Form Request | `Store`/`Update` + name + `Request` | `StoreProductRequest` |
| Variables, methods | camelCase | `$totalPrice`, `calculateShippingFee()` |
| DB columns | snake_case | `shipping_fee` |
| Git branch | `feature/<name>` (or `fix/<name>`) | `feature/product-crud` |

In Blade always use `route('name')`; **never hard-code URLs**.

## 4. Coding rules

1. **Validate with Form Requests** (`php artisan make:request`), not inline in controllers.
2. **Check authorization and ownership**: a seller may only edit products of their own shop, a buyer may only see their own orders and addresses.
   Example: `abort_unless($product->shop_id === auth()->user()->shop->id, 403);`
3. **Never build SQL by string concatenation.** Use Eloquent or the query builder with bindings.
4. **Output with `{{ }}` in Blade** (auto-escaped against XSS). Use `{!! !!}` only for content you know is safe, never for user input. Pass data to JavaScript with `@json(...)`.
5. **Every POST/PUT/PATCH/DELETE form has `@csrf`** (plus `@method(...)` when needed).
6. **Writes that touch several tables run in a transaction**: `DB::transaction(function () { ... });` (especially checkout: create orders and order items, deduct stock).
7. **Deduct stock inside the transaction and check `stock >= quantity`** first, so a product is never oversold.
8. **Eager load** relationships to avoid N+1 queries: `Product::with('shop', 'primaryImage')`.
9. **Prices are integer VND**; display them with `number_format()`, the `price_formatted` accessor or `OrderLabels`.
10. **Use the model's constants**, not raw strings: `Order::STATUS_PENDING`, not `'pending'`.
11. **Image uploads** are stored with `$request->file('image')->store('products', 'public')` and validated with `image|mimes:jpg,jpeg,png,webp` plus a size limit.
12. **User feedback** uses `->with('success', '...')` and `->with('error', '...')`; the layout displays them.
13. Never commit `.env`, `vendor/`, `node_modules/` or uploaded files in `storage/`.
14. Remove `dd()`, `dump()` and `var_dump()` before committing.

## 5. User interface

- **All UI text is in English** (labels, buttons, flash messages, validation messages, emails).
- TV1 owns `resources/views/layouts/app.blade.php` (header, role-based menu, footer, flash message area).
- Every page uses `@extends('layouts.app')`, `@section('title', '...')` and `@section('content')`. Page-specific CSS/JS goes in `@push('styles')` / `@push('scripts')`.
- The team uses **Bootstrap 5** (via CDN, no npm) and **Bootstrap Icons** (`<i class="bi bi-..."></i>`). For the brand colour use `btn-brand`, `btn-outline-brand`, `text-brand` and `bg-brand-soft` (defined in `public/css/app.css`); do not invent new colour classes.
- When linking to a page another member has not finished yet, guard it: `Route::has('route.name') ? route('route.name') : '#'` (see the layout).
- Reusable components go in `resources/views/components/`.

## 6. Adding or changing a database column

1. **Never edit an old migration** after it has been pushed (other machines have already run it and will not pick up the change).
2. Create a new migration: `php artisan make:migration add_xxx_to_yyy_table --table=yyy`
3. Push and tell the team: "added column X to table Y, please pull and run `php artisan migrate`".
4. Update `$fillable` / casts in the model (tell TV1) and update `docs/ERD.md`.

## 7. Git workflow

**Branches:**
- `main`: submission branch, always runnable. **Protected**: no direct pushes, changes only via Pull Request.
- `develop`: integration branch. **Protected**: no direct pushes, changes only via Pull Request.
- `feature/<name>`: one branch per feature, created from `develop`.

Only the repository admin (TV1, team lead) merges Pull Requests.

**Daily routine:**
```bash
git checkout develop
git pull origin develop              # always start from the latest code
git checkout -b feature/product-crud
# ... code ...
git add .
git commit -m "feat(seller): add product CRUD"
git pull origin develop              # bring in new code, resolve conflicts locally
git push origin feature/product-crud
# then open a Pull Request on GitHub: feature/product-crud → develop
```

**After pulling other people's code, always run:**
```bash
composer install
php artisan migrate
```

**Commit messages:** `type(scope): short description`. Types: `feat`, `fix`, `refactor`, `style` (UI), `docs`, `test`, `chore`.

**Merge order:** shared foundations first, features that depend on them afterwards:
1. TV1: migrations, models, auth, layout.
2. TV2 (seller, products) and TV3 (catalog) so there are products to browse.
3. TV4 (cart, checkout, orders), which needs products.
4. TV5 (admin, reviews), which needs shops, products and completed orders.
5. When `develop` is stable and all tests pass, TV1 merges `develop` into `main` for submission (optionally tagging a version such as `v1.0`).

**Pull Request checklist** (TV1 checks before merging):
- [ ] Works after `php artisan migrate:fresh --seed`; the feature was tried by hand.
- [ ] `php artisan test` passes.
- [ ] No `.env` or `vendor/` in the commit.
- [ ] Only files in your area changed (or the owner was told).
- [ ] Forms have `@csrf`, input is validated, ownership is checked.
- [ ] Order status changes go through `OrderService::transition`.
- [ ] All UI text is in English.
- [ ] No `dd()`, `dump()` or `var_dump()` left.

## 8. Meetings and progress

- 15-minute meeting twice a week: everyone answers **what I finished, what I will do next, what is blocking me**.
- If you are stuck for more than an hour, ask the team right away.
- While waiting for someone else's part, create fake data with a seeder or `php artisan tinker` so you are not blocked.
