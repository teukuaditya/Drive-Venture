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

    protected $fillable = ['category_name', 'description', 'image'];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id'); // Relasi ke produk
    }
}
