<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'customer_tier'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'owner' => 'Owner / Super Admin',
        'admin_cs' => 'Admin / Customer Service',
        'finance' => 'Finance',
        'production' => 'Operator Produksi',
        'customer' => 'Customer / Pelanggan',
    ];

    public const CUSTOMER_TIERS = [
        'reguler' => 'Reguler (Harga Normal)',
        'member' => 'Member',
        'reseller' => 'Reseller',
    ];

    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function addresses(): HasMany { return $this->hasMany(UserAddress::class)->orderByDesc('is_default')->latest(); }
    public function hasRole(string|array $roles): bool { return in_array($this->role ?? ($this->is_admin ? 'owner' : 'customer'), (array) $roles, true); }
    public function isStaff(): bool { return $this->hasRole(['owner', 'admin_cs', 'finance', 'production']); }

    public function effectiveCustomerTier(): string
    {
        $tier = $this->customer_tier ?? 'reguler';

        return array_key_exists($tier, self::CUSTOMER_TIERS) ? $tier : 'reguler';
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_admin' => 'boolean'];
    }
}
