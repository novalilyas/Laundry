<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'unit',
        'base_price',
        'butuh_cuci',
        'butuh_kering',
        'butuh_setrika',
        'is_active',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'butuh_cuci' => 'boolean',
        'butuh_kering' => 'boolean',
        'butuh_setrika' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'service_id');
    }
}
