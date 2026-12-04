<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['user', 'product'])->latest('created_at');
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('product', fn ($p) => $p->where('title', 'like', "%{$search}%"));
            });
        }
        $rating = $request->input('rating', '');
        if ($rating !== '' && ctype_digit((string) $rating) && (int) $rating >= 1 && (int) $rating <= 5) {
            $query->where('rating', (int) $rating);
        } else {
            $rating = '';
        }
        $reviews = $query->paginate(20)->withQueryString();
        $filters = ['q' => $search, 'rating' => (string) $rating];
        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.admin.reviews._table', compact('reviews'))->render(),
                'total' => $reviews->total(),
            ]);
        }

        return view('pages.admin.reviews.index', compact('reviews', 'filters'));
    }

    public function reply(Request $request, Review $review)
    {
        $data = $request->validate([
            'admin_reply' => ['nullable', 'string', 'max:1000'],
        ]);

        $reply = trim((string) ($data['admin_reply'] ?? ''));
        $review->admin_reply = $reply !== '' ? $reply : null;
        $review->replied_at = $reply !== '' ? now() : null;
        $review->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $reply !== '' ? 'Balasan ulasan berhasil disimpan.' : 'Balasan ulasan dihapus.',
                'admin_reply' => $review->admin_reply,
                'replied_at' => optional($review->replied_at)->format('d M Y, H:i'),
            ]);
        }

        return back()->with('success', $reply !== '' ? 'Balasan ulasan berhasil disimpan.' : 'Balasan ulasan dihapus.');
    }
}
