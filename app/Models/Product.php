<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    use HasFactory;

    protected $fillable = [
        'category_id', 'brand', 'title', 'description', 'price', 'size', 'stock', 'image', 'weight',
    ];

    // Relasi dengan kategori
    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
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

    // Accessor untuk kolom 'size'
    public function getSizeAttribute($value)
    {
        return $value ? json_decode($value, true) : [];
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
