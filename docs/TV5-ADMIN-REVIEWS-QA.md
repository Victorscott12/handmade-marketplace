# TV5: System Administration (Admin), Product Reviews, Testing & Security

Specification of the migration and integration of the module by **TV5 (Phùng Tuấn Kiệt)** into the shared **Handmade Market (Laravel 12)** project. It fully replaces the standalone `PhungTuanKiet_PHP/` folder (its separate login, separate home page and separate `artisan_marketplace` database have been removed).

---

## 1. Architecture overview after the move to Laravel

All Admin and Review features use the shared project's existing authentication (`Auth/`), authorization (`role:admin`, `role:buyer,seller`, `role:seller`, `shop.approved`), shared layout (`layouts/app.blade.php`) and existing Models/Migrations directly.

| Module | Controller / Service / Form Request | Route | Blade view |
|---|---|---|---|
| **Admin Dashboard** | `App\Http\Controllers\Admin\DashboardController` | `admin.dashboard` (`GET /admin/dashboard`) | `resources/views/admin/dashboard.blade.php` |
| **User management** | `App\Http\Controllers\Admin\UserController`<br>`App\Http\Requests\Admin\UpdateUserStatusRequest` | `admin.users.index`, `show`, `update` | `resources/views/admin/users/index.blade.php`, `show.blade.php` |
| **Shop approval** | `App\Http\Controllers\Admin\ShopController`<br>`App\Http\Requests\Admin\UpdateShopStatusRequest` | `admin.shops.index`, `admin.shops.status` | `resources/views/admin/shops/index.blade.php` |
| **Product approval** | `App\Http\Controllers\Admin\ProductController`<br>`App\Http\Requests\Admin\UpdateProductStatusRequest` | `admin.products.index`, `admin.products.status` | `resources/views/admin/products/index.blade.php` |
| **Category CRUD** | `App\Http\Controllers\Admin\CategoryController`<br>`StoreCategoryRequest`, `UpdateCategoryRequest` | `admin.categories.index`, `create`, `store`, `edit`, `update`, `destroy` | `resources/views/admin/categories/index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php` |
| **Review moderation (Admin)** | `App\Http\Controllers\Admin\ReviewController`<br>`App\Http\Requests\Admin\UpdateReviewStatusRequest` | `admin.reviews.index`, `admin.reviews.status` | `resources/views/admin/reviews/index.blade.php` |
| **Product reviews (Buyer / Public)** | `App\Http\Controllers\Buyer\ReviewController`<br>`App\Http\Requests\Buyer\StoreReviewRequest`<br>`App\Services\ReviewSummaryService` | `products.reviews` (`GET /products/{product}/reviews`)<br>`shop.reviews.store` (`POST /products/{product}/reviews`) | `resources/views/reviews/product.blade.php`<br>`resources/views/reviews/_section.blade.php` |
| **Review replies (Seller)** | `App\Http\Controllers\Seller\ReviewController`<br>`App\Http\Requests\Seller\ReplyReviewRequest` | `seller.reviews.index` (`GET /seller/reviews`)<br>`seller.reviews.reply` (`PATCH /seller/reviews/{review}/reply`) | `resources/views/reviews/seller.blade.php` |

### Quick integration with other team members
- **TV3 (Product detail):** In `resources/views/catalog/product_detail.blade.php`, just include `@include('reviews._section', ['product' => $product])` to show the average star rating, the 5→1 star breakdown chart, the review form (`shop.reviews.store`) and the shop replies.
- **TV2 (Seller center):** Add a link to `route('seller.reviews.index')` in the seller toolbar so artisans can manage and reply to all of their shop's reviews.

---

## 2. System test cases on the shared project

### 2.1. Authentication & Authorization (`tests/Feature/AuthAndRoleTest.php`)

| Test ID | Test scenario | Data / Preconditions | Expected result | Automated test | Status |
|---|---|---|---|---|---|
| **TC-AUTH-01** | Register buyer & seller accounts | POST `/register` with `account_type = buyer` or `seller` | User created with the correct role and logged in automatically; `buyer` goes to `home`, `seller` goes to `seller.shop.create`. | `AuthAndRoleTest::test_buyer_can_register`, `test_seller_registration_goes_to_create_shop` | **PASS** |
| **TC-AUTH-02** | Block self-registration as Admin | POST `/register` with `account_type = admin` | Rejected by validation (`account_type`); no record is created in `users`. | `AuthAndRoleTest::test_cannot_register_as_admin` | **PASS** |
| **TC-AUTH-03** | Role-based redirect after login | Log in as `admin@example.com` | Redirected to `admin.dashboard` (`/admin/dashboard`). | `AuthAndRoleTest::test_login_redirects_by_role` | **PASS** |
| **TC-AUTH-04** | Block login for locked accounts | User with `status = blocked` logs in at `/login` | Login refused with an error on `email`; the user stays a guest. | `AuthAndRoleTest::test_blocked_user_cannot_login` | **PASS** |
| **TC-AUTH-05** | Access control for Admin & Seller areas | Guest / `buyer` / `seller` accesses `/admin/*` | Guest is redirected to `/login`; `buyer` and `seller` receive HTTP **403 Forbidden**. | `AuthAndRoleTest::test_guest_is_redirected_to_login`, `AdminManagementTest::test_non_admin_cannot_access_admin_routes` | **PASS** |

### 2.2. Admin management (`tests/Feature/AdminManagementTest.php`)

| Test ID | Test scenario | Data / Preconditions | Expected result | Automated test | Status |
|---|---|---|---|---|---|
| **TC-ADM-01** | Dashboard KPIs & recent orders | Users (active/blocked), sellers, shops (approved/pending), products, `completed` and `pending` orders | KPIs are correct: revenue only counts orders with `status = completed`; pending counts and the recent orders table are shown correctly. | `AdminManagementTest::test_admin_dashboard_aggregates_kpis_and_recent_orders` | **PASS** |
| **TC-ADM-02** | Search, filter and lock user accounts | Admin filters by `q`/`role` and sends `PATCH /admin/users/{user}` with `status = blocked` | `users.status = blocked` is saved; the locked user cannot log in again and any existing session is redirected to `/login`. | `AdminManagementTest::test_admin_can_filter_block_and_unblock_users` | **PASS** |
| **TC-ADM-03** | Unlock a user account | User has `status = blocked`; Admin sends `status = active` | `users.status = active` is saved with a success message. | `AdminManagementTest::test_admin_can_filter_block_and_unblock_users` | **PASS** |
| **TC-ADM-04** | Prevent Admin from locking themselves | Admin sends `PATCH /admin/users/{admin}` with `status = blocked` | The action is blocked with an `error` flash; the Admin's `status` stays `active`. | `AdminManagementTest::test_admin_cannot_block_self` | **PASS** |
| **TC-ADM-05** | Rejecting a Shop requires a reason | Admin sends `PATCH /admin/shops/{shop}/status` with `status = rejected`, `reject_reason = ''` | Validation error on `reject_reason`; the shop stays `pending`. | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-06** | Reject a Shop with a reason & approve a Shop | Admin rejects with a reason, then approves the same shop | On rejection: `status = rejected` and `reject_reason` are saved; on approval: `status = approved`, `reject_reason` is cleared, and the shop owner's `role` is promoted to `seller`. | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-07** | Suspend an active Shop | Shop is `approved`; Admin sends `status = suspended` | `status = suspended` is saved together with the reason note (if any). | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-08** | Approve, reject (with reason) and hide products | Product is `pending` | Rejecting without a reason is blocked; rejecting with a reason saves `rejected` + `reject_reason`; approving sets `status = active` and clears `reject_reason`; hiding sets `hidden`. | `AdminManagementTest::test_admin_product_approval_rejection_and_hiding` | **PASS** |
| **TC-ADM-09** | Category CRUD & duplicate slug prevention | Create (auto-generated slug), create with a duplicate slug, edit name/slug | Creation succeeds; duplicate slug returns a validation error; update succeeds. | `AdminManagementTest::test_admin_category_crud_and_delete_protection` | **PASS** |
| **TC-ADM-10** | Integrity protection when deleting a Category | Delete a category that has products vs. an empty category | Deleting a category with products is blocked (`error` flash); the empty category is removed from the `categories` table. | `AdminManagementTest::test_admin_category_crud_and_delete_protection` | **PASS** |
| **TC-ADM-11** | Admin hides/restores a violating review | Product has 2 reviews (5★ and 1★, average 3.00); Admin hides the 1★ review and then restores it | When hidden: `status = hidden`, `avg_rating` is recalculated to `5.00`, `review_count = 1`; when restored: `avg_rating = 3.00`, `review_count = 2`. | `AdminManagementTest::test_admin_can_hide_and_restore_review_and_refresh_product_rating` | **PASS** |

### 2.3. Product reviews (`tests/Feature/ReviewSystemTest.php`)

| Test ID | Test scenario | Data / Preconditions | Expected result | Automated test | Status |
|---|---|---|---|---|---|
| **TC-REV-01** | View the public reviews page | Visit `GET /products/{product}/reviews` | An `active` product (shop `approved`) returns 200 OK; a `pending` product returns 404. | `ReviewSystemTest::test_public_reviews_page_loads_for_active_product_and_404_for_pending` | **PASS** |
| **TC-REV-02** | Guest submits a review | Guest POSTs to `shop.reviews.store` | The `auth` middleware redirects to `/login`. | `ReviewSystemTest::test_guest_is_redirected_to_login_when_posting_review` | **PASS** |
| **TC-REV-03** | Block users who have not purchased or whose order is not completed | Buyer has not purchased, or has a `pending` / `confirmed` / `shipping` / `cancelled` order | Returns HTTP **403 Forbidden**; nothing is saved to `reviews`. | `ReviewSystemTest::test_buyer_without_completed_order_cannot_submit_review` | **PASS** |
| **TC-REV-04** | Buyer with a completed order submits a review | Buyer with a `completed` order POSTs to `shop.reviews.store` (5★, valid comment) | A `Review` linked to `order_item_id` is created, `$review->refreshProductRating()` is called, and `avg_rating = 5.00`, `review_count = 1` are updated. | `ReviewSystemTest::test_buyer_with_completed_order_can_review_and_refresh_product_rating` | **PASS** |
| **TC-REV-05** | Block duplicate reviews for the same `order_item`, allow a second purchase | Buyer resubmits a review for an already reviewed order, then completes a second order | The duplicate is blocked (`error` flash, review total stays 1); the second completed order may be reviewed and `avg_rating` is recalculated. | `ReviewSystemTest::test_duplicate_review_for_same_order_item_is_blocked_but_new_completed_order_is_allowed` | **PASS** |
| **TC-REV-06** | Rating limits, comment length & self-review | Rating `0` or `6`, comment `< 5` characters, or the shop owner reviews their own product | Validation errors (`rating`, `comment`); a shop owner self-review is blocked with **403 Forbidden**. | `ReviewSystemTest::test_review_validation_and_own_shop_restriction` | **PASS** |
| **TC-REV-07** | Seller replies to a review | The shop-owning seller sends `PATCH /seller/reviews/{review}/reply` | `seller_reply` and `replied_at` are saved; the reply is shown on the product reviews page and in the seller center. | `ReviewSystemTest::test_seller_can_reply_to_own_product_review_and_others_are_forbidden` | **PASS** |
| **TC-REV-08** | Reply authorization & blocking replies to hidden reviews | A buyer / a seller of another shop sends a reply, or the shop owner replies to a review with `status = hidden` | All are blocked with **403 Forbidden**. | `ReviewSystemTest::test_seller_can_reply_to_own_product_review_and_others_are_forbidden` | **PASS** |
| **TC-REV-09** | Hidden reviews are not shown publicly | Product has 1 `visible` review and 1 `hidden` review | The `products.reviews` page only shows the `visible` review and completely hides the violating one. | `ReviewSystemTest::test_hidden_reviews_are_excluded_from_public_listing` | **PASS** |

---

## 3. Security checks on the shared project (SQLi, XSS, CSRF)

### 3.1. Protections in place
1. **SQL Injection (SQLi) prevention:**
   - 100% of queries use **Eloquent ORM / Query Builder with parameter binding** (`?`); user input is never concatenated into SQL.
   - Search filters (`UserController`, `ShopController`, `ProductController`, `CategoryController`, `ReviewController`) only bind parameters and whitelist `role`, `status` and `rating`.
   - Monthly revenue on the Dashboard is aggregated on a Collection after selecting only the needed columns, which is both safe and compatible with MySQL and SQLite.
2. **Cross-Site Scripting (XSS) prevention:**
   - All Blade views use the `{{ $value }}` syntax (which automatically runs `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
   - `{!! !!}` is never used for user-supplied data (`comment`, `seller_reply`, `reject_reason`, `name`, `description`, `q`). Line breaks are preserved with the CSS rule `white-space: pre-line`.
   - Data passed to Chart.js uses the `@json(...)` directive to encode it safely inside the `<script>` tag.
3. **Cross-Site Request Forgery (CSRF) & Mass Assignment prevention:**
   - Laravel 12's `web` middleware group applies `ValidateCsrfToken` to every `POST`, `PUT`, `PATCH` and `DELETE` route.
   - Every state-changing `<form>` in `resources/views/admin/` and `resources/views/reviews/` includes `@csrf` (and `@method('PATCH'|'PUT'|'DELETE')`).
   - Sensitive columns (`users.status`, `shops.status`, `shops.reject_reason`, `products.status`, `products.reject_reason`, `reviews.status`, `reviews.seller_reply`, `reviews.replied_at`) are **not** in `$fillable`; only an authorized Admin/Seller can update them via `forceFill()->save()` after passing the authorization middleware and the Form Request.

### 3.2. Security test cases (`tests/Feature/SecurityAuditTest.php`)

| Test ID | Vulnerability tested | Payload / Attack scenario | Expected result | Automated test | Status |
|---|---|---|---|---|---|
| **TC-SEC-01** | **SQL Injection (SQLi)** | Send `' OR '1'='1`, `'; DROP TABLE products; --`, `' UNION SELECT 1, password, email FROM users --`, `%' OR 1=1 --` in the `q` parameter of `admin.users.index`, `admin.shops.index`, `admin.products.index`, `admin.categories.index`, `admin.reviews.index`. | The query treats the payload as a plain search string, does not return the whole table, and does not damage any table (`users`, `products`, `shops`, `categories` keep their row counts). | `SecurityAuditTest::test_sqli_payloads_in_admin_search_endpoints_are_neutralized` | **PASS** |
| **TC-SEC-02** | **Stored XSS** | Inject `<script>alert('XSS')</script>` and `<img src=x onerror=alert("XSS")>` into a review comment (`shop.reviews.store`), a shop reply (`seller.reviews.reply`), a category name (`admin.categories.store`), and shop/product rejection reasons (`admin.shops.status`, `admin.products.status`). | The returned HTML contains no raw `<script>` or `<img ... onerror=...>`; everything is escaped to `&lt;script&gt;...&lt;/script&gt;`. | `SecurityAuditTest::test_stored_xss_in_reviews_replies_categories_and_reject_reasons_is_escaped` | **PASS** |
| **TC-SEC-03** | **Reflected XSS** | Pass `"><script>alert(1)</script>` in the `q` query on the Admin search pages (`admin.users.index`, `admin.products.index`). | The input `value` is safely escaped and no JS is executed. | `SecurityAuditTest::test_reflected_xss_in_search_inputs_is_escaped` | **PASS** |
| **TC-SEC-04** | **CSRF Protection** | Check that `ValidateCsrfToken` is in the `web` group and that `name="_token"` appears in every Blade form; simulate `POST`/`PATCH` requests with a missing or forged `_token` to `shop.reviews.store`, `admin.users.update`, `seller.reviews.reply`. | Every request with a missing/invalid token is blocked with **HTTP 419 Page Expired** and the DB is unchanged; a request with a valid `_token` is processed successfully. | `SecurityAuditTest::test_csrf_protection_blocks_missing_or_forged_tokens_and_forms_include_token` | **PASS** |

---

## 4. Bug fix & technical upgrade log for the Laravel migration

| Code | Module | Issue / Risk found | Technical solution applied |
|---|---|---|---|
| **MIG-01** | Sensitive column protection | The `User`, `Shop`, `Product` and `Review` models intentionally keep `status`, `reject_reason` and `seller_reply` out of `$fillable`; calling `$model->update(...)` would silently ignore the change. | Use `forceFill([...])->save()` in the Admin/Seller controllers after validating with a Form Request and checking ownership/role. |
| **MIG-02** | Order-based review constraint | The old PHP version enforced uniqueness on `(product_id, user_id)` and only stored an informational "Verified Buyer" flag. | Aligned with `docs/ERD.md`: only buyers with an `Order::STATUS_COMPLETED` order containing the product can review it, reviews are tied to `order_item_id`, the unique `(user_id, order_item_id)` exception is caught, and `$review->refreshProductRating()` is called. |
| **MIG-03** | SQLite test database compatibility | `DATE_FORMAT()` only works on MySQL and fails when running PHPUnit on SQLite `:memory:`. | Group revenue by month on a PHP Collection using the `created_at` and `total` columns, which behaves the same on MySQL and SQLite. |
| **MIG-04** | Multi-row form state (Seller reply) | When `/seller/reviews` lists many reviews and one form fails validation, `old('seller_reply')` was copied into every other form. | Add a hidden `review_id` and check `old('review_id') == $review->id` before restoring the previous input. |
| **MIG-05** | Category integrity | Deleting a category that still has products (including soft-deleted ones) caused a `restrictOnDelete()` foreign key error. | Check `$category->products()->withTrashed()->count() > 0` before deleting and clearly report the number of linked products. |

---

## 5. Running the automated tests

From the Laravel project root:

```bash
php artisan test
```

Or on Windows with PHP 8.2 and `pdo_sqlite` available:

```bash
C:\tools\php82\php.exe -d extension=pdo_sqlite -d extension=sqlite3 vendor\bin\phpunit
```

Current verification result: the whole test suite (`AuthAndRoleTest`, `ExampleTest`, `AdminManagementTest`, `ReviewSystemTest`, `SecurityAuditTest`) passes with **32/32 tests passed (281 assertions)**.
