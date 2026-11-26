<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'closing_date',
        'total_sales',
        'expected_cash',
        'counted_cash',
        'variance',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'total_sales' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'variance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
