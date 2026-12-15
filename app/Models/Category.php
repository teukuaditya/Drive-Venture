<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $category_name
 * @property string|null $description
 * @property string|null $image
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Product> $products
 * @property int|null $products_count
 */
class Category extends Model
{
    use HasFactory;

    protected $fillable = ['category_name', 'description', 'image', 'size_type'];

    public const SIZE_TYPES = ['letter', 'number', 'none'];

    public function usesLetterSizes(): bool
    {
        return ($this->size_type ?? 'letter') === 'letter';
    }

    public function usesNumberSizes(): bool
    {
        return ($this->size_type ?? 'letter') === 'number';
    }

    public function hasSizes(): bool
    {
        return ($this->size_type ?? 'letter') !== 'none';
    }

    public function products(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
