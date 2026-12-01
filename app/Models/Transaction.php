<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    public const STATUS_ANTRIAN = 'antrian';
    public const STATUS_PROSES = 'proses';
    public const STATUS_SIAP_AMBIL = 'siap_ambil';
    public const STATUS_SELESAI = 'selesai';

    public const STATUSES = [
        self::STATUS_ANTRIAN => 'Dalam Antrean',
        self::STATUS_PROSES => 'Sedang Diproses',
        self::STATUS_SIAP_AMBIL => 'Siap Diambil',
        self::STATUS_SELESAI => 'Selesai / Diambil',
    ];

    public const PAYMENT_BELUM_LUNAS = 'belum_lunas';
    public const PAYMENT_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const PAYMENT_LUNAS = 'lunas';

    public const PAYMENT_STATUSES = [
        self::PAYMENT_BELUM_LUNAS => 'Belum Lunas',
        self::PAYMENT_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::PAYMENT_LUNAS => 'Lunas',
    ];

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'user_id',
        'order_type',
        'service_multiplier_id',
        'multiplier_name',
        'multiplier_rate',
        'total_weight',
        'subtotal',
        'speed_charge',
        'addon_total',
        'grand_total',
        'paid_amount',
        'remaining_amount',
        'payment_status',
        'payment_method',
        'laundry_status',
        'butuh_cuci',
        'butuh_kering',
        'butuh_setrika',
        'cuci_selesai_at',
        'kering_selesai_at',
        'setrika_selesai_at',
        'bukti_bayar',
        'estimated_completion_at',
        'picked_up_at',
        'notes',
    ];

    protected $casts = [
        'total_weight' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'multiplier_rate' => 'decimal:2',
        'speed_charge' => 'decimal:2',
        'addon_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'butuh_cuci' => 'boolean',
        'butuh_kering' => 'boolean',
        'butuh_setrika' => 'boolean',
        'cuci_selesai_at' => 'datetime',
        'kering_selesai_at' => 'datetime',
        'setrika_selesai_at' => 'datetime',
        'estimated_completion_at' => 'datetime',
        'picked_up_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function multiplier(): BelongsTo
    {
        return $this->belongsTo(ServiceMultiplier::class, 'service_multiplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(TransactionAddon::class, 'transaction_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'transaction_id')->orderBy('paid_at', 'asc');
    }

    public function midtransAttempts(): HasMany
    {
        return $this->hasMany(MidtransPaymentAttempt::class, 'transaction_id')->orderBy('id', 'desc');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LaundryStatusHistory::class, 'transaction_id')->orderBy('created_at', 'desc');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_LUNAS;
    }

    public function isPendingVerification(): bool
    {
        return $this->payment_status === self::PAYMENT_MENUNGGU_VERIFIKASI;
    }

    public function isCuciDone(): bool
    {
        return !$this->butuh_cuci || $this->cuci_selesai_at !== null;
    }

    public function isKeringDone(): bool
    {
        return !$this->butuh_kering || $this->kering_selesai_at !== null;
    }

    public function isSetrikaDone(): bool
    {
        return !$this->butuh_setrika || $this->setrika_selesai_at !== null;
    }

    public function isAllTasksDone(): bool
    {
        return $this->isCuciDone() && $this->isKeringDone() && $this->isSetrikaDone();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->laundry_status] ?? ucfirst($this->laundry_status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst(str_replace('_', ' ', $this->payment_status));
    }
}
