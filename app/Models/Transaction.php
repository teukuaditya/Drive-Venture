<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_id
 * @property int $user_id
 * @property string|null $customer_name
 * @property string|null $recipient_name
 * @property string|null $recipient_phone
 * @property string|null $shipping_address
 * @property string|null $shipping_city
 * @property string|null $shipping_province
 * @property string|null $shipping_postal_code
 * @property int|null $gross_amount
 * @property int|null $subtotal_items
 * @property int|null $shipping_cost
 * @property int|null $discount
 * @property string|null $coupon_code
 * @property string|null $refund_status
 * @property string|null $refund_reason
 * @property \Illuminate\Support\Carbon|null $refund_requested_at
 * @property \Illuminate\Support\Carbon|null $refund_processed_at
 * @property int|null $service_fee
 * @property int|null $grand_total
 * @property bool|null $is_cost_estimated
 * @property string|null $payment_type
 * @property string|null $payment_gateway_transaction_id
 * @property string|null $courier
 * @property string|null $courier_service
 * @property string|null $transaction_status
 * @property \Illuminate\Support\Carbon|null $transaction_time
 * @property \Illuminate\Support\Carbon|null $paid_at
 * @property array|null $payment_metadata
 * @property string|null $snap_token
 * @property string|null $shipping_status
 * @property string|null $shipping_resi
 * @property \Illuminate\Support\Carbon|null $shipped_at
 * @property \Illuminate\Support\Carbon|null $delivered_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransactionDetail> $details
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransactionStatusLog> $statusLogs
 */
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
        'coupon_code',
        'refund_status',
        'refund_reason',
        'refund_requested_at',
        'refund_processed_at',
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
        'refund_requested_at' => 'datetime',
        'refund_processed_at' => 'datetime',
        'gross_amount' => 'integer',
        'subtotal_items' => 'integer',
        'shipping_cost' => 'integer',
        'discount' => 'integer',
        'service_fee' => 'integer',
        'grand_total' => 'integer',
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

    public function paymentStatusLabel(): string
    {
        $en = app()->getLocale() === 'en';

        return match (strtolower((string) $this->transaction_status)) {
            'settlement', 'capture', 'paid', 'completed', 'success' => $en ? 'Success' : 'Berhasil',
            'pending' => $en ? 'Pending' : 'Menunggu',
            'expire', 'expired' => $en ? 'Expired' : 'Kedaluwarsa',
            'cancel', 'cancelled' => $en ? 'Cancelled' : 'Dibatalkan',
            'deny', 'denied' => $en ? 'Denied' : 'Ditolak',
            'failure', 'failed' => $en ? 'Failed' : 'Gagal',
            default => ucfirst((string) ($this->transaction_status ?: ($en ? 'Unknown' : 'Tidak diketahui'))),
        };
    }

    public function paymentStatusTone(): string
    {
        return match (strtolower((string) $this->transaction_status)) {
            'settlement', 'capture', 'paid', 'completed', 'success' => 'success',
            'pending' => 'warning',
            'expire', 'expired', 'cancel', 'cancelled', 'deny', 'denied', 'failure', 'failed' => 'danger',
            default => 'gray',
        };
    }

    public function shippingStatusTone(): string
    {
        return match ($this->shipping_status) {
            'diproses' => 'info',
            'dikemas' => 'warning',
            'dikirim' => 'primary',
            'sampai' => 'success',
            'dibatalkan' => 'danger',
            'menunggu_pembayaran', 'waiting_for_payment', 'pending' => 'warning',
            default => $this->isPaid() ? 'info' : 'warning',
        };
    }

    public function shippingStatusLabel(): string
    {
        $en = app()->getLocale() === 'en';
        $status = $this->shipping_status;
        if (! $status) {
            return $this->isPaid() ? ($en ? 'Processing' : 'Diproses') : ($en ? 'Waiting for Payment' : 'Menunggu Pembayaran');
        }

        $map = $en
            ? ['diproses' => 'Processing', 'dikemas' => 'Packed', 'dikirim' => 'Shipped', 'sampai' => 'Delivered', 'dibatalkan' => 'Cancelled']
            : self::SHIPPING_STATUSES;

        return $map[$status] ?? (self::SHIPPING_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status)));
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id', 'id');
    }

    public function statusLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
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
            if (! $detail->product) {
                continue;
            }
            $variant = $detail->variant ?: null;
            $q = \App\Models\ProductSizeStock::where('product_id', $detail->product_id);
            if ($variant === null) {
                $q->whereNull('size');
            } else {
                $q->where('size', $variant);
            }
            $row = $q->lockForUpdate()->first();
            if (! $row && $variant !== null) {
                $row = \App\Models\ProductSizeStock::where('product_id', $detail->product_id)->whereNull('size')->lockForUpdate()->first();
            }
            if ($row) {
                $row->increment('stock', (int) $detail->quantity);
            }
            $detail->product->increment('stock', (int) $detail->quantity);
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

    /**
     * Apply a verified payment status transition. Caller must hold lock and wrap in DB transaction.
     */
    public function applyVerifiedPaymentStatus(string $newStatus, bool $settled, string $actor, ?string $note = null, $paidAt = null): void
    {
        $oldStatus = (string) $this->transaction_status;
        $oldShipping = $this->shipping_status;

        if ($oldStatus === self::PAYMENT_SETTLEMENT) {
            return;
        }

        if ($settled) {
            $this->transaction_status = self::PAYMENT_SETTLEMENT;
            $this->paid_at = $this->paid_at ?: ($paidAt ? now()->parse($paidAt) : now());
        } elseif (in_array($newStatus, self::TERMINAL_PAYMENT_FAILURES, true)) {
            if (! in_array($oldStatus, array_merge(self::TERMINAL_PAYMENT_FAILURES, [self::PAYMENT_SETTLEMENT]), true)) {
                $this->restoreDetailStock();
                if ($this->coupon_code) {
                    \App\Models\Coupon::where('code', $this->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
                }
            }
            $this->transaction_status = $newStatus;
            $this->shipping_status = self::SHIPPING_DIBATALKAN;
            $this->delivered_at = null;
        } elseif ($newStatus === self::PAYMENT_PENDING && $oldStatus !== self::PAYMENT_SETTLEMENT) {
            $this->transaction_status = $newStatus;
        }

        $this->save();

        if ($oldStatus !== $this->transaction_status) {
            $this->logStatus('payment', $oldStatus, $this->transaction_status, $actor, $note ?? ('Status pembayaran: '.$newStatus));
        }
        if ($oldShipping !== $this->shipping_status) {
            $this->logStatus('shipping', $oldShipping, $this->shipping_status, $actor, 'Pengiriman dibatalkan karena pembayaran '.$this->transaction_status.'.');
        }

        $this->notifyStatusChange($oldStatus, $oldShipping);
    }

    private function notifyStatusChange(?string $oldPayment, ?string $oldShipping): void
    {
        try {
            $this->loadMissing('user');
            $email = $this->user?->email;
            if (! $email) {
                return;
            }
            $changed = [];
            if ($oldPayment !== $this->transaction_status) {
                $changed[] = 'Status pembayaran: '.$this->paymentStatusLabel();
            }
            if ($oldShipping !== $this->shipping_status) {
                $changed[] = 'Status pengiriman: '.$this->shippingStatusLabel();
            }
            if (empty($changed)) {
                return;
            }
            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\OrderStatusMail($this, implode('. ', $changed).'.'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Order status email failed', ['order_id' => $this->order_id, 'error' => $e->getMessage()]);
        }
    }
}
