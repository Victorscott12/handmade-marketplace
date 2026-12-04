<?php

/**
 * Cart / payment / order configuration (TV4).
 * Do NOT put personal information here. Fill it in the .env file on your machine
 * (see the "TV4" block in .env.example). The .env file is never committed.
 */
return [

    // ---------- 1. SHIPPING (calculated per shop, unit: VND) ----------
    'shipping' => [
        'fee'            => (int) env('SHIPPING_FEE', 30000),             // shipping fee per order (VND)
        'free_threshold' => (int) env('SHIPPING_FREE_THRESHOLD', 500000), // orders at or above this amount ship free
    ],

    'max_quantity_per_item' => 99,

    // ---------- 2. BANK TRANSFER (shows a VietQR code) ----------
    'bank' => [
        'bank_id'      => env('BANK_ID', 'MB'),
        'bank_name'    => env('BANK_NAME', 'MB Bank'),
        'account_no'   => env('BANK_ACCOUNT_NO', '0123456789'),
        'account_name' => env('BANK_ACCOUNT_NAME', 'CONG TY HANDMADE MARKET'),
    ],

    // ---------- 3. VNPAY SANDBOX ----------
    // Leave VNPAY_TMN_CODE empty in .env to use the MOCK gateway (only when APP_DEBUG=true).
    'vnpay' => [
        'tmn_code'       => env('VNPAY_TMN_CODE'),
        'hash_secret'    => env('VNPAY_HASH_SECRET'),
        'url'            => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'expire_minutes' => 15,
    ],

    // The 34 provinces/cities since the 01/07/2025 reorganisation (address suggestions)
    'provinces' => [
        'Hà Nội', 'TP. Hồ Chí Minh', 'Hải Phòng', 'Đà Nẵng', 'Cần Thơ', 'Huế',
        'An Giang', 'Bắc Ninh', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Điện Biên',
        'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Tĩnh', 'Hưng Yên', 'Khánh Hòa',
        'Lai Châu', 'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Nghệ An', 'Ninh Bình',
        'Phú Thọ', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị', 'Sơn La', 'Tây Ninh',
        'Thái Nguyên', 'Thanh Hóa', 'Tuyên Quang', 'Vĩnh Long',
    ],
];
