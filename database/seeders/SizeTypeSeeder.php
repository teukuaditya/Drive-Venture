<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class SizeTypeSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            'letter' => ['kaos', 't-shirt', 'tee', 'hoodie', 'jaket', 'jacket', 'kemeja', 'shirt', 'sweater'],
            'number' => ['sepatu', 'shoe', 'sneaker', 'celana', 'jeans', 'pants'],
            'none' => ['aksesoris', 'accessories', 'tas', 'bag', 'topi', 'hat', 'elektronik', 'electronic'],
        ];

        foreach (Category::all() as $category) {
            $name = mb_strtolower((string) $category->category_name);
            $type = $category->size_type ?: 'letter';
            foreach ($map as $candidate => $keywords) {
                foreach ($keywords as $kw) {
                    if (str_contains($name, $kw)) {
                        $type = $candidate;
                        break 2;
                    }
                }
            }
            $category->update(['size_type' => $type]);
        }

        // Ensure products have size stock rows aligned to category type
        foreach (Product::with(['category', 'sizeStocks'])->get() as $product) {
            $type = $product->category?->size_type ?? 'letter';
            if ($product->sizeStocks()->count() === 0) {
                $sizes = is_array($product->size) ? $product->size : [];
                $total = (int) $product->stock;
                if ($type === 'none' || empty($sizes)) {
                    $product->sizeStocks()->create(['size' => null, 'stock' => max(0, $total)]);
                } else {
                    $n = count($sizes);
                    $base = intdiv(max(0, $total), $n);
                    $rem = max(0, $total) - ($base * $n);
                    foreach ($sizes as $i => $sz) {
                        $product->sizeStocks()->create(['size' => (string) $sz, 'stock' => $base + ($i === 0 ? $rem : 0)]);
                    }
                }
                $product->syncAggregateStock();
            } else {
                // Normalize "none" categories to single null row
                if ($type === 'none') {
                    $total = (int) $product->sizeStocks()->sum('stock');
                    $product->sizeStocks()->delete();
                    $product->sizeStocks()->create(['size' => null, 'stock' => max(0, $total)]);
                    $product->syncAggregateStock();
                }
            }
        }
    }
}
