<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Wishlist;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Midtrans\Config;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        if (config('app.force_https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Paginator::useBootstrapFour();
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');

        /*
         * Jumlah produk di keranjang yang tanggal ditampilkan di navbar.
         * PERFORMA: closure di-memoize (variable by-reference) sehingga
         * query SUM() hanya dijalankan SATU KALI per request — bukan
         * untuk setiap view yang di-render (layout + tiap partial).
         */
        $cartCount = null;
        $wishlistCount = null;
        view()->composer('*', function ($view) use (&$cartCount, &$wishlistCount) {
            if ($cartCount === null) {
                $cartCount = Auth::check()
                    ? (int) Cart::where('user_id', Auth::id())->sum('quantity')
                    : 0;
            }
            if ($wishlistCount === null) {
                $wishlistCount = Auth::check()
                    ? (int) Wishlist::where('user_id', Auth::id())->count()
                    : 0;
            }

            $view->with('cartCount', $cartCount);
            $view->with('wishlistCount', $wishlistCount);
        });

        /*
         * Notifikasi toko di topbar admin (hanya query jika view topbar di-render).
         */
        view()->composer('layouts.partials.admin-topbar', function ($view) {
            if (! $view->offsetExists('notifications')) {
                $txNotifs = Transaction::latest('updated_at')->latest('id')->limit(6)->get()
                    ->filter(fn ($nt) => (string) ($nt->refund_status ?? 'none') === 'none')
                    ->map(function ($nt) {
                        $isPaid = $nt->transaction_status === 'settlement';
                        $isPending = $nt->transaction_status === 'pending' || $nt->transaction_status === null;
                        $time = $nt->updated_at ?? $nt->transaction_time ?? $nt->created_at;
                        $statusLabel = $isPaid ? 'Berhasil' : ($isPending ? 'Pending' : ucfirst((string) $nt->transaction_status));

                        return [
                            'token' => 'tx:'.$nt->id.':'.($nt->transaction_status ?? 'pending'),
                            'title' => $isPaid ? 'Pembayaran #'.$nt->order_id : 'Pesanan #'.$nt->order_id.' ('.$statusLabel.')',
                            'desc' => 'Rp '.number_format($nt->gross_amount, 0, ',', '.').' • '.($nt->customer_name ?? 'Customer'),
                            'time_ago' => $time ? \Carbon\Carbon::parse($time)->diffForHumans() : 'baru saja',
                            'icon' => $isPaid ? 'lucide:check-circle-2' : ($isPending ? 'lucide:clock-3' : 'lucide:shopping-bag'),
                            'icon_bg' => $isPaid ? '#6366F1' : ($isPending ? '#F59E0B' : '#10B981'),
                            'url' => route('admin.transactions.show', $nt),
                            'created_at' => $time ? \Carbon\Carbon::parse($time) : now(),
                        ];
                    });

                $normalizeNotifUrl = function (?string $url): string {
                    if (! $url) {
                        return '';
                    }
                    $parts = parse_url($url);
                    $host = $parts['host'] ?? null;
                    if ($host && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
                    }

                    return $url;
                };

                $appNotifs = collect();
                if (Schema::hasTable('app_notifications')) {
                    $appNotifs = AppNotification::where('target_role', 'admin')
                        ->latest('created_at')->limit(6)->get()->map(function ($n) use ($normalizeNotifUrl) {
                            $isChat = $n->type === 'chat';

                            return [
                                'token' => 'an:'.$n->id.':'.($n->read_at ? 'r' : 'u'),
                                'title' => $n->title,
                                'desc' => $n->message ?? '',
                                'time_ago' => $n->created_at ? $n->created_at->diffForHumans() : 'baru saja',
                                'icon' => $isChat ? 'lucide:message-circle' : 'lucide:bell',
                                'icon_bg' => $isChat ? '#0EA5E9' : '#6366F1',
                                'url' => $normalizeNotifUrl($n->url) ?: route('admin.dashboard.index', [], false),
                                'created_at' => $n->created_at ?? now(),
                            ];
                        });
                }

                $notifications = $txNotifs->concat($appNotifs)->sortByDesc('created_at')->take(8)->values();
                $view->with('notifications', $notifications);
            }

            if (! $view->offsetExists('notificationSignature')) {
                $notifications = $view->offsetExists('notifications') ? $view->getData()['notifications'] : collect();
                $signature = collect($notifications)->map(fn ($n) => $n['token'] ?? '')->filter()->implode('|');
                $view->with('notificationSignature', $signature);
            }
        });

        /*
         * Kategori dipakai di navbar, mobile-nav, dan footer pada SEMUA halaman.
         * Di-cache agar tidak query tabel kategori setiap request.
         * Dibersihkan otomatis lewat model events di bawah setiap encode/list.
         */
        try {
            if (Schema::hasTable('categories')) {
                $categoryMenuData = Cache::rememberForever(
                    'shares.categories.v4',
                    function () {
                        $categories = Category::query()->orderBy('category_name')->get();
                        if (Schema::hasTable('products')) {
                            $categories->each(function ($category) {
                                $base = $category->products()
                                    ->select('id', 'category_id', 'title', 'price', 'image', 'created_at');

                                $category->setRelation(
                                    'menuProducts',
                                    (clone $base)->latest('id')->limit(8)->get()
                                );

                                $popular = $category->products()
                                    ->select('products.id', 'products.category_id', 'products.title', 'products.price', 'products.image', 'products.created_at')
                                    ->withSum(['transactionDetails as sold_count' => function ($q) {
                                        $q->whereHas('transaction', fn ($t) => $t->where('transaction_status', 'settlement'));
                                    }], 'quantity')
                                    ->withAvg('reviews', 'rating')
                                    ->orderByDesc('sold_count')
                                    ->orderByDesc('reviews_avg_rating')
                                    ->latest('products.id')
                                    ->limit(8)
                                    ->get();

                                $category->setRelation('menuPopularProducts', $popular);
                            });
                        }

                        return $categories;
                    }
                );
                view()->share('categories', $categoryMenuData);

                $footerCategories = Cache::rememberForever(
                    'shares.footer_categories.v1',
                    fn () => Category::query()
                        ->withCount('products')
                        ->whereHas('products')
                        ->orderByDesc('products_count')
                        ->orderBy('category_name')
                        ->limit(6)
                        ->get()
                );
                view()->share('footerCategories', $footerCategories);
            }
        } catch (\Illuminate\Database\QueryException|\PDOException $e) {
            // Skip view-share warmup when DB is unavailable (e.g. package:discover/CI/deploy).
        }

        /*
         * Invalidasi cache shares setiap kategori/produk berubah
         * (dari admin CRUD, seed, dsb).
         */
        $forgetCategoryMenu = function () {
            Cache::forget('shares.categories.v2');
            Cache::forget('shares.categories.v4');
            Cache::forget('shares.footer_categories.v1');
        };
        Category::saved($forgetCategoryMenu);
        Category::deleted($forgetCategoryMenu);
        \App\Models\Product::saved($forgetCategoryMenu);
        \App\Models\Product::deleted($forgetCategoryMenu);

        // Company/store settings shared to all views (About, footer, etc.)
        view()->composer('*', function ($view) {
            if ($view->offsetExists('company')) {
                return;
            }
            $company = Cache::rememberForever('shares.company', function () {
                if (! Schema::hasTable('settings')) {
                    return $this->defaultCompany();
                }
                $s = Setting::allCached();

                return [
                    'name' => $s['store_name'] ?? 'DRVN',
                    'tagline' => $s['store_tagline'] ?? 'all about essentials',
                    'email' => $s['store_email'] ?? '',
                    'phone' => $s['store_phone'] ?? '',
                    'whatsapp' => $s['store_whatsapp'] ?? '',
                    'address' => $s['store_address'] ?? '',
                    'operating_hours' => $s['operating_hours'] ?? '',
                    'about_text' => $s['about_text'] ?? '',
                    'footer_text' => $s['footer_text'] ?? '',
                    'instagram' => $s['social_instagram'] ?? '',
                    'facebook' => $s['social_facebook'] ?? '',
                    'tiktok' => $s['social_tiktok'] ?? '',
                    'logo' => $s['store_logo'] ?? '',
                    'favicon' => $s['store_favicon'] ?? '',
                ];
            });
            $view->with('company', $company);
        });

        $forgetHome = function () {
            foreach (['home.products', 'home.products.v2', 'home.products.v2.1', 'home.products.v2.0', 'home.best_sellers', 'home.best_sellers.1', 'home.best_sellers.0'] as $k) {
                Cache::forget($k);
            }
        };
        Setting::saved(function () use ($forgetHome) {
            Cache::forget('shares.company');
            $forgetHome();
        });
        Setting::deleted(function () use ($forgetHome) {
            Cache::forget('shares.company');
            $forgetHome();
        });

        /*
         * `$products` global-share (dipakai halaman home) dihapus — sekarang
         * query hanya dari HomeController, ter-cache sampai ada produk yang
         * berubah. Membuang load full table products dari setiap request
         * (termasuk admin).
         */
        $forgetHomeProducts = function () {
            foreach (['home.products', 'home.products.v2', 'home.products.v2.1', 'home.products.v2.0', 'home.best_sellers', 'home.best_sellers.1', 'home.best_sellers.0'] as $k) {
                Cache::forget($k);
            }
        };
        Product::saved($forgetHomeProducts);
        Product::deleted($forgetHomeProducts);
    }


    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('chat-poll', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('chat-send', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
    }
    private function defaultCompany(): array
    {
        return [
            'name' => 'DRVN',
            'tagline' => 'all about essentials',
            'email' => 'driveventure719@gmail.com',
            'phone' => '',
            'whatsapp' => '',
            'address' => 'Jl. Farida, Purwokerto, Jawa Tengah, Indonesia',
            'operating_hours' => '',
            'about_text' => '',
            'footer_text' => 'Pakaian esensial yang bertahan. Produksi lokal, bahan pilihan, harga jujur — semuanya untuk lemari harian Anda.',
            'instagram' => '',
            'facebook' => '',
            'tiktok' => '',
            'logo' => '',
            'favicon' => '',
        ];
    }
}
