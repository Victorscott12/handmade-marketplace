<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_BUYER  = 'buyer';
    public const ROLE_SELLER = 'seller';
    public const ROLE_ADMIN  = 'admin';

    public const STATUS_ACTIVE  = 'active';
    public const STATUS_BLOCKED = 'blocked';

    // Do NOT put 'role' and 'status' in fillable, so users can't escalate privileges via forms.
    protected $fillable = ['name', 'email', 'password', 'phone', 'avatar'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ---------- Relationships ----------
    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /** Orders placed as a BUYER */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlistProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    // ---------- Helper ----------
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSeller(): bool
    {
        return $this->role === self::ROLE_SELLER;
    }

    public function isBuyer(): bool
    {
        return $this->role === self::ROLE_BUYER;
    }

    public function isBlocked(): bool
    {
        return $this->status === self::STATUS_BLOCKED;
    }

    /** Route name of the home page after sign-in, based on role. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN  => 'admin.dashboard',
            self::ROLE_SELLER => 'seller.dashboard',
            default           => 'home',
        };
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return \Illuminate\Support\Facades\Storage::url($this->avatar);
        }

        // No avatar yet: generate a round image with the name's initial (no network needed)
        $initial = e(mb_strtoupper(mb_substr(trim($this->name) ?: '?', 0, 1)));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64">'
             . '<circle cx="32" cy="32" r="32" fill="#b5651d"/>'
             . '<text x="32" y="42" font-family="Arial,sans-serif" font-size="28" fill="#fff" text-anchor="middle">'
             . $initial . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /** Get the cart, creating one if it doesn't exist. */
    public function getOrCreateCart(): Cart
    {
        return $this->cart ?? $this->cart()->create();
    }
}
