<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#faf7f3;font-family:Arial,Helvetica,sans-serif;color:#33291f;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f3;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #eee3d8;">
    <tr><td style="background:#b5651d;padding:22px 28px;color:#ffffff;font-size:20px;font-weight:bold;">{{ config('app.name') }}</td></tr>
    <tr><td style="padding:28px;font-size:14px;line-height:1.7;">
        <h1 style="margin:0 0 10px;font-size:20px;">Đơn hàng {{ $order->order_code }} đã được hủy</h1>
        <p style="margin:0 0 14px;">Xin chào {{ $order->buyer->name }}, đơn hàng của bạn tại cửa hàng <strong>{{ $order->shop->name }}</strong> đã được hủy theo yêu cầu.</p>
        @if ($order->cancel_reason)
            <p style="margin:0 0 14px;"><strong>Lý do:</strong> {{ $order->cancel_reason }}</p>
        @endif
        <p style="margin:0 0 14px;"><strong>Giá trị đơn:</strong> {{ \App\Support\OrderLabels::money($order->total) }}</p>
        @if ($order->payment_status === \App\Models\Order::PAY_REFUNDED)
            <p style="margin:0 0 14px;background:#eef6ff;border:1px solid #bcd9f7;border-radius:8px;padding:12px;">Đơn này đã thanh toán trước nên sẽ được hoàn tiền. Chúng tôi sẽ liên hệ khi xử lý xong.</p>
        @endif
        <p style="margin:0;"><a href="{{ route('shop.orders.show', $order) }}" style="color:#b5651d;">Xem chi tiết đơn hàng →</a></p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
