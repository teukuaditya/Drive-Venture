<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $query = Cart::with(['user', 'product'])->latest('created_at');
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('product', fn ($p) => $p->where('title', 'like', "%{$search}%"));
            });
        }
        $carts = $query->paginate(20)->withQueryString();
        $filters = ['q' => $search];
        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.admin.carts._table', compact('carts'))->render(),
                'total' => $carts->total(),
            ]);
        }

        return view('pages.admin.carts.index', compact('carts', 'filters'));
    }
}
