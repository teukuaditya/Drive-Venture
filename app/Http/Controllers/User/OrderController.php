<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCallbackRequest;
use App\Models\AppNotification;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
                    .'<div style="font-size:44px;color:#D1D5DB;margin-bottom:12px;"><i class="fas fa-receipt"></i></div>'
                    .'<p style="font-size:16px;font-weight:600;color:#374151;margin:0 0 6px;">'.($filter ? 'Tidak ada pesanan untuk filter ini' : 'Belum ada riwayat pesanan').'</p>'
                    .'<p style="font-size:14px;margin:0 0 16px;">'.($filter ? 'Coba pilih status lain.' : 'Pesanan Anda akan muncul di sini setelah checkout.').'</p>'
                    .($filter ? '' : '<a href="'.route('user.products.index').'" class="account-btn account-btn-primary" style="display:inline-block;padding:10px 18px;font-size:13px;">Mulai Belanja</a>')
                    .'</div>';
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

        $transaction = Transaction::where('user_id', Auth::id())
            ->where('order_id', $data['order_id'])
            ->first();

        if (! $transaction) {
            return response()->json(['error' => 'Transaction not found.'], 404);
        }

        if (in_array($transaction->transaction_status, ['settlement', 'expire', 'cancel', 'failure', 'deny'], true)) {
            return response()->json(['success' => 'No changes needed.']);
        }

        $verified = $this->verifyWithMidtrans($data['order_id']);

        if ($verified !== null) {
            DB::transaction(function () use ($transaction, $data, $verified) {
                $locked = Transaction::with(['details.product'])->whereKey($transaction->id)->lockForUpdate()->first();
                if (! $locked || $locked->isSettlement()) {
                    return;
                }
                $verifiedStatus = (string) ($verified['transaction_status'] ?? Transaction::PAYMENT_PENDING);
                $settled = in_array($verifiedStatus, [Transaction::PAYMENT_SETTLEMENT, Transaction::PAYMENT_CAPTURE], true);
                if ($verifiedStatus === Transaction::PAYMENT_CAPTURE && ($verified['fraud_status'] ?? null) === 'challenge') {
                    $settled = false;
                }
                $locked->payment_type = \App\Support\CheckoutNormalizer::paymentType((string) ($data['payment_type'] ?? $verified['payment_type'] ?? $locked->payment_type));
                $locked->payment_gateway_transaction_id = $verified['transaction_id'] ?? $locked->payment_gateway_transaction_id;
                $locked->payment_metadata = array_merge($locked->payment_metadata ?? [], [
                    'client_sync_status' => $verifiedStatus,
                    'client_sync_received_at' => now()->toIso8601String(),
                ]);
                $locked->save();
                $paidAt = $verified['settlement_time'] ?? $verified['transaction_time'] ?? null;
                $locked->applyVerifiedPaymentStatus($verifiedStatus, $settled, 'system', 'Client sync terverifikasi Midtrans: '.$verifiedStatus, $paidAt);
                $transaction->forceFill($locked->only(['transaction_status', 'shipping_status', 'payment_type', 'paid_at', 'payment_metadata', 'payment_gateway_transaction_id']));
            });

            return response()->json([
                'success' => 'Transaction status updated successfully.',
                'status' => $transaction->fresh()->transaction_status,
            ]);
        }

        return response()->json([
            'success' => 'Payment received — waiting for Midtrans confirmation.',
            'status' => $transaction->transaction_status,
        ]);
    }

    /**
     * Verifikasi status ke Midtrans API. Mengembalikan payload status atau null.
     */
    private function verifyWithMidtrans(string $orderId): ?array
    {
        $serverKey = config('midtrans.server_key');
        if (! $serverKey) {
            Log::warning('verifyWithMidtrans: server key kosong, skip verifikasi.');

            return null;
        }

        try {
            Config::$serverKey = $serverKey;
            Config::$isProduction = (bool) config('midtrans.is_production', false);
            $status = MidtransTransaction::status($orderId);
            $status = json_decode(json_encode($status), true);

            return is_array($status) ? $status : null;
        } catch (\Throwable $e) {
            Log::warning('verifyWithMidtrans gagal: '.$e->getMessage());

            return null;
        }
    }

    public function invoice(Request $request, string $orderId)
    {
        $transaction = Transaction::with(['details.product', 'user'])
            ->where('user_id', Auth::id())
            ->where('order_id', $orderId)
            ->firstOrFail();

        return view('pages.user.order.invoice', compact('transaction'));
    }

    public function requestRefund(Request $request, string $orderId)
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $tx = Transaction::where('user_id', Auth::id())->where('order_id', $orderId)->firstOrFail();
        if (! $tx->isPaid()) {
            return back()->with('error', 'Refund hanya untuk pesanan yang sudah dibayar.');
        }
        if (($tx->refund_status ?? 'none') !== 'none') {
            return back()->with('error', 'Permintaan refund sudah diproses/diajukan.');
        }
        $tx->update([
            'refund_status' => 'requested',
            'refund_reason' => $data['reason'],
            'refund_requested_at' => now(),
        ]);

        AppNotification::create([
            'target_role' => 'admin',
            'type' => 'refund_status',
            'title' => 'Permintaan Refund Baru',
            'message' => 'Pesanan '.$tx->order_id.' meminta refund/retur: '.mb_strimwidth((string) $data['reason'], 0, 120, '...'),
            'url' => route('admin.transactions.show', $tx, false),
            'data' => ['transaction_id' => $tx->id, 'refund_status' => 'requested'],
        ]);

        return back()->with('success', 'Permintaan refund berhasil dikirim. Admin akan meninjau permintaan Anda.');
    }
}
