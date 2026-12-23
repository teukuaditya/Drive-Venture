<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $type
 * @property int $value
 * @property int $min_order
 * @property int|null $max_discount
 * @property int|null $max_uses
 * @property int $used_count
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'value', 'min_order', 'max_discount', 'max_uses', 'used_count', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'value' => 'integer',
        'min_order' => 'integer',
        'max_discount' => 'integer',
        'max_uses' => 'integer',
        'used_count' => 'integer',
    ];

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public static function findUsableByCode(?string $code, int $subtotal, bool $forUpdate = false): ?self
    {
        $normalized = self::normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        $query = self::query()->where('code', $normalized);
        if ($forUpdate) {
            $query->lockForUpdate();
        }

        $coupon = $query->first();

        return ($coupon && $coupon->isUsableFor($subtotal)) ? $coupon : null;
    }

    public function isUsableFor(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->starts_at && now()->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && now()->gt($this->ends_at)) {
            return false;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }
        if ($subtotal < $this->min_order) {
            return false;
        }

        return true;
    }

    public function discountFor(int $subtotal): int
    {
        if (! $this->isUsableFor($subtotal)) {
            return 0;
        }
        $discount = $this->type === 'percent'
            ? (int) floor($subtotal * ($this->value / 100))
            : (int) $this->value;
        if ($this->max_discount !== null) {
            $discount = min($discount, (int) $this->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }
}
