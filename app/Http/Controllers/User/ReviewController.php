<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\AppNotification;
use App\Models\Product;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReviewController extends Controller
{
    /**
     * Menyimpan / memperbarui review user untuk sebuah produk.
     * Satu user = satu review per produk (unique index), menyimpan ulang = update.
     */
    public function store(ReviewRequest $request, Product $product)
    {
        $hasPurchased = Transaction::where('user_id', Auth::id())
            ->whereIn('transaction_status', ['settlement', 'capture', 'paid', 'completed', 'success'])
            ->whereHas('details', fn ($q) => $q->where('product_id', $product->id))
            ->exists();

        if (! $hasPurchased) {
            $msg = 'Anda harus membeli produk ini terlebih dahulu sebelum dapat memberi ulasan.';
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->route('user.products.show', $product->id)->with('error', $msg);
        }

        $data = $request->validated();

        $existing = Review::where('user_id', Auth::id())->where('product_id', $product->id)->first();
        $keptImages = $existing ? ($existing->images ?? []) : [];

        // Remove images user asked to delete
        $removeImages = $request->input('remove_images', []);
        if (!empty($removeImages)) {
            $keptImages = array_values(array_filter($keptImages, function ($img) use ($removeImages, $existing) {
                if (in_array($img, $removeImages, true)) {
                    if ($existing) {
                        Storage::disk('public')->delete('reviews/' . $img);
                    }
                    return false;
                }
                return true;
            }));
        }

        // Upload new images (cap total at 5)
        $uploaded = [];
        if ($request->hasFile('images')) {
            $slots = max(0, 5 - count($keptImages));
            foreach (array_slice($request->file('images'), 0, $slots) as $file) {
                $path = $file->store('reviews', 'public');
                $uploaded[] = basename($path);
            }
        }

        $finalImages = array_slice(array_merge($keptImages, $uploaded), 0, 5);

        $review = Review::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'product_id' => $product->id,
            ],
            [
                'rating' => $data['rating'],
                'comment' => $data['comment'],
                'images' => !empty($finalImages) ? $finalImages : null,
            ]
        );

        $reviewerName = Auth::user()->name ?? 'Pembeli';
        $isNew = $review->wasRecentlyCreated;
        $notifTitle = $isNew ? 'Ulasan Baru' : 'Ulasan Diperbarui';
        $notifMsg = $reviewerName . ' memberi rating ' . $review->rating . '/5 untuk "' . ($product->title ?? 'Produk') . '"';
        if (filled(trim((string) $review->comment))) {
            $notifMsg .= ': "' . mb_strimwidth(trim((string) $review->comment), 0, 80, '...') . '"';
        }
        AppNotification::create([
            'target_role' => 'admin',
            'type' => 'review',
            'title' => $notifTitle,
            'message' => $notifMsg,
            'url' => route('admin.reviews.index'),
            'data' => [
                'review_id' => $review->id,
                'product_id' => $product->id,
                'user_id' => Auth::id(),
                'rating' => $review->rating,
            ],
        ]);

        // AJAX (popup rating) → JSON; normal → redirect balik ke halaman produk
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $review->wasRecentlyCreated
                    ? 'Review berhasil ditambahkan!'
                    : 'Review berhasil diperbarui!',
                'rating' => $review->rating,
                'images' => $review->images ?? [],
            ]);
        }

        $wasNew = $review->wasRecentlyCreated;
        $status = $wasNew ? 'success' : 'info';
        $message = $wasNew ? 'Terima kasih! Review Anda berhasil ditambahkan.' : 'Review Anda berhasil diperbarui.';

        return redirect()
            ->route('user.products.show', $product->id)
            ->with($status, $message);
    }

    /**
     * Menghapus review milik user sendiri
     */
    public function destroy(Request $request, Review $review)
    {
        abort_if($review->user_id !== Auth::id(), 403, 'Bukan review milik Anda.');

        foreach (($review->images ?? []) as $img) {
            Storage::disk('public')->delete('reviews/' . $img);
        }
        $review->delete();

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Review dihapus.']);
        }

        return redirect()
            ->route('user.products.show', $review->product_id)
            ->with('success', 'Review Anda dihapus.');
    }
}
