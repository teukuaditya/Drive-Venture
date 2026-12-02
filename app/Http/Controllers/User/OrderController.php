<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCallbackRequest;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Transaction as MidtransTransaction;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->with(['details.product'])
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.user.order._cards', compact('transactions'))->render(),
                'next_page_url' => $transactions->nextPageUrl(),
                'has_more' => $transactions->hasMorePages(),
            ]);
        }

        return view('pages.user.order.index', compact('transactions'));
    }

    /**
     * Mengembalikan snap_token untuk melanjutkan pembayaran.
     *
     * Temuan audit K3: sebelumnya tidak ada pengecekan user_id sehingga
     * user mana pun bisa melakukan token transaksi & melakukannya kembali.
     */
    public function SnapToken(Request $request)
    {
        $transaction = Transaction::where('user_id', Auth::id())
            ->where('order_id', $request->order_id)
            ->first();

        if (! $transaction || ! $transaction->snap_token) {
            return response()->json(['error' => 'Transaction or Snap Token not found.'], 404);
        }

        return response()->json(['snap_token' => $transaction->snap_token]);
    }

    /**
     * Update status pembayaran dari popup Midtrans di sisi client.
     *
     * Temuan audit K1 (KRITIS): sebelumnya method ini menuruti SEMUA
     * transaction_status yang diterima dari client. Cukup request POST
     * {"transaction_status":"settlement"} untuk menandai transaksi LUNAS
     * tanpa membayar.
     *
     * Aturan baru: status final (settlement/deny/dll.) hanya boleh berasal
     * dari Midtrans — kita verifikasi ulang ke Midtrans API sebelum
     * menyimpan. Bila verifikasi gagal (key belum diset / network), status
     * PENDING dipertahankan dan webhook Midtrans yang akan mengubahnya.
     */
    public function handlePaymentSuccess(PaymentCallbackRequest $request)
    {
        $data = $request->validated();

        // Hanya transaksi milik user sendiri (temuan audit K3) yang boleh disentuh
        $transaction = Transaction::where('user_id', Auth::id())
            ->where('order_id', $data['order_id'])
            ->first();

        if (! $transaction) {
            return response()->json(['error' => 'Transaction not found.'], 404);
        }

        // Transaksi sudah final tidak perlu di-update lagi dari client
        if (in_array($transaction->transaction_status, ['settlement', 'expire', 'cancel', 'failure', 'deny'], true)) {
            return response()->json(['success' => 'No changes needed.']);
        }

        // Coba verifikasi status ke Midtrans (sumber kebenaran sebenarnya)
        $verifiedStatus = $this->verifyWithMidtrans($data['order_id']);

        if ($verifiedStatus !== null) {
            // Verifikasi sukses: simpan status yang benar dari Midtrans
            $transaction->payment_type = $data['payment_type'] ?? $transaction->payment_type;
            $transaction->transaction_status = $verifiedStatus;
            $transaction->save();

            return response()->json([
                'success' => 'Transaction status updated successfully.',
                'status' => $verifiedStatus,
            ]);
        }

        // Verifikasi TIDAK tersedia (server key kosong / network error):
        // pertahankan status pending, jangan pernah percaya klaim client
        return response()->json([
            'success' => 'Payment received — waiting for Midtrans confirmation.',
            'status' => $transaction->transaction_status,
        ]);
    }

    /**
     * Meminta status terjelas difaktur Midtrans API.
     * Mengembalikan string status bila BERHASIL, atau null bila
     * verifikasi tidak tersedia.
     */
    private function verifyWithMidtrans(string $orderId): ?string
    {
        $serverKey = config('midtrans.server_key');

        if (! $serverKey) {
            Log::warning('verifyWithMidtrans: server key kosong, skip verifikasi.');

            return null;
        }

        try {
            Config::$serverKey = $serverKey;
            Config::$isProduction = config('midtrans.is_production', false);

            $status = MidtransTransaction::status($orderId);
            $status = is_string($status) ? json_decode($status, true) : (array) $status;

            return $status['transaction_status'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('verifyWithMidtrans gagal: '.$e->getMessage());

            return null;
        }
    }
}
