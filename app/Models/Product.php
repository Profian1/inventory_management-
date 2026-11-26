<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'buying_price',
        'selling_price',
        'stock_qty',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'buying_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_qty' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Scope: products whose stock is at or below their reorder level.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock_qty', '<=', 'reorder_level');
    }

    /**
     * Accessor: profit margin per unit (selling price minus buying price).
     */
    public function getMarginAttribute(): float
    {
        return (float) $this->selling_price - (float) $this->buying_price;
    }

    /**
     * Whether the product is at or below its reorder level.
     */
    public function isLowStock(): bool
    {
        return $this->stock_qty <= $this->reorder_level;
    }
}
