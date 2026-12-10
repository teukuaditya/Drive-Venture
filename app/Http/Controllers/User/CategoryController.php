<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    // Menampilkan daftar kategori
    public function index()
    {
        // withCount('products') -> menyediakan $category->products_count
        // untuk label jumlah produk ("24 Produk") di pojok kartu.
        $categories = Category::withCount('products')->orderBy('category_name')->get();
        $menuSource = collect(view()->shared('categories', []))->keyBy('id');
        $categories->each(function ($c) use ($menuSource) {
            $source = $menuSource->get($c->id);
            if ($source && $source->relationLoaded('menuProducts')) {
                $c->setRelation('menuProducts', $source->getRelation('menuProducts'));
            }
            if ($source && $source->relationLoaded('menuPopularProducts')) {
                $c->setRelation('menuPopularProducts', $source->getRelation('menuPopularProducts'));
            }
        });

        return view('pages.user.categories.index', compact('categories'));
    }

    // Redirect lama: halaman kategori diarahkan ke halaman produk dengan filter kategori.
    public function show($categoryId)
    {
        $category = Category::findOrFail($categoryId);

        return redirect()->route('user.products.index', [
            'category' => $category->category_name,
        ]);
    }
}
