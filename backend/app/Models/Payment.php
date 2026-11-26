<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const SUCCESS = 'success';
    public const FAILED = 'failed';
    public const VOID = 'void';

    protected $fillable = [
        'sale_id', 'payment_method_id', 'user_id', 'amount', 'amount_received',
        'change_amount', 'status', 'reference', 'paid_at',
        'currency', 'exchange_rate', 'amount_khr', 'received_khr', 'change_khr',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:2',
            'amount_khr' => 'integer',
            'received_khr' => 'integer',
            'change_khr' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
