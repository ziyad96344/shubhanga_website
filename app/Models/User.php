<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'cart', 'last_login_at', 'permissions', 'blocked_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Parts of the admin panel a staff account can be given. Owners have all of them. */
    public const AREAS = [
        'orders' => 'Orders and returns',
        'books' => 'Books, categories, reviews and stock',
        'marketing' => 'Coupons',
        'customers' => 'Customers and enquiries',
        'content' => 'Website: slider, pages, blog, menus, titles',
        'reports' => 'Sales reports',
        'settings' => 'Settings, shipping zones and payment keys',
    ];

    /** The owner: every part of the panel, staff accounts included. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Anyone who works in the admin panel. They do not shop with this account. */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function canManage(string $area): bool
    {
        return $this->isAdmin() || ($this->role === 'staff' && in_array($area, $this->permissions ?? [], true));
    }

    /** Signs the account out everywhere, except the session given. */
    public function signOutEverywhere(?string $exceptSession = null): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)
                ->when($exceptSession, fn ($q) => $q->where('id', '!=', $exceptSession))->delete();
        }
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default')->latest();
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(Address::class)->ofMany(['is_default' => 'max', 'id' => 'max']);
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function firstName(): string
    {
        return strtok($this->name, ' ') ?: $this->name;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
            'cart_updated_at' => 'datetime',
            'cart_reminded_at' => 'datetime',
            'password' => 'hashed',
            'cart' => 'array',
            'permissions' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_codes' => 'encrypted:array',
        ];
    }
}
