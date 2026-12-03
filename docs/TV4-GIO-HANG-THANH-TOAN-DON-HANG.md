# TV4: Giỏ hàng, Thanh toán, Đơn hàng


| Yêu cầu | Đã làm | Nơi xem code |
|---|---|---|
| Giỏ hàng (thêm/sửa/xóa, tính tổng, tách theo người bán) | Thêm, cộng dồn, đổi số lượng, xóa, xóa hết. Hiển thị gom theo từng shop, tính tạm tính + phí ship từng shop | `CartController`, `CartService`, `buyer/cart/index.blade.php` |
| Checkout: địa chỉ giao hàng, COD / chuyển khoản / VNPay sandbox | Chọn địa chỉ đã lưu hoặc nhập mới, 3 phương thức thanh toán, mỗi shop một đơn | `CheckoutController`, `CheckoutService`, `PaymentController`, `VnpayService` |
| Lịch sử đơn hàng và theo dõi trạng thái của khách | Danh sách có tab lọc, tìm mã đơn, phân trang. Chi tiết có thanh tiến trình, dòng thời gian, hủy đơn, thanh toán lại, mua lại | `MyOrderController`, `OrderService`, `buyer/orders/*` |
| Gửi email xác nhận đơn (PHPMailer) | Email HTML xác nhận (1 email cho cả lần checkout) và email báo hủy đơn | `OrderMailService`, `resources/views/emails/*` |

Làm thêm để đủ "dễ dùng": sổ địa chỉ (`AddressController`), chặn mua hàng của chính mình, "Mua ngay", miễn phí ship theo ngưỡng.

## 1. Cài đặt để chạy

```bash
composer install            # có thêm phpmailer/phpmailer
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan db:seed --class=OrderDemoSeeder     # (tuỳ chọn) 5 đơn mẫu cho buyer@example.com
php artisan serve
```

Đăng nhập bằng tài khoản mẫu trong README (ví dụ `buyer@example.com`) rồi vào `/cart`.

### Chỗ điền thông tin của bạn: file `.env` (theo quy ước của nhóm, không commit)

Sau khi `cp .env.example .env`, kéo xuống cuối `.env` có khối "TV4". Sửa phần sau dấu `=`:

| Biến | Điền gì |
|---|---|
| `BANK_ID`, `BANK_NAME` | Mã và tên ngân hàng (MB, VCB, TCB...) |
| `BANK_ACCOUNT_NO` | Số tài khoản của bạn |
| `BANK_ACCOUNT_NAME` | Tên chủ tài khoản, viết hoa không dấu |
| `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` | Hai mã VNPay gửi về email. Để trống thì chạy cổng giả lập khi `APP_DEBUG=true` |
| `SHIPPING_FEE`, `SHIPPING_FREE_THRESHOLD` | Phí ship và mức miễn phí (tuỳ chọn) |

Sửa `.env` xong chạy `php artisan config:clear`.

### Email: dùng các dòng `MAIL_*` có sẵn (README mục gửi mail)
Mặc định `MAIL_MAILER=log`: không gửi thật, bản xem thử nằm ở `storage/app/private/mail-preview/*.html`. Muốn gửi thật qua Gmail, sửa trong `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=gmail-cua-ban@gmail.com
MAIL_PASSWORD=mat-khau-ung-dung-16-ky-tu
MAIL_FROM_ADDRESS=gmail-cua-ban@gmail.com
MAIL_FROM_NAME="Handmade Market"
```
`MAIL_PASSWORD` là Mật khẩu ứng dụng của Google (cần bật xác minh 2 bước), không phải mật khẩu Gmail.

### Bật VNPay sandbox thật
1. Đăng ký tại <https://sandbox.vnpayment.vn/devreg/> để nhận `TMN Code` và `Hash Secret`.
2. Dán vào `VNPAY_TMN_CODE` và `VNPAY_HASH_SECRET` trong `.env`, chạy `php artisan config:clear`.
3. Thẻ thử nghiệm (ngân hàng NCB): số thẻ `9704198526191432198`, tên `NGUYEN VAN A`, ngày phát hành `07/15`, OTP `123456`.
4. Link quay về `/payment/vnpay/return` do code tự sinh bằng `route()`, không cần điền.

Khi chưa có khóa, nút VNPay dùng trang "cổng thanh toán giả lập" có nhãn rõ ràng, chữ ký vẫn tạo và kiểm tra bằng HMAC-SHA512 thật. Nếu `APP_DEBUG=false` mà chưa có khóa, lựa chọn VNPay bị khóa.

## 2. Luồng nghiệp vụ

```
Sản phẩm (TV3) --POST /cart--> Giỏ hàng --GET /checkout--> Chọn địa chỉ + thanh toán
   --POST /checkout--> [transaction] tạo N đơn (mỗi shop 1 đơn, cùng checkout_code)
        trừ kho, ghi lịch sử, tạo bản ghi payment, xóa giỏ
   --> COD / Chuyển khoản: trang kết quả (+ QR)    --> gửi email xác nhận
   --> VNPay: chuyển sang cổng --> /payment/vnpay/return (kiểm tra chữ ký + số tiền) --> đánh dấu đã trả
```

Quy tắc đã cài:
- Mỗi shop một đơn; phí ship tính riêng từng đơn; các đơn cùng lần checkout dùng chung `checkout_code`, và VNPay thanh toán gộp một lần.
- Trừ kho ngay khi đặt (có khóa dòng sản phẩm, trừ có điều kiện `stock >= số lượng` nên không bao giờ âm kho). Hủy đơn thì hoàn kho.
- Khách chỉ tự hủy được khi đơn còn **Chờ xác nhận**. Đơn đã trả tiền mà bị hủy thì đánh dấu **Đã hoàn tiền**.
- Giá, tên, ảnh sản phẩm được chụp lại trong `order_items` nên sau này shop đổi giá cũng không ảnh hưởng đơn cũ.
- Đơn **Hoàn thành**: cộng `sold_count`, đơn COD tự chuyển "Đã thanh toán".

## 3. Bảo mật (ăn điểm tiêu chí an toàn)

- Mọi form có `@csrf`; mọi truy vấn dùng Eloquent/Query Builder (prepared statement), không nối chuỗi SQL.
- Kiểm tra quyền sở hữu: giỏ, đơn, địa chỉ của người khác trả 403/404 (`abort_unless`, `where('user_id', ...)`).
- Form Request kiểm tra dữ liệu ở server (số điện thoại, địa chỉ thuộc chính mình, phương thức thanh toán nằm trong danh sách...).
- VNPay: dữ liệu quay về luôn được kiểm tra chữ ký HMAC-SHA512 và số tiền trước khi tin; xử lý idempotent (F5 không cộng hai lần).
- Thao tác nhiều bước nằm trong `DB::transaction`, đơn hàng khóa dòng (`lockForUpdate`) để người mua hủy và người bán xác nhận cùng lúc không gây sai trạng thái.
- Khóa VNPay, tài khoản ngân hàng, mật khẩu SMTP chỉ nằm trong `.env` (không commit).
- Blade tự escape `{{ }}` nên chống XSS.

## 4. Dành cho các thành viên khác

### TV3 (trang chi tiết sản phẩm) - nút thêm vào giỏ
```blade
<form method="POST" action="{{ route('shop.cart.add') }}">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}">
    <button class="btn btn-brand">Thêm vào giỏ</button>
    <button class="btn btn-outline-brand" name="buy_now" value="1">Mua ngay</button>
</form>
```
Khách chưa đăng nhập bấm sẽ được đưa tới trang đăng nhập (middleware có sẵn). Để hiện nút "Đánh giá" ở đơn hoàn thành, trang sản phẩm có thể có thẻ `id="reviews"`.

### TV1 (layout) - menu
Thêm vào thanh điều hướng dành cho người mua:
```blade
@auth
    <a class="nav-link" href="{{ route('shop.cart.index') }}">
        <i class="bi bi-bag"></i> Giỏ hàng
        @php $cartCount = app(\App\Services\CartService::class)->count(auth()->user()); @endphp
        @if ($cartCount > 0)<span class="badge rounded-pill text-bg-danger">{{ $cartCount }}</span>@endif
    </a>
    <a class="nav-link" href="{{ route('shop.orders.index') }}">Đơn hàng của tôi</a>
    <a class="nav-link" href="{{ route('shop.addresses.index') }}">Sổ địa chỉ</a>
@endauth
```
Hai file chung đã được sửa nhẹ: `composer.json` (thêm `phpmailer/phpmailer`) và `.env.example` (thêm biến cấu hình). Bố cục trang dùng `@stack('styles')`/`@stack('scripts')` của layout như quy ước.

### TV2 (đơn của người bán) - đổi trạng thái
Dùng chung service để lịch sử, hoàn kho, cộng `sold_count`, thu tiền COD đều đúng và khớp trang theo dõi của khách:
```php
use App\Exceptions\CheckoutException;
use App\Services\OrderService;

try {
    app(OrderService::class)->transition($order, $request->status, $request->user(), $request->note, $request->cancel_reason);
} catch (CheckoutException $e) {
    return back()->with('error', $e->getMessage());
}
```
Muốn xác nhận khách đã chuyển khoản: cập nhật `payment_status = 'paid'` của đơn và bản ghi `payments` tương ứng (trang theo dõi của khách tự hiển thị đúng).

### TV5 / admin
Có thể dùng lại `<x-order-status-badge :order="$order" />`, `<x-payment-status-badge :order="$order" />` và `App\Support\OrderLabels` (nhãn, màu, định dạng tiền).

## 5. Danh sách file

```
app/Http/Controllers/Buyer/   CartController, CheckoutController, PaymentController, MyOrderController, AddressController
app/Http/Requests/Buyer/      AddToCartRequest, UpdateCartItemRequest, PlaceOrderRequest, CancelOrderRequest,
                              StoreAddressRequest, UpdateAddressRequest
app/Services/                 CartService, CheckoutService, OrderService, VnpayService, OrderMailService, ShippingCalculator
app/Support/OrderLabels.php   nhãn, màu, định dạng tiền
app/Exceptions/CheckoutException.php
config/checkout.php           phí ship, ngân hàng, VNPay, danh sách tỉnh/thành
resources/views/buyer/        cart, checkout (show, success, vnpay-mock), orders (index, show), addresses
resources/views/components/   order-status-badge, payment-status-badge
resources/views/emails/       order-confirmation, order-cancelled
public/css/buyer.css
routes/shop.php               khu vực TV4
database/seeders/OrderDemoSeeder.php
tests/Feature/                CartTest, CheckoutTest, MyOrderTest, AddressTest
tests/Unit/                   VnpayServiceTest, ShippingCalculatorTest
```

## 6. Chạy kiểm thử

```bash
php artisan test --filter="CartTest|CheckoutTest|MyOrderTest|AddressTest|VnpayServiceTest|ShippingCalculatorTest"
```

## 7. Kịch bản demo gợi ý (khi báo cáo)

1. Đăng nhập `buyer@example.com`, thêm sản phẩm của **2 shop khác nhau** vào giỏ, đổi số lượng, thấy giỏ tách theo shop và gợi ý "mua thêm để miễn phí ship".
2. Thanh toán: nhập địa chỉ mới, chọn **VNPay**, thanh toán thành công, thấy hai đơn cùng chuyển sang "Đã thanh toán".
3. Mở `/my-orders`: lọc theo trạng thái, vào chi tiết xem thanh tiến trình và dòng thời gian.
4. Đăng nhập seller xác nhận đơn, quay lại tài khoản khách thấy trạng thái đổi và không còn nút Hủy.
5. Đặt đơn COD rồi tự hủy, kiểm tra kho được hoàn.
6. Mở `storage/app/private/mail-preview/` hoặc hộp thư Gmail xem email xác nhận.

## 8. Hạn chế đã biết

- VNPay IPN (server gọi server) chưa làm, vì cần website công khai trên internet và route không đăng nhập. Hiện kết quả được xác nhận khi khách quay lại trang web. Khi triển khai thật có thể thêm một route IPN công khai gọi `OrderService::markCheckoutPaid()`.
- Chuyển khoản ngân hàng đối soát thủ công: người bán xác nhận đã nhận tiền (chưa tích hợp webhook ngân hàng).
- Hoàn tiền chỉ ghi nhận trạng thái "Đã hoàn tiền", chưa gọi API hoàn tiền của VNPay.
