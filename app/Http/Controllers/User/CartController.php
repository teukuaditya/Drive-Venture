<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function add(CartRequest $request, $productId)
    {
        $validated = $request->validated();

        $product = Product::with(['category', 'sizeStocks'])->find($productId);
        if (! $product) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        $user = Auth::user();
        $size = $validated['size'] ?? null;
        $size = ($size === '' || $size === null) ? '' : trim((string) $size);
        $quantity = (int) $validated['quantity'];

        if ($product->hasSizeOptions() && $size === '') {
            return redirect()->back()->with('error', 'Pilih ukuran terlebih dahulu.');
        }
        if (! $product->hasSizeOptions()) {
            $size = ''; // normalize
        }

        $availableStock = $product->stockForSize($size);
        if ($availableStock < $quantity) {
            return redirect()->back()->with('error', 'Stok tidak mencukupi.');
        }

        // Cari cart item user + produk; SEMUA query di-scope user_id (temuan audit K3)
        $addToCart = function () use ($user, $product, $size, $quantity, $availableStock) {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($user, $product, $size, $quantity, $availableStock) {
                $query = Cart::where('user_id', $user->id)->where('product_id', $product->id);
                if ($size !== '') {
                    $query->where('size', $size);
                } else {
                    $query->where(function ($q) {
                        $q->whereNull('size')->orWhere('size', '');
                    });
                }

                $cart = $query->lockForUpdate()->first();

                if ($cart) {
                    // Gaung plus kuantitas baru tidak boleh melebihi stok (temuan audit S7)
                    if ($cart->quantity + $quantity > $availableStock) {
                        return ['error' => 'Stok tidak mencukupi.'];
                    }
                    $cart->quantity += $quantity;
                    $cart->save();
                } else {
                    Cart::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'size' => $size,
                        'quantity' => $quantity,
                    ]);
                }

                return ['ok' => true];
            });
        };

        try {
            $result = $addToCart();
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Concurrent insert won the race; retry once as an update.
            $result = $addToCart();
        }

        if (! empty($result['error'])) {
            return redirect()->back()->with('error', $result['error']);
        }

        return redirect()->route('user.cart.index')->with('success', 'Product added to cart!');
    }

    public function index()
    {
        $cartItems = Cart::where('user_id', Auth::id())->with('product')->get();
        $cartCount = $cartItems->sum('quantity'); // Menjumlahkan kuantitas produk di keranjang

        return view('pages.user.cart.index', compact('cartItems', 'cartCount'));
    }

    public function updateCart(CartRequest $request, $cartId)
    {
        $validated = $request->validated();

        /**
         * Temuan audit K3 (IDOR): sebelumnya Cart::find($cartId) tanpa filter,
         * siapapun bisa mengubah kuantitas keranjang user lain.
         */
        $cart = Cart::where('user_id', Auth::id())->find($cartId);

        if (! $cart || ! $cart->product) {
            return response()->json(['success' => false, 'message' => 'Cart item not found.'], 404);
        }

        $product = $cart->product;
        $product->loadMissing(['category', 'sizeStocks']);
        $availableStock = $product->stockForSize($cart->size);
        if ($validated['quantity'] > $availableStock) {
            return response()->json(['success' => false, 'message' => 'Stok tidak mencukupi.']);
        }

        $cart->quantity = $validated['quantity'];
        $cart->save();

        return response()->json(['success' => true]);
    }

    public function removeFromCart($cartId)
    {
        // Hanya boleh menghapus item keranjang milik sendiri (temuan audit K3)
        Cart::where('user_id', Auth::id())->where('id', $cartId)->delete();

        return redirect()->route('user.cart.index');
    }

    public function removeSelectedItems(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['success' => false], 422);
        }

        // Temuan audit K3: scope user_id supaya tidak bisa menghapus cart orang lain
        Cart::where('user_id', Auth::id())->whereIn('id', $ids)->delete();

        return response()->json(['success' => true]);
    }
}
