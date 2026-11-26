<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    protected $fillable = [
        'user_id',
        'customer_id',
        'payment_type',
        'total_amount',
        'amount_paid',
        'sale_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'sale_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function debt(): HasOne
    {
        return $this->hasOne(Debt::class);
    }

    /**
     * Accessor: total profit = sum((unit_price - unit_cost) * quantity).
     */
    public function getProfitAttribute(): float
    {
        return (float) $this->items->sum(function (SaleItem $item) {
            return ((float) $item->unit_price - (float) $item->unit_cost) * $item->quantity;
        });
    }

    /**
     * Accessor: unpaid balance = total_amount - amount_paid.
     */
    public function getBalanceAttribute(): float
    {
        return (float) $this->total_amount - (float) $this->amount_paid;
    }
}
