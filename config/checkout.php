<?php

/**
 * Cấu hình giỏ hàng / thanh toán / đơn hàng (TV4).
 * KHÔNG điền thông tin cá nhân ở đây. Điền trong file .env của máy bạn
 * (xem khối "TV4" trong .env.example). File .env không được commit.
 */
return [

    // ---------- 1. PHÍ VẬN CHUYỂN (mỗi shop tính riêng, đơn vị: đồng) ----------
    'shipping' => [
        'fee'            => (int) env('SHIPPING_FEE', 30000),             // phí ship mỗi đơn (đồng)
        'free_threshold' => (int) env('SHIPPING_FREE_THRESHOLD', 500000), // đơn từ mức này được miễn phí ship
    ],

    'max_quantity_per_item' => 99,

    // ---------- 2. CHUYỂN KHOẢN NGÂN HÀNG (hiện mã QR VietQR) ----------
    'bank' => [
        'bank_id'      => env('BANK_ID', 'MB'),
        'bank_name'    => env('BANK_NAME', 'MB Bank'),
        'account_no'   => env('BANK_ACCOUNT_NO', '0123456789'),
        'account_name' => env('BANK_ACCOUNT_NAME', 'CONG TY HANDMADE MARKET'),
    ],

    // ---------- 3. VNPAY SANDBOX ----------
    // Để trống VNPAY_TMN_CODE trong .env thì chạy cổng GIẢ LẬP (chỉ khi APP_DEBUG=true).
    'vnpay' => [
        'tmn_code'       => env('VNPAY_TMN_CODE'),
        'hash_secret'    => env('VNPAY_HASH_SECRET'),
        'url'            => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'expire_minutes' => 15,
    ],

    // 34 tỉnh/thành sau sắp xếp từ 01/07/2025 (gợi ý khi nhập địa chỉ)
    'provinces' => [
        'Hà Nội', 'TP. Hồ Chí Minh', 'Hải Phòng', 'Đà Nẵng', 'Cần Thơ', 'Huế',
        'An Giang', 'Bắc Ninh', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Điện Biên',
        'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Tĩnh', 'Hưng Yên', 'Khánh Hòa',
        'Lai Châu', 'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Nghệ An', 'Ninh Bình',
        'Phú Thọ', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị', 'Sơn La', 'Tây Ninh',
        'Thái Nguyên', 'Thanh Hóa', 'Tuyên Quang', 'Vĩnh Long',
    ],
];
