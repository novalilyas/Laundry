<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceMultiplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'multiplier',
        'estimated_hours',
        'is_active',
    ];

    protected $casts = [
        'multiplier' => 'decimal:2',
        'estimated_hours' => 'integer',
        'is_active' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'service_multiplier_id');
    }
}
