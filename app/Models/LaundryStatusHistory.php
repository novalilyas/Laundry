<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaundryStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'user_id',
        'previous_status',
        'new_status',
        'notes',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getPreviousStatusLabelAttribute(): ?string
    {
        return Transaction::STATUSES[$this->previous_status] ?? $this->previous_status;
    }

    public function getNewStatusLabelAttribute(): string
    {
        return Transaction::STATUSES[$this->new_status] ?? $this->new_status;
    }
}
