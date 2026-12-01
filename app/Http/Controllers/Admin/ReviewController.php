<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::with(['user', 'product'])->latest('created_at')->get();
        return view('pages.admin.reviews.index', compact('reviews'));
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
