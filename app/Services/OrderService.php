<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Đổi trạng thái đơn hàng (TV4 viết, TV2 và TV5 có thể gọi lại).
 *
 *   app(OrderService::class)->transition($order, Order::STATUS_CONFIRMED, auth()->user());
 *
 * Hàm này lo đủ: kiểm tra luồng hợp lệ, ghi lịch sử, hoàn kho khi hủy,
 * cộng sold_count và ghi nhận thu tiền COD khi hoàn thành.
 */
class OrderService
{
    /** @throws CheckoutException */
    public function transition(
        Order $order,
        string $to,
        ?User $actor = null,
        ?string $note = null,
        ?string $cancelReason = null
    ): Order {
        return DB::transaction(function () use ($order, $to, $actor, $note, $cancelReason) {
            // Khóa dòng đơn: người mua hủy và người bán xác nhận cùng lúc thì chỉ một bên thắng.
            $locked = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($to)) {
                $from = $locked->status_label;
                $target = Order::STATUS_LABELS[$to] ?? $to;
                throw new CheckoutException("Không thể chuyển đơn từ \"{$from}\" sang \"{$target}\".");
            }

            $update = ['status' => $to];

            if ($to === Order::STATUS_CANCELLED) {
                $update['cancel_reason'] = $cancelReason;
                $this->restock($locked);

                // Đã trả tiền thì ghi nhận cần hoàn; chưa trả thì đóng các giao dịch đang chờ.
                if ($locked->payment_status === Order::PAY_PAID) {
                    $update['payment_status'] = Order::PAY_REFUNDED;
                    $note = ($note ? $note . ' ' : '') . 'Đơn đã thanh toán nên sẽ được hoàn tiền.';
                } else {
                    $locked->payments()->where('status', Payment::STATUS_PENDING)
                        ->update(['status' => Payment::STATUS_FAILED]);
                }
            }

            if ($to === Order::STATUS_COMPLETED) {
                foreach ($locked->items as $item) {
                    if ($item->product_id) {
                        Product::withTrashed()->whereKey($item->product_id)->increment('sold_count', $item->quantity);
                    }
                }

                // COD: giao thành công tức là đã thu tiền.
                if ($locked->payment_method === Order::PAYMENT_COD && $locked->payment_status !== Order::PAY_PAID) {
                    $update['payment_status'] = Order::PAY_PAID;
                    $locked->payments()->where('status', Payment::STATUS_PENDING)
                        ->update(['status' => Payment::STATUS_SUCCESS, 'paid_at' => now()]);
                }
            }

            $locked->update($update);

            OrderStatusHistory::create([
                'order_id'   => $locked->id,
                'status'     => $to,
                'note'       => $note ?: 'Trạng thái đơn: ' . (Order::STATUS_LABELS[$to] ?? $to),
                'changed_by' => $actor?->id,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Người mua tự hủy: chỉ được khi đơn còn "Chờ xác nhận".
     *
     * @throws CheckoutException
     */
    public function cancelByBuyer(Order $order, User $buyer, string $reason): Order
    {
        return DB::transaction(function () use ($order, $buyer, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $buyer->id) {
                throw new CheckoutException('Bạn không có quyền hủy đơn này.');
            }

            if (! $locked->canBeCancelledByBuyer()) {
                throw new CheckoutException('Đơn hàng đã được người bán xử lý nên không thể hủy. Vui lòng liên hệ cửa hàng.');
            }

            return $this->transition($locked, Order::STATUS_CANCELLED, $buyer, 'Khách hàng hủy đơn: ' . $reason . '.', $reason);
        });
    }

    /**
     * VNPay báo thanh toán thành công cho cả lần checkout (có thể nhiều đơn).
     *
     * @return Collection<int, Order> các đơn vừa được cập nhật
     */
    public function markCheckoutPaid(string $checkoutCode, int $userId, string $transactionNo, array $payload): Collection
    {
        return DB::transaction(function () use ($checkoutCode, $userId, $transactionNo, $payload) {
            $updated = collect();

            $orders = Order::where('checkout_code', $checkoutCode)->where('user_id', $userId)
                ->lockForUpdate()->get();

            foreach ($orders as $order) {
                // Idempotent: VNPay có thể gọi lại, đơn đã trả hoặc đã hủy thì bỏ qua.
                if ($order->payment_status === Order::PAY_PAID || $order->status === Order::STATUS_CANCELLED) {
                    continue;
                }

                $order->update(['payment_status' => Order::PAY_PAID]);

                $payment = Payment::where('order_id', $order->id)->where('method', Order::PAYMENT_VNPAY)
                    ->latest('id')->first() ?? new Payment(['order_id' => $order->id, 'method' => Order::PAYMENT_VNPAY]);

                $payment->fill([
                    'amount'           => $order->total,
                    'status'           => Payment::STATUS_SUCCESS,
                    'transaction_code' => $transactionNo,
                    'payload'          => $payload,
                    'paid_at'          => now(),
                ])->save();

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status'   => $order->status,
                    'note'     => "Thanh toán VNPay thành công (mã giao dịch {$transactionNo}).",
                ]);

                $updated->push($order->fresh());
            }

            return $updated;
        });
    }

    /** VNPay báo thất bại / khách hủy thanh toán: đơn vẫn giữ, khách có thể thanh toán lại. */
    public function markCheckoutPaymentFailed(string $checkoutCode, int $userId, array $payload): void
    {
        DB::transaction(function () use ($checkoutCode, $userId, $payload) {
            $orders = Order::where('checkout_code', $checkoutCode)->where('user_id', $userId)
                ->lockForUpdate()->get();

            foreach ($orders as $order) {
                if ($order->payment_status === Order::PAY_PAID || $order->status === Order::STATUS_CANCELLED) {
                    continue;
                }

                $order->update(['payment_status' => Order::PAY_FAILED]);

                Payment::where('order_id', $order->id)->where('method', Order::PAYMENT_VNPAY)
                    ->where('status', Payment::STATUS_PENDING)
                    ->update(['status' => Payment::STATUS_FAILED, 'payload' => json_encode($payload)]);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status'   => $order->status,
                    'note'     => 'Thanh toán VNPay chưa hoàn tất. Bạn có thể thanh toán lại.',
                ]);
            }
        });
    }

    /** Trả hàng về kho khi đơn bị hủy. */
    private function restock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }
    }
}
