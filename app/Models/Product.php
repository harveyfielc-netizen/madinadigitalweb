<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $fillable = [
        'category', 'name', 'slug', 'short_description', 'description',
        'price', 'unit', 'image_url', 'is_active', 'is_featured',
        'price_tiers', 'lead_time_days', 'product_options', 'price_on_request',
    ];

    protected $casts = [
        'price' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'price_tiers' => 'array',
        'lead_time_days' => 'integer',
        'product_options' => 'array',
        'price_on_request' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        return $this->price_on_request || (int) $this->price <= 0 ? 'Konfirmasi Admin' : 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    /** Harga terendah (tingkat grosir paling murah, atau harga dasar bila tidak ada tingkat). */
    public function getStartingPriceAttribute(): int
    {
        $tiers = $this->tiers();

        return $tiers ? min(array_column($tiers, 'price')) : (int) $this->price;
    }

    public function getFormattedStartingPriceAttribute(): string
    {
        return $this->price_on_request || $this->starting_price <= 0 ? 'Konfirmasi Admin' : 'Rp ' . number_format($this->starting_price, 0, ',', '.');
    }

    /** Daftar tingkat harga yang sudah dinormalkan dan diurutkan dari jumlah terkecil. */
    public function tiers(): array
    {
        $default = max(1, (int) ($this->lead_time_days ?: 1));

        return collect($this->price_tiers ?? [])
            ->filter(fn ($t) => is_array($t) && isset($t['min'], $t['price']))
            ->map(fn ($t) => [
                'min' => (int) $t['min'],
                'max' => (isset($t['max']) && $t['max'] !== '') ? (int) $t['max'] : null,
                'price' => (int) $t['price'],
                'days' => (isset($t['days']) && $t['days'] !== '') ? (int) $t['days'] : $default,
            ])
            ->sortBy('min')
            ->values()
            ->all();
    }

    public function tierForQuantity(int $quantity): ?array
    {
        $match = null;
        foreach ($this->tiers() as $tier) {
            if ($quantity >= $tier['min']) {
                $match = $tier;
            }
        }

        return $match;
    }

    public function priceForQuantity(int $quantity): int
    {
        $tier = $this->tierForQuantity($quantity);

        return $tier ? $tier['price'] : (int) $this->price;
    }

    public function leadTimeForQuantity(int $quantity): int
    {
        $tier = $this->tierForQuantity($quantity);

        return $tier ? $tier['days'] : max(1, (int) ($this->lead_time_days ?: 1));
    }

    /** Untuk form admin: satu baris per tingkat "min|maks|harga|hari". */
    public function tiersAsText(): string
    {
        return collect($this->tiers())
            ->map(fn ($t) => $t['min'].'|'.($t['max'] ?? '').'|'.$t['price'].'|'.$t['days'])
            ->implode("\n");
    }

    /** Urutkan hasil groupBy('category') mengikuti config('mdn.category_order'). */
    public static function sortCategories(Collection $grouped): Collection
    {
        $order = config('mdn.category_order', []);

        return $grouped->sortBy(function ($items, $category) use ($order) {
            $index = array_search($category, $order, true);

            return $index === false ? 999 : $index;
        });
    }
}
