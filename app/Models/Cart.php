<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $fillable = ['user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /** Total for the whole cart (VND). Eager load first: $cart->load('items.product'). */
    public function getTotalAttribute(): int
    {
        return $this->items->sum(fn (CartItem $item) => $item->subtotal);
    }

    /**
     * Group cart lines by shop_id: [shop_id => Collection<CartItem>].
     * Used at checkout to split into multiple orders.
     */
    public function itemsGroupedByShop()
    {
        return $this->items->loadMissing('product')->groupBy(fn (CartItem $item) => $item->product->shop_id);
    }
}
