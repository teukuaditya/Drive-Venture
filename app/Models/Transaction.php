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

    protected $fillable = [
        'order_id',
        'user_id',
        'customer_name',
        'gross_amount',
        'payment_type',
        'courier',
        'courier_service',
        'transaction_status',
        'transaction_time',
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
    ];

    public function isPaid(): bool
    {
        return in_array(strtolower((string) $this->transaction_status), ['settlement', 'capture', 'paid', 'completed', 'success'], true);
    }

    public function shippingStatusLabel(): string
    {
        $status = $this->shipping_status;
        if (!$status) {
            return $this->isPaid() ? 'Diproses' : 'Menunggu Pembayaran';
        }
        return self::SHIPPING_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id', 'id');
    }
}
