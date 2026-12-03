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
        $filter = $request->string('status')->toString();
        $query = Transaction::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->with(['details.product']);

        if ($filter === 'pending') {
            $query->where('transaction_status', 'pending');
        } elseif ($filter === 'selesai') {
            $query->whereIn('transaction_status', ['settlement', 'capture', 'paid', 'completed', 'success']);
        } elseif ($filter === 'dibatalkan') {
            $query->whereIn('transaction_status', ['expire', 'cancel', 'cancelled', 'deny', 'denied', 'failure', 'failed']);
        } else {
            $filter = '';
        }

        $transactions = $query->paginate(10)->withQueryString();

        if ($request->ajax()) {
            $html = view('pages.user.order._cards', compact('transactions'))->render();
            if ($transactions->isEmpty() && $transactions->currentPage() === 1) {
                $html = '<div style="text-align:center;padding:48px 16px;color:#6B7280;">'
                    . '<div style="font-size:44px;color:#D1D5DB;margin-bottom:12px;"><i class="fas fa-receipt"></i></div>'
                    . '<p style="font-size:16px;font-weight:600;color:#374151;margin:0 0 6px;">' . ($filter ? 'Tidak ada pesanan untuk filter ini' : 'Belum ada riwayat pesanan') . '</p>'
                    . '<p style="font-size:14px;margin:0 0 16px;">' . ($filter ? 'Coba pilih status lain.' : 'Pesanan Anda akan muncul di sini setelah checkout.') . '</p>'
                    . ($filter ? '' : '<a href="' . route('user.products.index') . '" class="account-btn account-btn-primary" style="display:inline-block;padding:10px 18px;font-size:13px;">Mulai Belanja</a>')
                    . '</div>';
            }
            return response()->json([
                'html' => $html,
                'next_page_url' => $transactions->nextPageUrl(),
                'has_more' => $transactions->hasMorePages(),
                'total' => $transactions->total(),
            ]);
        }

        return view('pages.user.order.index', compact('transactions', 'filter'));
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
