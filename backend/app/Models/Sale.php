<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Sale extends Model
{
    public const DINE_IN = 'dine_in';
    public const TAKEAWAY = 'takeaway';

    public const PENDING = 'pending';
    public const PREPARING = 'preparing';
    public const READY = 'ready';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::PENDING, self::PREPARING, self::READY, self::COMPLETED, self::CANCELLED];

    protected $fillable = [
        'invoice_number', 'user_id', 'order_type', 'dining_table_id', 'status', 'payment_status',
        'subtotal', 'discount_amount', 'total_amount', 'total_cost', 'notes',
        'completed_at', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'exchange_rate',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'total_cost' => 'decimal:4',
            'exchange_rate' => 'decimal:2',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function ingredientUsages(): HasManyThrough
    {
        return $this->hasManyThrough(SaleIngredientUsage::class, SaleDetail::class);
    }

    /** Sum of successful payments. */
    public function paidAmount(): float
    {
        return round((float) $this->payments()->where('status', Payment::SUCCESS)->sum('amount'), 2);
    }

    public function balanceDue(): float
    {
        return round((float) $this->total_amount - $this->paidAmount(), 2);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::COMPLETED, self::CANCELLED], true);
    }
}
