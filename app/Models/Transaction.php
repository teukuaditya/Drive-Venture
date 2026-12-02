<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    public const SHIPPING_STATUSES = [
        'diproses' => 'Diproses',
        'dikemas' => 'Dikemas',
        'dikirim' => 'Dikirim',
        'sampai' => 'Sampai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const SHIPPING_DIPROSES = 'diproses';
    public const SHIPPING_DIKEMAS = 'dikemas';
    public const SHIPPING_DIKIRIM = 'dikirim';
    public const SHIPPING_SAMPAI = 'sampai';
    public const SHIPPING_DIBATALKAN = 'dibatalkan';

    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_SETTLEMENT = 'settlement';
    public const PAYMENT_CAPTURE = 'capture';
    public const PAYMENT_EXPIRE = 'expire';
    public const PAYMENT_CANCEL = 'cancel';
    public const PAYMENT_DENY = 'deny';
    public const PAYMENT_FAILURE = 'failure';

    public const TERMINAL_PAYMENT_FAILURES = [
        self::PAYMENT_EXPIRE,
        self::PAYMENT_CANCEL,
        self::PAYMENT_FAILURE,
        self::PAYMENT_DENY,
    ];

    protected $fillable = [
        'order_id',
        'user_id',
        'customer_name',
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'shipping_city',
        'shipping_province',
        'shipping_postal_code',
        'gross_amount',
        'subtotal_items',
        'shipping_cost',
        'discount',
        'service_fee',
        'grand_total',
        'is_cost_estimated',
        'payment_type',
        'payment_gateway_transaction_id',
        'courier',
        'courier_service',
        'transaction_status',
        'transaction_time',
        'paid_at',
        'payment_metadata',
        'snap_token',
        'shipping_status',
        'shipping_resi',
        'shipped_at',
        'delivered_at',
    ];

    protected $casts = [
        'transaction_time' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'paid_at' => 'datetime',
        'payment_metadata' => 'array',
        'is_cost_estimated' => 'boolean',
    ];

    public function isPaid(): bool
    {
        return in_array(strtolower((string) $this->transaction_status), ['settlement', 'capture', 'paid', 'completed', 'success'], true);
    }

    public function isSettlement(): bool
    {
        return strtolower((string) $this->transaction_status) === self::PAYMENT_SETTLEMENT;
    }

    public function isTerminalPaymentFailure(): bool
    {
        return in_array(strtolower((string) $this->transaction_status), self::TERMINAL_PAYMENT_FAILURES, true);
    }

    public function shippingStatusLabel(): string
    {
        $status = $this->shipping_status;
        if (! $status) {
            return $this->isPaid() ? 'Diproses' : 'Menunggu Pembayaran';
        }

        return self::SHIPPING_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id', 'id');
    }

    public function statusLogs()
    {
        return $this->hasMany(TransactionStatusLog::class, 'transaction_id', 'id')->orderBy('created_at');
    }

    public function logStatus(string $type, ?string $oldStatus, ?string $newStatus, string $actor, ?string $note = null): TransactionStatusLog
    {
        return $this->statusLogs()->create([
            'type' => $type,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'actor' => $actor,
            'note' => $note,
        ]);
    }

    public function restoreDetailStock(): void
    {
        $this->loadMissing('details.product');
        foreach ($this->details as $detail) {
            if ($detail->product) {
                $detail->product->increment('stock', $detail->quantity);
            }
        }
    }

    public function applyShippingStatus(string $status, ?string $resi = null): void
    {
        $this->shipping_status = $status;
        $this->shipping_resi = $resi ?: null;

        if ($status === self::SHIPPING_DIKIRIM && ! $this->shipped_at) {
            $this->shipped_at = now();
        }
        if ($status === self::SHIPPING_SAMPAI) {
            $this->delivered_at = now();
            if (! $this->shipped_at) {
                $this->shipped_at = now();
            }
        }
        if (in_array($status, [self::SHIPPING_DIPROSES, self::SHIPPING_DIKEMAS, self::SHIPPING_DIBATALKAN], true)) {
            $this->delivered_at = null;
        }
        if (in_array($status, [self::SHIPPING_DIPROSES, self::SHIPPING_DIKEMAS], true)) {
            $this->shipped_at = null;
        }
    }
}
