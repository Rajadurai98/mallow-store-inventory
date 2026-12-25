<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'price',
        'tax_percentage',
        'stock_quantity',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }

    public function scopeCatalogColumns(Builder $query): Builder
    {
        return $query->select([
            'id',
            'name',
            'code',
            'price',
            'tax_percentage',
            'stock_quantity',
        ]);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function scopeLowStock(Builder $query, ?int $threshold = null): Builder
    {
        $limit = $threshold ?? (int) config('inventory.low_stock_threshold', 10);

        return $query->where('stock_quantity', '<', $limit);
    }

    /**
     * Lock product rows in ascending ID order to avoid deadlocks across concurrent counters.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Product>
     */
    public static function lockByIdsForUpdate(array $ids): Collection
    {
        $sortedIds = collect($ids)->sort()->values();

        return static::whereIn('id', $sortedIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    public function deductStock(int $quantity): void
    {
        static::where('id', $this->id)->decrement('stock_quantity', $quantity);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
