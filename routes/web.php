<?php

use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
// USER (Frontend) Controllers
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\CartController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\User\AboutController as UserAboutController;
use App\Http\Controllers\User\CartController as UserCartController;
use App\Http\Controllers\User\CategoryController as UserCategoryController;
// ADMIN (Backend) Controllers
use App\Http\Controllers\User\ChatController as UserChatController;
use App\Http\Controllers\User\CheckoutController as UserCheckoutController;
use App\Http\Controllers\User\HomeController as UserHomeController;
use App\Http\Controllers\User\NotificationController as UserNotificationController;
use App\Http\Controllers\User\OrderController as UserOrderController;
use App\Http\Controllers\User\ProductController as UserProductController;
use App\Http\Controllers\User\ReviewController as UserReviewController;
use App\Http\Controllers\User\UserController as UserUserController;
use App\Http\Controllers\User\WishlistController as UserWishlistController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/**
 * PUBLIC ROOT
 * -------------------------------------------------------
 * Root diarahkan ke user home (302) — bentuk Route::redirect supaya
 * bisa di-cache oleh `php artisan route:cache` (closure dilarang).
 * Perilaku output sama: HTTP 302 → /user.
 */
Route::redirect('/', '/user', 302);
Route::get('/up', fn () => response()->json(['status' => 'ok', 'time' => now()->toIso8601String()]))->name('health.up');

Route::post('/locale', function (\Illuminate\Http\Request $request) {
    $locale = $request->input('locale');
    if (in_array($locale, ['id', 'en'], true)) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
})->name('locale.switch');

// Public product search (legacy route name kept for compatibility)
Route::get('/products/search', [UserProductController::class, 'search'])->middleware('throttle:60,1')->name('products.search');

/**
 * -------------------------------------------------------
 * USER (PUBLIC) — semua orang bisa akses (guest/login/admin)
 * -------------------------------------------------------
 */
Route::prefix('user')->name('user.')->group(function () {
    // Home (ini yang dipakai navbar: route('user.home'))
    Route::get('/', [UserHomeController::class, 'index'])->name('home');

    // About
    Route::get('/about', [UserAboutController::class, 'index'])->name('about.index');

    // Products (public listing & detail)
    Route::get('/products', [UserProductController::class, 'index'])->name('products.index');
    // ->whereNumber mencegah "search"/"abc" tertangkap sebagai {id} (route collision)
    Route::get('/products/{id}', [UserProductController::class, 'show'])
        ->name('products.show')->whereNumber('id');

    // Categories (public listing & detail)
    Route::get('/categories', [UserCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/{id}', [UserCategoryController::class, 'show'])
        ->name('categories.products')->whereNumber('id');

    // Search Products
    Route::get('/products/search', [UserProductController::class, 'search'])->middleware('throttle:60,1')->name('products.search');

    /**
     * -----------------------------------------------
     * USER (AUTH) — butuh login
     * -----------------------------------------------
     */
    Route::middleware('auth')->group(function () {

        // Cart
        Route::prefix('cart')->name('cart.')->group(function () {
            Route::get('/', [UserCartController::class, 'index'])->name('index');
            Route::post('/add/{productId}', [UserCartController::class, 'add'])->middleware('throttle:30,1')->name('add');
            Route::put('/{cartId}', [UserCartController::class, 'updateCart'])->middleware('throttle:60,1')->name('update');
            Route::delete('/{cartId}', [UserCartController::class, 'removeFromCart'])->middleware('throttle:30,1')->name('remove');
            Route::post('/bulk-remove', [UserCartController::class, 'removeSelectedItems'])->middleware('throttle:20,1')->name('bulkRemove');
        });

        // Wishlist
        Route::get('/wishlist', [UserWishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/toggle/{product}', [UserWishlistController::class, 'toggle'])
            ->middleware('throttle:30,1')->name('wishlist.toggle')->whereNumber('product');

        // Review produk (butuh login)
        Route::post('/products/{product}/reviews', [UserReviewController::class, 'store'])
            ->middleware('throttle:20,1')->name('reviews.store')->whereNumber('product');
        Route::delete('/reviews/{review}', [UserReviewController::class, 'destroy'])
            ->middleware('throttle:20,1')->name('reviews.destroy');

        // Checkout
        Route::prefix('checkout')->name('checkout.')->group(function () {
            Route::get('/', [UserCheckoutController::class, 'index'])->name('index');
            Route::post('/', [UserCheckoutController::class, 'store'])->name('store');
            Route::post('/shipping-cost', [\App\Http\Controllers\Api\RajaOngkirController::class, 'cekOngkir'])->middleware('throttle:20,1')->name('shipping-cost');
            Route::post('/apply-coupon', [UserCheckoutController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('apply-coupon');
            Route::post('/snap-token', [\App\Http\Controllers\Api\MidtransController::class, 'getSnapToken'])->middleware('throttle:10,1')->name('snap-token');
            Route::post('/createTransaction', [UserCheckoutController::class, 'createTransaction'])->middleware('throttle:20,1');
        });

        // Orders
        Route::prefix('orders')->name('order.')->group(function () {
            Route::get('/order-history', [UserOrderController::class, 'index'])->name('index');
            Route::get('/{orderId}/invoice', [UserOrderController::class, 'invoice'])->name('invoice');
            Route::post('/{orderId}/refund-request', [UserOrderController::class, 'requestRefund'])->middleware('throttle:30,1')->name('refund.request');
            Route::get('/snap-token', [UserOrderController::class, 'SnapToken'])->middleware('throttle:30,1');
            Route::post('/payment-success', [UserOrderController::class, 'handlePaymentSuccess'])->middleware('throttle:30,1');
        });

        // Profile
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/edit', [UserUserController::class, 'showEditForm'])->name('edit');
            Route::put('/update', [UserUserController::class, 'editUser'])->middleware('throttle:10,1')->name('update');
            Route::get('/update', [UserUserController::class, 'showEditForm'])->name('update.get');
            Route::delete('/destroy', [UserUserController::class, 'destroyAccount'])->middleware('throttle:5,1')->name('destroy');
        });

        // Address
        Route::prefix('address')->name('address.')->group(function () {
            Route::post('/save', [UserUserController::class, 'saveAddress'])->middleware('throttle:20,1')->name('save');
            Route::get('/edit', [UserUserController::class, 'showEditAddress'])->name('edit');
            Route::post('/update', [UserUserController::class, 'updateAddress'])->middleware('throttle:20,1')->name('update');
            Route::delete('/delete', [UserUserController::class, 'deleteAddress'])->middleware('throttle:20,1')->name('delete');
            /* Route GET provinces & cities DIHAPUS (Tahap 6):
               memanggil UserController::searchProvinces/searchCities yang
               tidak ada (Always 500). Frontend autocomplete memakai
               /api/search-destinations. */
        });

        // Chat
        Route::prefix('chat')->name('chat.')->group(function () {
            Route::get('/', [UserChatController::class, 'index'])->name('index');
            Route::get('/fetch', [UserChatController::class, 'fetch'])->middleware('throttle:chat-poll')->name('fetch');
            Route::get('/unread', [UserChatController::class, 'unread'])->middleware('throttle:chat-poll')->name('unread');
            Route::post('/', [UserChatController::class, 'store'])->middleware('throttle:chat-send')->name('store');
        });

        Route::post('/notifications/read', [UserNotificationController::class, 'markRead'])->middleware('throttle:30,1')->name('notifications.read');
        Route::get('/notifications/popup', [UserNotificationController::class, 'popup'])->middleware('throttle:60,1')->name('notifications.popup');
    });
});

/**
 * -------------------------------------------------------
 * ADMIN AUTH — login/logout admin terpisah
 * -------------------------------------------------------
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [\App\Http\Controllers\Admin\Auth\AdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Admin\Auth\AdminLoginController::class, 'login'])->name('login.submit');
    });
    Route::post('/logout', [\App\Http\Controllers\Admin\Auth\AdminLoginController::class, 'logout'])->middleware('auth')->name('logout');
});

/**
 * -------------------------------------------------------
 * ADMIN — wajib login + role admin
 * -------------------------------------------------------
 */
Route::prefix('admin')->name('admin.')->middleware(['admin'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('dashboard/telemetry', [DashboardController::class, 'telemetry'])->name('dashboard.telemetry');
    Route::get('dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::get('quick-search', [DashboardController::class, 'quickSearch'])->name('quickSearch');

    Route::get('settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->middleware('throttle:20,1')->name('settings.update');

    Route::get('chats', [AdminChatController::class, 'index'])->name('chats.index');
    Route::get('chats/list', [AdminChatController::class, 'list'])->middleware('throttle:chat-poll')->name('chats.list');
    Route::get('chats/{conversation}/fetch', [AdminChatController::class, 'fetch'])->middleware('throttle:chat-poll')->name('chats.fetch');
    Route::post('chats/{conversation}', [AdminChatController::class, 'store'])->middleware('throttle:chat-send')->name('chats.store');
    Route::get('notifications/popup', [AdminNotificationController::class, 'popup'])->middleware('throttle:60,1')->name('notifications.popup');

    Route::get('reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews/{review}/reply', [AdminReviewController::class, 'reply'])->middleware('throttle:30,1')->name('reviews.reply');

    /* CRUD Category & Product memakai modal di halaman index —
       create/show/edit tidak dipakai (tidak ada view-nya) */
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('products', ProductController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('coupons', \App\Http\Controllers\Admin\CouponController::class)->only(['index', 'store', 'update', 'destroy']);

    /* Transaksi, Detail Transaksi, Cart — read-only (index).
       CartController/Sub-controller lain tidak punya method/grid aksi. */
    Route::resource('transactions', TransactionController::class)->only(['index']);
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::patch('transactions/{transaction}/shipping', [TransactionController::class, 'updateShipping'])->name('transactions.shipping.update');
    Route::patch('transactions/{transaction}/refund', [TransactionController::class, 'updateRefund'])->name('transactions.refund.update');
    Route::redirect('transactions-details', '/admin/transactions')->name('transactions-details.index');
    Route::resource('carts', CartController::class)->only(['index']);

    /* User — modal CRUD di halaman index (create/show/edit tidak dipakai) */
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
});

/**
 * -------------------------------------------------------
 * GOOGLE OAUTH LOGIN
 * -------------------------------------------------------
 */
Route::get('auth/google', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'redirectToGoogle'])
    ->middleware('throttle:20,1')
    ->name('google.login');
Route::get('auth/google/callback', [\App\Http\Controllers\Auth\GoogleLoginController::class, 'handleGoogleCallback'])
    ->middleware('throttle:20,1')
    ->name('google.callback');

/**
 * -------------------------------------------------------
 * AUTH scaffolding
 * -------------------------------------------------------
 * Auth::routes() biasanya sudah memuat POST /logout (name: logout).
 * Jadi TIDAK perlu bikin route logout manual agar tidak bentrok.
 */
Auth::routes();

// (Opsional) fallback 404 untuk route tak dikenal
// Route::fallback(fn() => abort(404));
