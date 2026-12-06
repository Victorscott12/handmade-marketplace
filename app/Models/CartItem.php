<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'quantity'];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        // withTrashed: the cart can still display a product that was just soft-deleted (to show "no longer available").
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function getSubtotalAttribute(): int
    {
        return $this->quantity * ($this->product->price ?? 0);
    }
}
