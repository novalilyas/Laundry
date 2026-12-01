<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MidtransPaymentAttempt extends Model
{
    public const STATUS_CREATING = 'creating';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SETTLEMENT = 'settlement';

    public const STATUS_CAPTURE = 'capture';

    public const STATUS_EXPIRED = 'expire';

    public const STATUS_CANCELLED = 'cancel';

    public const STATUS_DENIED = 'deny';

    public const STATUS_FAILED = 'failure';

    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_SUPERSEDED = 'superseded';

    public const STATUS_REVIEW = 'needs_review';

    protected $fillable = [
        'transaction_id',
        'order_id',
        'midtrans_transaction_id',
        'amount',
        'payment_method',
        'bank',
        'status',
        'qr_code_url',
        'qr_string',
        'va_number',
        'gateway_payload',
        'expires_at',
        'paid_at',
        'last_status_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_status_checked_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || ($this->expires_at !== null && $this->expires_at->lte(now()));
    }
}
