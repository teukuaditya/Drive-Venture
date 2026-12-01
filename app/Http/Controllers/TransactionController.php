<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Midtrans\Config;
use Midtrans\Transaction as MidtransTransaction;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::latest('created_at')->get();

        // Auto-sinkronisasi status transaksi 'pending' dengan Midtrans API
        // agar status selalu akurat meskipun webhook belum diterima
        foreach ($transactions as $transaction) {
            if ($transaction->transaction_status === 'pending') {
                try {
                    Config::$serverKey = config('midtrans.server_key');
                    Config::$isProduction = (bool) config('midtrans.is_production', false);
                    $status = MidtransTransaction::status($transaction->order_id);
                    $status = is_string($status) ? json_decode($status, true) : (array) $status;
                    $verifiedStatus = $status['transaction_status'] ?? null;
                    if ($verifiedStatus && $verifiedStatus !== 'pending') {
                        $transaction->transaction_status = $verifiedStatus;
                        $transaction->save();
                    }
                } catch (\Throwable $e) {
                    // Abaikan jika order_id tidak terdaftar di Midtrans (seperti dummy seed)
                }
            }
        }

        return view('pages.admin.transactions.index', compact('transactions'));
    }

    public function updateShipping(Request $request, Transaction $transaction)
    {
        $data = $request->validate([
            'shipping_status' => ['required', Rule::in(array_keys(Transaction::SHIPPING_STATUSES))],
            'shipping_resi' => ['nullable', 'string', 'max:100'],
        ]);

        if (! $transaction->isPaid() && $data['shipping_status'] !== 'dibatalkan') {
            return back()->withErrors([
                'shipping_status' => 'Status pengiriman hanya bisa diubah setelah pembayaran berhasil (settlement).',
            ])->withInput();
        }

        $transaction->shipping_status = $data['shipping_status'];
        $transaction->shipping_resi = $data['shipping_resi'] ?: null;

        if ($data['shipping_status'] === 'dikirim' && ! $transaction->shipped_at) {
            $transaction->shipped_at = now();
        }
        if ($data['shipping_status'] === 'sampai') {
            $transaction->delivered_at = now();
            if (! $transaction->shipped_at) {
                $transaction->shipped_at = now();
            }
        }
        if (in_array($data['shipping_status'], ['diproses', 'dikemas', 'dibatalkan'], true)) {
            $transaction->delivered_at = null;
            if ($data['shipping_status'] !== 'dikirim') {
                // keep shipped_at if previously shipped? better reset only when going back before shipped
            }
        }
        if (in_array($data['shipping_status'], ['diproses', 'dikemas'], true)) {
            $transaction->shipped_at = null;
        }

        $transaction->timestamps = false;
        $transaction->save();

        if ($transaction->user_id) {
            $label = $transaction->shippingStatusLabel();
            $msg = 'Pesanan ' . $transaction->order_id . ' status pengiriman: ' . $label;
            if ($transaction->shipping_resi) {
                $msg .= ' (Resi: ' . $transaction->shipping_resi . ')';
            }
            AppNotification::create([
                'user_id' => $transaction->user_id,
                'target_role' => 'user',
                'type' => 'shipping_status',
                'title' => 'Update Status Pengiriman',
                'message' => $msg,
                'url' => route('user.order.index'),
                'data' => ['transaction_id' => $transaction->id, 'order_id' => $transaction->order_id, 'shipping_status' => $transaction->shipping_status],
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status pengiriman berhasil diperbarui.',
                'shipping_status' => $transaction->shipping_status,
                'shipping_label' => $transaction->shippingStatusLabel(),
                'shipping_resi' => $transaction->shipping_resi,
            ]);
        }

        return back()->with('success', 'Status pengiriman berhasil diperbarui.');
    }
}
