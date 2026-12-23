<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $category_id
 * @property string|null $brand
 * @property string $title
 * @property string|null $description
 * @property int|float $price
 * @property array|string|null $size
 * @property int $stock
 * @property array|string|null $image
 * @property int|null $weight
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Category|null $category
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Review> $reviews
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TransactionDetail> $transactionDetails
 */
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'brand', 'title', 'description', 'price', 'size', 'stock', 'image', 'weight',
    ];

    protected $casts = [
        'price' => 'integer',
        'stock' => 'integer',
        'weight' => 'integer',
    ];

    // Relasi dengan kategori
    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function sizeStocks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductSizeStock::class);
    }

    // Relasi dengan review
    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class);
    }

    // Relasi dengan cart (dipakai guard hapus produk)
    public function transactionDetails(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    /**
     * Ringkasan rating: [ 'avg' => float|null, 'count' => int, 'stars' => int ]
     * helper untuk dipakai di view detail produk / kartu produk.
     */
    public function ratingSummary(): array
    {
        $summary = [
            'avg' => null,
            'count' => (int) $this->reviews()->count(),
            'stars' => null,
        ];

        if ($summary['count'] > 0) {
            $summary['avg'] = (float) round($this->reviews()->avg('rating'), 1);
            $summary['stars'] = (int) round($summary['avg']);
        }

        return $summary;
    }

    // Accessor untuk kolom 'size' (keeps legacy format as array of labels)
    public function getSizeAttribute($value)
    {
        $decoded = $value ? json_decode($value, true) : [];
        if (! is_array($decoded)) {
            return [];
        }
        // support both ["S","M"] and [{"size":"S","stock":1}]
        if (isset($decoded[0]) && is_array($decoded[0])) {
            return array_values(array_filter(array_map(fn ($r) => isset($r['size']) ? (string) $r['size'] : null, $decoded)));
        }

        return array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? (string) $v : null, $decoded)));
    }

    /**
     * Get size stock rows as [{size, stock}] for UI.
     */
    public function sizeStockRows(): array
    {
        $rows = $this->relationLoaded('sizeStocks')
            ? $this->sizeStocks
            : $this->sizeStocks()->orderByRaw('CASE WHEN size IS NULL THEN 1 ELSE 0 END, CAST(size AS UNSIGNED) = 0, CAST(size AS UNSIGNED), size')->get();

        if ($rows->count() > 0) {
            return $rows->map(fn ($r) => [
                'size' => $r->size !== null ? (string) $r->size : null,
                'stock' => (int) $r->stock,
            ])->values()->all();
        }

        // Legacy fallback
        $sizes = $this->size; // accessor returns labels
        if (! empty($sizes)) {
            return array_map(fn ($sz) => ['size' => (string) $sz, 'stock' => (int) $this->stock], $sizes);
        }

        return [['size' => null, 'stock' => (int) $this->stock]];
    }

    public function availableSizes(): array
    {
        $rows = $this->sizeStockRows();
        $sizes = [];
        foreach ($rows as $r) {
            if ($r['size'] !== null && $r['size'] !== '') {
                $sizes[] = (string) $r['size'];
            }
        }

        return array_values(array_unique($sizes));
    }

    public function sizeType(): string
    {
        return $this->category?->size_type ?? 'letter';
    }

    public function hasSizeOptions(): bool
    {
        if ($this->sizeType() === 'none') {
            return false;
        }
        $rows = $this->relationLoaded('sizeStocks')
            ? $this->sizeStocks
            : $this->sizeStocks()->get();
        // Activate size selection only when actual per-size stock rows exist.
        if ($rows->count() > 0) {
            return $rows->contains(fn ($r) => $r->size !== null && $r->size !== '');
        }

        // Legacy fallback: old products without size_stock rows keep old behavior (no forced size pick).
        return false;
    }

    public function stockForSize(?string $size): int
    {
        $rows = $this->sizeStockRows();
        $normalizedSize = ($size === null || $size === '') ? null : (string) $size;

        if ($normalizedSize === null) {
            foreach ($rows as $r) {
                if ($r['size'] === null || $r['size'] === '') {
                    return (int) $r['stock'];
                }
            }

            return (int) $this->stock;
        }

        foreach ($rows as $r) {
            if ((string) $r['size'] === $normalizedSize) {
                return (int) $r['stock'];
            }
        }

        // Legacy fallback: if product has no real size options, treat as aggregate stock.
        $hasRealSizeRows = collect($rows)->contains(fn ($r) => $r['size'] !== null && $r['size'] !== '');
        if (! $hasRealSizeRows) {
            foreach ($rows as $r) {
                if ($r['size'] === null || $r['size'] === '') {
                    return (int) $r['stock'];
                }
            }

            return (int) $this->stock;
        }

        return 0;
    }

    public function syncAggregateStock(): void
    {
        $total = (int) $this->sizeStocks()->sum('stock');
        $this->forceFill(['stock' => $total])->saveQuietly();
        // keep legacy size json in sync (labels only, excluding null)
        $sizes = $this->sizeStocks()->whereNotNull('size')->pluck('size')->map(fn ($v) => (string) $v)->values()->all();
        $this->forceFill(['size' => ! empty($sizes) ? json_encode(array_values($sizes)) : null])->saveQuietly();
    }

    // Accessor untuk kolom 'image'
    public function getImageAttribute($value)
    {
        return $value ? json_decode($value, true) : [];
    }

    /**
     * Resolve the primary product image into a normalized relative path or URL.
     */
    public function primaryImagePath(): ?string
    {
        $img = $this->getRawOriginal('image');
        if ($img === null || $img === '') {
            $img = $this->attributes['image'] ?? null;
        }

        if (is_array($img)) {
            $img = $img[0] ?? null;
        }

        if (is_string($img)) {
            $trimmed = trim($img);
            if ($trimmed === '') {
                return null;
            }
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $img = $decoded[0] ?? null;
                } else {
                    $img = $trimmed;
                }
            } else {
                $img = $trimmed;
            }
        }

        if (! is_string($img) || trim($img) === '') {
            return null;
        }

        return ltrim($img, '/');
    }

    /**
     * Resolve the primary image URL for display.
     */
    public function primaryImageUrl(?string $default = null): ?string
    {
        $img = $this->primaryImagePath();
        if ($img === null) {
            return $default;
        }

        if (preg_match('/^https?:\/\//', $img)) {
            return $img;
        }

        return str_contains($img, '/')
            ? asset('storage/'.$img)
            : asset('storage/products/'.$img);
    }
}
