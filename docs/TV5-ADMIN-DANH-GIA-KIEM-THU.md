# TV5: Quản trị hệ thống (Admin), Đánh giá sản phẩm, Kiểm thử & Bảo mật

Tài liệu đặc tả phần chuyển đổi và tích hợp module của **TV5 (Phùng Tuấn Kiệt)** vào dự án chung **Handmade Market (Laravel 12)**, thay thế hoàn toàn thư mục độc lập `PhungTuanKiet_PHP/` (đã loại bỏ phần đăng nhập riêng, trang chủ riêng và CSDL `artisan_marketplace` riêng).

---

## 1. Tổng quan kiến trúc sau khi chuyển sang Laravel

Toàn bộ chức năng Admin và Đánh giá sử dụng trực tiếp hệ thống xác thực (`Auth/`), phân quyền (`role:admin`, `role:buyer,seller`, `role:seller`, `shop.approved`), layout dùng chung (`layouts/app.blade.php`) và các Model/Migration sẵn có của dự án chung.

| Phân hệ | Controller / Service / Form Request | Route | View Blade |
|---|---|---|---|
| **Admin Dashboard** | `App\Http\Controllers\Admin\DashboardController` | `admin.dashboard` (`GET /admin/dashboard`) | `resources/views/admin/dashboard.blade.php` |
| **Quản lý người dùng** | `App\Http\Controllers\Admin\UserController`<br>`App\Http\Requests\Admin\UpdateUserStatusRequest` | `admin.users.index`, `show`, `update` | `resources/views/admin/users/index.blade.php`, `show.blade.php` |
| **Duyệt cửa hàng** | `App\Http\Controllers\Admin\ShopController`<br>`App\Http\Requests\Admin\UpdateShopStatusRequest` | `admin.shops.index`, `admin.shops.status` | `resources/views/admin/shops/index.blade.php` |
| **Duyệt sản phẩm** | `App\Http\Controllers\Admin\ProductController`<br>`App\Http\Requests\Admin\UpdateProductStatusRequest` | `admin.products.index`, `admin.products.status` | `resources/views/admin/products/index.blade.php` |
| **CRUD danh mục** | `App\Http\Controllers\Admin\CategoryController`<br>`StoreCategoryRequest`, `UpdateCategoryRequest` | `admin.categories.index`, `create`, `store`, `edit`, `update`, `destroy` | `resources/views/admin/categories/index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php` |
| **Kiểm duyệt đánh giá (Admin)** | `App\Http\Controllers\Admin\ReviewController`<br>`App\Http\Requests\Admin\UpdateReviewStatusRequest` | `admin.reviews.index`, `admin.reviews.status` | `resources/views/admin/reviews/index.blade.php` |
| **Đánh giá sản phẩm (Buyer / Public)** | `App\Http\Controllers\Buyer\ReviewController`<br>`App\Http\Requests\Buyer\StoreReviewRequest`<br>`App\Services\ReviewSummaryService` | `products.reviews` (`GET /products/{product}/reviews`)<br>`shop.reviews.store` (`POST /products/{product}/reviews`) | `resources/views/reviews/product.blade.php`<br>`resources/views/reviews/_section.blade.php` |
| **Phản hồi đánh giá (Seller)** | `App\Http\Controllers\Seller\ReviewController`<br>`App\Http\Requests\Seller\ReplyReviewRequest` | `seller.reviews.index` (`GET /seller/reviews`)<br>`seller.reviews.reply` (`PATCH /seller/reviews/{review}/reply`) | `resources/views/reviews/seller.blade.php` |

### Tích hợp nhanh với các thành viên khác
- **TV3 (Chi tiết sản phẩm):** Trong `resources/views/catalog/product_detail.blade.php`, chỉ cần nhúng `@include('reviews._section', ['product' => $product])` là hiển thị đầy đủ điểm sao trung bình, biểu đồ tỷ lệ 5→1 sao, form gửi đánh giá (`shop.reviews.store`) và phản hồi của shop.
- **TV2 (Kênh người bán):** Có thể đặt liên kết tới `route('seller.reviews.index')` trên thanh công cụ người bán để nghệ nhân quản lý và trả lời toàn bộ đánh giá của shop.

---

## 2. Bảng Test Case hệ thống trên dự án chung

### 2.1. Phân hệ Xác thực & Phân quyền (`tests/Feature/AuthAndRoleTest.php`)

| Test ID | Kịch bản kiểm thử | Dữ liệu / Điều kiện tiên quyết | Kết quả mong đợi | File kiểm thử tự động | Trạng thái |
|---|---|---|---|---|---|
| **TC-AUTH-01** | Đăng ký tài khoản người mua & người bán | POST `/register` với `account_type = buyer` hoặc `seller` | Tạo user đúng role, tự động đăng nhập; `buyer` về `home`, `seller` về `seller.shop.create`. | `AuthAndRoleTest::test_buyer_can_register`, `test_seller_registration_goes_to_create_shop` | **PASS** |
| **TC-AUTH-02** | Chặn tự đăng ký quyền Admin | POST `/register` với `account_type = admin` | Bị từ chối bởi validation (`account_type`), không tạo bản ghi trong `users`. | `AuthAndRoleTest::test_cannot_register_as_admin` | **PASS** |
| **TC-AUTH-03** | Chuyển hướng sau đăng nhập theo vai trò | Đăng nhập tài khoản `admin@example.com` | Chuyển hướng tới `admin.dashboard` (`/admin/dashboard`). | `AuthAndRoleTest::test_login_redirects_by_role` | **PASS** |
| **TC-AUTH-04** | Chặn đăng nhập khi tài khoản bị khóa | User có `status = blocked` đăng nhập `/login` | Từ chối đăng nhập, báo lỗi ở `email`, giữ trạng thái guest. | `AuthAndRoleTest::test_blocked_user_cannot_login` | **PASS** |
| **TC-AUTH-05** | Kiểm soát truy cập khu vực Admin & Seller | Guest / `buyer` / `seller` truy cập `/admin/*` | Guest bị chuyển về `/login`; `buyer` và `seller` nhận HTTP **403 Forbidden**. | `AuthAndRoleTest::test_guest_is_redirected_to_login`, `AdminManagementTest::test_non_admin_cannot_access_admin_routes` | **PASS** |

### 2.2. Phân hệ Quản trị Admin (`tests/Feature/AdminManagementTest.php`)

| Test ID | Kịch bản kiểm thử | Dữ liệu / Điều kiện tiên quyết | Kết quả mong đợi | File kiểm thử tự động | Trạng thái |
|---|---|---|---|---|---|
| **TC-ADM-01** | Tổng hợp số liệu Dashboard & đơn gần đây | Có user (active/blocked), seller, shop (approved/pending), sản phẩm, đơn `completed` và `pending` | KPI tính đúng: chỉ cộng doanh thu từ đơn `status = completed`, hiển thị đúng số chờ duyệt và bảng đơn gần đây. | `AdminManagementTest::test_admin_dashboard_aggregates_kpis_and_recent_orders` | **PASS** |
| **TC-ADM-02** | Tìm kiếm, lọc và khóa tài khoản user | Admin lọc theo `q`/`role` và gửi `PATCH /admin/users/{user}` với `status = blocked` | Cập nhật `users.status = blocked`; user bị khóa không đăng nhập lại được và phiên cũ bị đẩy về `/login`. | `AdminManagementTest::test_admin_can_filter_block_and_unblock_users` | **PASS** |
| **TC-ADM-03** | Mở khóa tài khoản user | User đang `status = blocked`, Admin gửi `status = active` | Cập nhật `users.status = active` kèm thông báo thành công. | `AdminManagementTest::test_admin_can_filter_block_and_unblock_users` | **PASS** |
| **TC-ADM-04** | Chống Admin tự khóa chính mình | Admin gửi `PATCH /admin/users/{admin}` với `status = blocked` | Thao tác bị chặn, trả về flash `error`, `status` của Admin giữ nguyên `active`. | `AdminManagementTest::test_admin_cannot_block_self` | **PASS** |
| **TC-ADM-05** | Từ chối Shop bắt buộc nhập lý do | Admin gửi `PATCH /admin/shops/{shop}/status` với `status = rejected`, `reject_reason = ''` | Lỗi validation `reject_reason`, trạng thái shop giữ nguyên `pending`. | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-06** | Từ chối Shop có lý do & Duyệt Shop | Admin từ chối kèm lý do, sau đó duyệt lại shop đó | Khi từ chối: lưu `status = rejected` và `reject_reason`; khi duyệt: `status = approved`, xóa `reject_reason`, nâng `role` chủ shop thành `seller`. | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-07** | Tạm khóa Shop đang hoạt động | Shop `approved`, Admin gửi `status = suspended` | Cập nhật `status = suspended` và lưu ghi chú lý do (nếu có). | `AdminManagementTest::test_admin_shop_approval_and_rejection_requires_reason` | **PASS** |
| **TC-ADM-08** | Duyệt, từ chối (có lý do) và ẩn sản phẩm | Sản phẩm `pending` | Từ chối thiếu lý do bị chặn; từ chối có lý do lưu `rejected` + `reject_reason`; duyệt chuyển `status = active` và xóa `reject_reason`; ẩn chuyển `hidden`. | `AdminManagementTest::test_admin_product_approval_rejection_and_hiding` | **PASS** |
| **TC-ADM-09** | CRUD Danh mục & chống trùng slug | Tạo mới (tự sinh slug), tạo trùng slug, sửa tên/slug | Tạo thành công; trùng slug báo lỗi validation; cập nhật thành công. | `AdminManagementTest::test_admin_category_crud_and_delete_protection` | **PASS** |
| **TC-ADM-10** | Bảo vệ toàn vẹn khi xóa Danh mục | Xóa danh mục đang có sản phẩm vs danh mục trống | Danh mục có sản phẩm bị chặn xóa (flash `error`); danh mục trống xóa sạch khỏi bảng `categories`. | `AdminManagementTest::test_admin_category_crud_and_delete_protection` | **PASS** |
| **TC-ADM-11** | Admin ẩn/hiện đánh giá vi phạm | Sản phẩm có 2 đánh giá (5★ và 1★, TB 3.00); Admin ẩn đánh giá 1★ rồi hiện lại | Khi ẩn: `status = hidden`, `avg_rating` tự tính lại thành `5.00`, `review_count = 1`; khi hiện lại: `avg_rating = 3.00`, `review_count = 2`. | `AdminManagementTest::test_admin_can_hide_and_restore_review_and_refresh_product_rating` | **PASS** |

### 2.3. Phân hệ Đánh giá sản phẩm (`tests/Feature/ReviewSystemTest.php`)

| Test ID | Kịch bản kiểm thử | Dữ liệu / Điều kiện tiên quyết | Kết quả mong đợi | File kiểm thử tự động | Trạng thái |
|---|---|---|---|---|---|
| **TC-REV-01** | Xem trang đánh giá công khai | Truy cập `GET /products/{product}/reviews` | Sản phẩm `active` (shop `approved`) trả về 200 OK; sản phẩm `pending` trả về 404. | `ReviewSystemTest::test_public_reviews_page_loads_for_active_product_and_404_for_pending` | **PASS** |
| **TC-REV-02** | Khách chưa đăng nhập gửi đánh giá | Guest POST `shop.reviews.store` | Bị middleware `auth` chuyển hướng về trang `/login`. | `ReviewSystemTest::test_guest_is_redirected_to_login_when_posting_review` | **PASS** |
| **TC-REV-03** | Chặn người chưa mua hoặc đơn chưa hoàn thành | Buyer chưa mua hoặc có đơn `pending` / `confirmed` / `shipping` / `cancelled` | Trả về HTTP **403 Forbidden**, không lưu bản ghi vào `reviews`. | `ReviewSystemTest::test_buyer_without_completed_order_cannot_submit_review` | **PASS** |
| **TC-REV-04** | Người có đơn hoàn thành gửi đánh giá | Buyer có đơn `completed` POST `shop.reviews.store` (5★, comment hợp lệ) | Tạo `Review` gắn `order_item_id`, gọi `$review->refreshProductRating()`, cập nhật `avg_rating = 5.00`, `review_count = 1`. | `ReviewSystemTest::test_buyer_with_completed_order_can_review_and_refresh_product_rating` | **PASS** |
| **TC-REV-05** | Chặn đánh giá trùng cho cùng `order_item`, cho phép lượt mua thứ 2 | Buyer gửi lại review cho đơn đã đánh giá; sau đó hoàn thành thêm đơn thứ 2 | Lần trùng bị chặn (flash `error`, tổng review giữ 1); đơn hoàn thành thứ 2 được phép đánh giá và cập nhật lại `avg_rating`. | `ReviewSystemTest::test_duplicate_review_for_same_order_item_is_blocked_but_new_completed_order_is_allowed` | **PASS** |
| **TC-REV-06** | Kiểm tra giới hạn sao, comment & tự đánh giá | Rating `0` hoặc `6`, comment `< 5` ký tự, hoặc chủ shop tự đánh giá | Validation lỗi (`rating`, `comment`); chủ shop tự đánh giá bị chặn **403 Forbidden**. | `ReviewSystemTest::test_review_validation_and_own_shop_restriction` | **PASS** |
| **TC-REV-07** | Người bán trả lời đánh giá | Seller chủ shop gửi `PATCH /seller/reviews/{review}/reply` | Lưu `seller_reply` và `replied_at`, hiển thị phản hồi trên trang đánh giá sản phẩm và kênh người bán. | `ReviewSystemTest::test_seller_can_reply_to_own_product_review_and_others_are_forbidden` | **PASS** |
| **TC-REV-08** | Phân quyền trả lời & chặn trả lời review đã ẩn | Buyer / Seller shop khác gửi reply, hoặc chủ shop trả lời review có `status = hidden` | Tất cả bị chặn **403 Forbidden**. | `ReviewSystemTest::test_seller_can_reply_to_own_product_review_and_others_are_forbidden` | **PASS** |
| **TC-REV-09** | Đánh giá bị ẩn không hiển thị công khai | Sản phẩm có 1 review `visible` và 1 review `hidden` | Trang `products.reviews` chỉ hiển thị review `visible`, ẩn hoàn toàn review vi phạm. | `ReviewSystemTest::test_hidden_reviews_are_excluded_from_public_listing` | **PASS** |

---

## 3. Kiểm tra bảo mật trên dự án chung (SQLi, XSS, CSRF)

### 3.1. Cơ chế bảo vệ đã áp dụng
1. **Chống SQL Injection (SQLi):**
   - 100% truy vấn sử dụng **Eloquent ORM / Query Builder có parameter binding** (`?`), không nối chuỗi biến người dùng vào câu SQL.
   - Các bộ lọc tìm kiếm (`UserController`, `ShopController`, `ProductController`, `CategoryController`, `ReviewController`) chỉ bind tham số và kiểm tra whitelist cho `role`, `status`, `rating`.
   - Tổng hợp doanh thu theo tháng trên Dashboard thực hiện qua Collection sau khi chọn cột cần thiết, vừa an toàn vừa tương thích cả MySQL lẫn SQLite.
2. **Chống Cross-Site Scripting (XSS):**
   - Toàn bộ view Blade dùng cú pháp `{{ $value }}` (tự động chạy `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
   - Không dùng `{!! !!}` cho bất kỳ dữ liệu nào từ người dùng (`comment`, `seller_reply`, `reject_reason`, `name`, `description`, `q`). Xuống dòng giữ nguyên bằng CSS `white-space: pre-line`.
   - Dữ liệu truyền vào Chart.js sử dụng directive `@json(...)` để encode an toàn trong thẻ `<script>`.
3. **Chống Cross-Site Request Forgery (CSRF) & Mass Assignment:**
   - Nhóm middleware `web` của Laravel 12 áp dụng `ValidateCsrfToken` trên toàn bộ route `POST`, `PUT`, `PATCH`, `DELETE`.
   - Mọi `<form>` thay đổi trạng thái trong `resources/views/admin/` và `resources/views/reviews/` đều nhúng `@csrf` (và `@method('PATCH'|'PUT'|'DELETE')`).
   - Các cột nhạy cảm (`users.status`, `shops.status`, `shops.reject_reason`, `products.status`, `products.reject_reason`, `reviews.status`, `reviews.seller_reply`, `reviews.replied_at`) **không** nằm trong `$fillable`; chỉ Admin/Seller hợp lệ mới được cập nhật thông qua `forceFill()->save()` sau khi qua middleware phân quyền và Form Request.

### 3.2. Bảng Test Case Bảo mật (`tests/Feature/SecurityAuditTest.php`)

| Test ID | Lỗ hổng kiểm tra | Payload / Kịch bản tấn công | Kết quả mong đợi | Kiểm thử tự động | Trạng thái |
|---|---|---|---|---|---|
| **TC-SEC-01** | **SQL Injection (SQLi)** | Gửi `' OR '1'='1`, `'; DROP TABLE products; --`, `' UNION SELECT 1, password, email FROM users --`, `%' OR 1=1 --` vào tham số `q` của `admin.users.index`, `admin.shops.index`, `admin.products.index`, `admin.categories.index`, `admin.reviews.index`. | Query coi payload là chuỗi tìm kiếm thuần túy, không trả về toàn bộ bảng, không làm hỏng bảng (`users`, `products`, `shops`, `categories` còn nguyên số dòng). | `SecurityAuditTest::test_sqli_payloads_in_admin_search_endpoints_are_neutralized` | **PASS** |
| **TC-SEC-02** | **Stored XSS** | Chèn `<script>alert('XSS')</script>` và `<img src=x onerror=alert("XSS")>` vào bình luận đánh giá (`shop.reviews.store`), phản hồi shop (`seller.reviews.reply`), tên danh mục (`admin.categories.store`), lý do từ chối shop/sản phẩm (`admin.shops.status`, `admin.products.status`). | HTML trả về không chứa `<script>` hay `<img ... onerror=...>` thô; toàn bộ được escape thành `&lt;script&gt;...&lt;/script&gt;`. | `SecurityAuditTest::test_stored_xss_in_reviews_replies_categories_and_reject_reasons_is_escaped` | **PASS** |
| **TC-SEC-03** | **Reflected XSS** | Truyền `"><script>alert(1)</script>` vào query `q` trên trang tìm kiếm Admin (`admin.users.index`, `admin.products.index`). | Input `value` được escape an toàn, không thực thi JS. | `SecurityAuditTest::test_reflected_xss_in_search_inputs_is_escaped` | **PASS** |
| **TC-SEC-04** | **CSRF Protection** | Kiểm tra `ValidateCsrfToken` trong nhóm `web`, kiểm tra `name="_token"` trên toàn bộ form Blade; giả lập gửi `POST`/`PATCH` thiếu `_token` hoặc dùng `_token` giả mạo tới `shop.reviews.store`, `admin.users.update`, `seller.reviews.reply`. | Mọi request thiếu/sai token bị chặn với **HTTP 419 Page Expired** và DB không bị thay đổi; request có `_token` hợp lệ được xử lý thành công. | `SecurityAuditTest::test_csrf_protection_blocks_missing_or_forged_tokens_and_forms_include_token` | **PASS** |

---

## 4. Nhật ký sửa lỗi & nâng cấp kỹ thuật khi chuyển sang Laravel

| Mã | Phân hệ | Vấn đề / Rủi ro phát hiện | Giải pháp kỹ thuật đã áp dụng |
|---|---|---|---|
| **MIG-01** | Bảo vệ cột nhạy cảm | Model `User`, `Shop`, `Product`, `Review` cố ý không cho `status`, `reject_reason`, `seller_reply` vào `$fillable`; nếu gọi `$model->update(...)` sẽ âm thầm bỏ qua thay đổi. | Dùng `forceFill([...])->save()` trong các controller Admin/Seller sau khi đã validate bằng Form Request và kiểm tra quyền sở hữu/vai trò. |
| **MIG-02** | Ràng buộc đánh giá theo đơn | Bản PHP cũ kiểm tra unique theo `(product_id, user_id)` và chỉ ghi nhận cờ "Verified Buyer" mang tính tham khảo. | Chuẩn hóa theo `docs/ERD.md`: chỉ người mua có đơn `Order::STATUS_COMPLETED` chứa sản phẩm mới được đánh giá, gắn theo `order_item_id`, bắt ngoại lệ unique `(user_id, order_item_id)` và gọi `$review->refreshProductRating()`. |
| **MIG-03** | Tương thích CSDL test SQLite | Hàm `DATE_FORMAT()` chỉ chạy trên MySQL, gây lỗi khi chạy PHPUnit trên SQLite `:memory:`. | Gom nhóm doanh thu theo tháng trên Collection PHP từ cột `created_at` và `total`, chạy đồng nhất trên cả MySQL và SQLite. |
| **MIG-04** | Trạng thái form đa dòng (Seller reply) | Khi danh sách `/seller/reviews` có nhiều đánh giá và 1 form lỗi validation, `old('seller_reply')` bị điền lặp sang mọi form khác. | Bổ sung `review_id` ẩn và đối chiếu `old('review_id') == $review->id` trước khi khôi phục dữ liệu nhập cũ. |
| **MIG-05** | Toàn vẹn danh mục | Xóa danh mục còn sản phẩm (kể cả soft-deleted) gây lỗi khóa ngoại `restrictOnDelete()`. | Kiểm tra `$category->products()->withTrashed()->count() > 0` trước khi xóa và thông báo rõ số sản phẩm liên kết. |

---

## 5. Cách chạy kiểm thử tự động

Tại thư mục gốc dự án Laravel:

```bash
php artisan test
```

Hoặc trên máy Windows dùng PHP 8.2 có sẵn `pdo_sqlite`:

```bash
C:\tools\php82\php.exe -d extension=pdo_sqlite -d extension=sqlite3 vendor\bin\phpunit
```

Kết quả xác minh hiện tại: toàn bộ test suite (`AuthAndRoleTest`, `ExampleTest`, `AdminManagementTest`, `ReviewSystemTest`, `SecurityAuditTest`) đạt **32/32 tests passed (281 assertions)**.
