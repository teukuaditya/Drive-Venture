<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // Dukung ?q= (format URL baru) dan ?query= (link lama tetap berfungsi)
        $query = trim((string) $request->input('q', $request->input('query', '')));
        $categoryFilter = $request->input('category');
        $categoryFilter = is_string($categoryFilter) ? trim($categoryFilter) : null;

        $showOos = Setting::getValue('show_out_of_stock', '1') === '1';
        $productsQuery = Product::with('category')
            ->when(! $showOos, fn ($q) => $q->where('stock', '>', 0))
            ->withSum(['transactionDetails as sold_count' => function ($q) {
                $q->whereHas('transaction', fn ($t) => $t->where('transaction_status', 'settlement'));
            }], 'quantity')
            ->withAvg('reviews', 'rating')
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'LIKE', "%{$query}%")
                        ->orWhere('brand', 'LIKE', "%{$query}%")
                        ->orWhere('description', 'LIKE', "%{$query}%");
                });
            })
            ->when($categoryFilter && $categoryFilter !== '*', function ($q) use ($categoryFilter) {
                $q->whereHas('category', function ($sub) use ($categoryFilter) {
                    // LIKE -> tidak peka huruf besar/kecil (?category=baju tetap cocok "Baju")
                    $sub->where('category_name', 'LIKE', $categoryFilter)
                        ->orWhere('id', $categoryFilter);
                });
            })
            ->orderByDesc('id');

        // 16 products per page (4 rows x 4 products per row)
        $products = $productsQuery->paginate(16)->withQueryString();
        $categories = Category::withCount(['products as products_count' => function ($q) use ($showOos) {
            $q->when(! $showOos, fn ($qq) => $qq->where('stock', '>', 0));
        }])->orderBy('category_name')->get();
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
        $allProductsCount = $categories->sum('products_count');

        $wishlistedIds = [];
        if (Auth::check()) {
            $wishlistedIds = Wishlist::where('user_id', Auth::id())
                ->whereIn('product_id', $products->pluck('id'))
                ->pluck('product_id')
                ->all();
        }

        // AJAX request: return partial HTML for instant live search & seamless pagination
        if ($request->ajax()) {
            $gridHtml = view('pages.user.products._partials.grid-items', compact('products', 'wishlistedIds'))->render();
            $paginationHtml = $products->hasPages() ? $products->links()->toHtml() : '';

            return response()->json([
                'count' => $products->total(),
                'query' => $query,
                'category' => $categoryFilter ?? '',
                'html' => $gridHtml,
                'pagination' => $paginationHtml,
            ]);
        }

        return view('pages.user.products.index', compact('products', 'categories', 'query', 'wishlistedIds', 'allProductsCount'));
    }

    public function show($id)
    {
        $product = Product::with(['category', 'reviews.user'])->findOrFail($id);

        // Ringkasan rating (avg/count/stars) + review milik user sendiri (bila ada)
        $rating = $product->ratingSummary();
        $myReview = auth()->check()
            ? $product->reviews->firstWhere('user_id', auth()->id())
            : null;
        $canReview = auth()->check()
            ? Transaction::where('user_id', auth()->id())
                ->whereIn('transaction_status', ['settlement', 'capture', 'paid', 'completed', 'success'])
                ->whereHas('details', fn ($q) => $q->where('product_id', $product->id))
                ->exists()
            : false;

        $reviewCounts = [
            'all' => $product->reviews->count(),
            '5' => $product->reviews->where('rating', 5)->count(),
            '4' => $product->reviews->where('rating', 4)->count(),
            '3' => $product->reviews->where('rating', 3)->count(),
            '2' => $product->reviews->where('rating', 2)->count(),
            '1' => $product->reviews->where('rating', 1)->count(),
            'with_comment' => $product->reviews->filter(fn ($r) => filled(trim((string) $r->comment)))->count(),
            'with_media' => $product->reviews->filter(fn ($r) => ! empty($r->images))->count(),
        ];

        return view(
            'pages.user.products.detail',
            compact('product', 'rating', 'myReview', 'canReview', 'reviewCounts')
        );
    }

    /**
     * Public product search (full page + AJAX live search).
     */
    public function search(Request $request): JsonResponse|View|RedirectResponse
    {
        $query = trim((string) $request->input('query', ''));

        $showOos = Setting::getValue('show_out_of_stock', '1') === '1';
        $productsQuery = Product::where(function ($q) use ($query) {
            $q->where('title', 'LIKE', "%{$query}%")
                ->orWhere('brand', 'LIKE', "%{$query}%")
                ->orWhere('description', 'LIKE', "%{$query}%");
        })
            ->when(! $showOos, fn ($q) => $q->where('stock', '>', 0))
            ->when($this->schemaHasColumn('products', 'status'), function ($q) {
                $q->where('status', 'active');
            });

        if ($request->ajax()) {
            $products = $productsQuery
                ->with('category')
                ->when($query === '', fn ($q) => $q->orderByDesc('id'), fn ($q) => $q->orderBy('title'))
                ->paginate(16)
                ->withQueryString();

            $html = view('pages.user.products._partials.grid-items', compact('products'))->render();
            $pagination = $products->hasPages() ? $products->links()->toHtml() : '';

            return response()->json([
                'count' => $products->total(),
                'query' => $query,
                'html' => $html,
                'pagination' => $pagination,
            ]);
        }

        if ($query === '') {
            return redirect()->route('user.home')
                ->with('error', 'Please enter search keyword.');
        }

        $products = $productsQuery->paginate(12);

        return view('pages.user.products.search', [
            'products' => $products,
            'query' => $query,
            'total' => $products->total(),
        ]);
    }

    private function schemaHasColumn(string $table, string $column): bool
    {
        try {
            return Schema::hasColumn($table, $column);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
