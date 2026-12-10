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
        $categories = Category::withCount('products')->get();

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
