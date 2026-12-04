<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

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

    // Menampilkan produk berdasarkan kategori
    // Di CategoryController.php
    public function show($categoryId)
    {
        // Ambil kategori berdasarkan ID
        $category = Category::findOrFail($categoryId);

        // Ambil produk berdasarkan kategori yang dipilih
        // with('category') mencegah N+1 pada kartu produk ($product->category)
        $products = Product::where('category_id', $categoryId)
            ->with('category')
            ->withSum(['transactionDetails as sold_count' => function ($q) {
                $q->whereHas('transaction', fn ($t) => $t->where('transaction_status', 'settlement'));
            }], 'quantity')
            ->withAvg('reviews', 'rating')
            ->get();

        // Ambil semua kategori untuk filter
        $categories = Category::all();
        $wishlistedIds = auth()->check()
            ? \App\Models\Wishlist::where('user_id', auth()->id())->pluck('product_id')->all()
            : [];

        // Kirim data ke view
        return view('pages.user.categories.show', compact('category', 'products', 'categories', 'wishlistedIds'));
    }
}
