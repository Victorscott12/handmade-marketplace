<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#faf7f3;font-family:Arial,Helvetica,sans-serif;color:#33291f;">
@php
    $money = fn ($n) => \App\Support\OrderLabels::money($n);
    $first = $orders->first();
    $qrUrl = 'https://img.vietqr.io/image/' . rawurlencode($bank['bank_id']) . '-' . rawurlencode($bank['account_no'])
        . '-compact2.png?' . http_build_query(['amount' => $total, 'addInfo' => $first->checkout_code, 'accountName' => $bank['account_name']]);
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f3;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #eee3d8;">

    <tr><td style="background:#b5651d;padding:22px 28px;color:#ffffff;">
        <div style="font-size:20px;font-weight:bold;">{{ config('app.name') }}</div>
        <div style="font-size:13px;opacity:.9;">Đồ thủ công, làm bằng cả tấm lòng</div>
    </td></tr>

    <tr><td style="padding:28px;">
        <h1 style="margin:0 0 8px;font-size:20px;">Cảm ơn bạn, {{ $buyer->name }}!</h1>
        <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
            Chúng tôi đã nhận được đơn đặt hàng của bạn (mã thanh toán <strong>{{ $first->checkout_code }}</strong>).
            @if ($orders->count() > 1) Đơn hàng được tách thành <strong>{{ $orders->count() }}</strong> đơn vì sản phẩm của nhiều nghệ nhân. @endif
            Người bán sẽ sớm xác nhận và chuẩn bị hàng cho bạn.
        </p>

        @foreach ($orders as $order)
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee3d8;border-radius:8px;margin-bottom:14px;">
                <tr><td style="background:#f6ede4;padding:10px 14px;font-size:13px;">
                    <strong>Đơn {{ $order->order_code }}</strong> · Cửa hàng {{ $order->shop->name }}
                </td></tr>
                <tr><td style="padding:10px 14px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                        @foreach ($order->items as $item)
                            <tr>
                                <td style="padding:4px 0;">{{ $item->product_name }} <span style="color:#8a7f73;">× {{ $item->quantity }}</span></td>
                                <td align="right" style="padding:4px 0;white-space:nowrap;">{{ $money($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                        <tr><td style="padding-top:8px;border-top:1px solid #eee3d8;color:#8a7f73;">Tạm tính</td>
                            <td align="right" style="padding-top:8px;border-top:1px solid #eee3d8;">{{ $money($order->subtotal) }}</td></tr>
                        <tr><td style="color:#8a7f73;">Phí vận chuyển</td>
                            <td align="right">{{ $order->shipping_fee == 0 ? 'Miễn phí' : $money($order->shipping_fee) }}</td></tr>
                        <tr><td style="padding-top:4px;"><strong>Thành tiền</strong></td>
                            <td align="right" style="padding-top:4px;color:#b5651d;font-size:15px;"><strong>{{ $money($order->total) }}</strong></td></tr>
                    </table>
                    <div style="margin-top:10px;font-size:13px;">
                        <a href="{{ route('shop.orders.show', $order) }}" style="color:#b5651d;">Xem chi tiết và theo dõi đơn hàng →</a>
                    </div>
                </td></tr>
            </table>
        @endforeach

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;margin:6px 0 18px;">
            <tr><td style="padding:3px 0;color:#8a7f73;width:150px;">Tổng thanh toán</td>
                <td style="padding:3px 0;"><strong style="color:#b5651d;font-size:16px;">{{ $money($total) }}</strong></td></tr>
            <tr><td style="padding:3px 0;color:#8a7f73;">Thanh toán</td>
                <td style="padding:3px 0;">{{ \App\Support\OrderLabels::paymentMethod($method) }}</td></tr>
            <tr><td style="padding:3px 0;color:#8a7f73;vertical-align:top;">Giao tới</td>
                <td style="padding:3px 0;">{{ $first->receiver_name }} · {{ $first->receiver_phone }}<br>{{ $first->shipping_address }}</td></tr>
        </table>

        @if ($method === \App\Models\Order::PAYMENT_BANK_TRANSFER)
            <div style="background:#fff8e6;border:1px solid #f3dca0;border-radius:8px;padding:14px;font-size:13px;line-height:1.7;">
                <strong>Thông tin chuyển khoản</strong><br>
                Ngân hàng: {{ $bank['bank_name'] }}<br>
                Số tài khoản: <strong>{{ $bank['account_no'] }}</strong> ({{ $bank['account_name'] }})<br>
                Số tiền: <strong>{{ $money($total) }}</strong><br>
                Nội dung: <strong>{{ $first->checkout_code }}</strong>
                <div style="margin-top:10px;"><img src="{{ $qrUrl }}" alt="Mã QR chuyển khoản" width="200" style="border:1px solid #eee3d8;border-radius:8px;"></div>
            </div>
        @elseif ($method === \App\Models\Order::PAYMENT_VNPAY)
            <div style="background:#eef6ff;border:1px solid #bcd9f7;border-radius:8px;padding:14px;font-size:13px;">
                Nếu bạn chưa hoàn tất thanh toán VNPay, hãy vào mục <strong>Đơn hàng của tôi</strong> và chọn <strong>Thanh toán lại</strong>.
            </div>
        @else
            <div style="background:#f1faf4;border:1px solid #bfe3cb;border-radius:8px;padding:14px;font-size:13px;">
                Bạn thanh toán bằng tiền mặt khi nhận hàng.
            </div>
        @endif

        <p style="margin:22px 0 0;font-size:12px;color:#8a7f73;line-height:1.6;">
            Đây là email tự động, vui lòng không trả lời. Nếu bạn không thực hiện đơn hàng này, hãy liên hệ với chúng tôi ngay.
        </p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
