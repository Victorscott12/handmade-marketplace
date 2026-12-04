<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Support\OrderLabels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Order status changes (written by TV4; TV2 and TV5 can call it too).
 *
 *   app(OrderService::class)->transition($order, Order::STATUS_CONFIRMED, auth()->user());
 *
 * It handles everything: validates the flow, writes history, restocks on cancel,
 * increments sold_count and records COD payment on completion.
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
            // Lock the order row: if the buyer cancels and the seller confirms at the same time, only one wins.
            $locked = Order::with('items')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo($to)) {
                $from = OrderLabels::status($locked->status);
                $target = OrderLabels::status($to);
                throw new CheckoutException("Cannot change the order from \"{$from}\" to \"{$target}\".");
            }

            $update = ['status' => $to];

            if ($to === Order::STATUS_CANCELLED) {
                $update['cancel_reason'] = $cancelReason;
                $this->restock($locked);

                // If already paid, mark for refund; otherwise close the pending payments.
                if ($locked->payment_status === Order::PAY_PAID) {
                    $update['payment_status'] = Order::PAY_REFUNDED;
                    $note = ($note ? $note . ' ' : '') . 'The order was already paid, so it will be refunded.';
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

                // COD: a successful delivery means the cash was collected.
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
                'note'       => $note ?: 'Order status: ' . OrderLabels::status($to),
                'changed_by' => $actor?->id,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Buyer cancellation: only allowed while the order is still "Pending".
     *
     * @throws CheckoutException
     */
    public function cancelByBuyer(Order $order, User $buyer, string $reason): Order
    {
        return DB::transaction(function () use ($order, $buyer, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->user_id !== $buyer->id) {
                throw new CheckoutException('You are not allowed to cancel this order.');
            }

            if (! $locked->canBeCancelledByBuyer()) {
                throw new CheckoutException('The seller has already processed this order, so it can no longer be cancelled. Please contact the shop.');
            }

            return $this->transition($locked, Order::STATUS_CANCELLED, $buyer, 'Cancelled by customer: ' . $reason . '.', $reason);
        });
    }

    /**
     * VNPay reported a successful payment for the whole checkout (possibly several orders).
     *
     * @return Collection<int, Order> the orders just updated
     */
    public function markCheckoutPaid(string $checkoutCode, int $userId, string $transactionNo, array $payload): Collection
    {
        return DB::transaction(function () use ($checkoutCode, $userId, $transactionNo, $payload) {
            $updated = collect();

            $orders = Order::where('checkout_code', $checkoutCode)->where('user_id', $userId)
                ->lockForUpdate()->get();

            foreach ($orders as $order) {
                // Idempotent: VNPay may call back again; orders already paid or cancelled are skipped.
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
                    'note'     => "VNPay payment successful (transaction {$transactionNo}).",
                ]);

                $updated->push($order->fresh());
            }

            return $updated;
        });
    }

    /** VNPay reported a failure / the customer cancelled the payment: the order stays and can be paid again. */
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
                    'note'     => 'VNPay payment was not completed. You can pay again.',
                ]);
            }
        });
    }

    /** Return the items to stock when an order is cancelled. */
    private function restock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_id) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }
    }
}
