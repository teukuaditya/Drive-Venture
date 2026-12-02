<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\TransactionStatusLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        // TODO: pindahkan ke scheduler/command terpisah agar index tidak punya side effect.
        foreach ($transactions as $transaction) {
            if ($transaction->transaction_status === 'pending') {
                try {
                    Config::$serverKey = config('midtrans.server_key');
                    Config::$isProduction = (bool) config('midtrans.is_production', false);
                    $status = MidtransTransaction::status($transaction->order_id);
                    $status = is_string($status) ? json_decode($status, true) : (array) $status;
                    $verifiedStatus = $status['transaction_status'] ?? null;
                    if ($verifiedStatus && $verifiedStatus !== 'pending') {
                        $this->applySyncedPaymentStatus($transaction, $verifiedStatus, $status);
                    }
                } catch (\Throwable $e) {
                    // Abaikan jika order_id tidak terdaftar di Midtrans (seperti dummy seed)
                }
            }
        }

        return view('pages.admin.transactions.index', compact('transactions'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['details.product', 'user', 'statusLogs']);

        $itemsSubtotal = (int) $transaction->details->sum('subtotal');
        $storedSubtotal = $transaction->subtotal_items !== null ? (int) $transaction->subtotal_items : $itemsSubtotal;
        $shippingCost = (int) ($transaction->shipping_cost ?? 0);
        $discount = (int) ($transaction->discount ?? 0);
        $serviceFee = (int) ($transaction->service_fee ?? 0);
        $grandTotal = (int) ($transaction->grand_total ?? $transaction->gross_amount ?? 0);
        $computedTotal = $storedSubtotal + $shippingCost + $serviceFee - $discount;
        $isMismatch = $computedTotal !== $grandTotal;

        $paymentMeta = $transaction->payment_metadata ?? [];
        $gatewayId = $transaction->payment_gateway_transaction_id
            ?: ($paymentMeta['transaction_id'] ?? $paymentMeta['sync_transaction_id'] ?? null);

        $adminIds = $transaction->statusLogs
            ->pluck('actor')
            ->filter(fn ($actor) => is_string($actor) && str_starts_with($actor, 'admin:'))
            ->map(fn ($actor) => (int) substr($actor, strlen('admin:')))
            ->filter()
            ->unique()
            ->values();
        $adminNames = $adminIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $adminIds)->pluck('name', 'id')
            : collect();

        return view('pages.admin.transactions.show', compact(
            'transaction',
            'itemsSubtotal',
            'storedSubtotal',
            'shippingCost',
            'discount',
            'serviceFee',
            'grandTotal',
            'computedTotal',
            'isMismatch',
            'gatewayId',
            'adminNames'
        ));
    }

    public function updateShipping(Request $request, Transaction $transaction)
    {
        $data = $request->validate([
            'shipping_status' => ['required', Rule::in(array_keys(Transaction::SHIPPING_STATUSES))],
            'shipping_resi' => ['nullable', 'string', 'max:100'],
        ]);

        if (! $transaction->isPaid() && $data['shipping_status'] !== Transaction::SHIPPING_DIBATALKAN) {
            return back()->withErrors([
                'shipping_status' => 'Status pengiriman hanya bisa diubah setelah pembayaran berhasil (settlement).',
            ])->withInput();
        }

        $oldShipping = $transaction->shipping_status;
        $transaction->shipping_status = $data['shipping_status'];
        $transaction->shipping_resi = $data['shipping_resi'] ?: null;

        if ($data['shipping_status'] === Transaction::SHIPPING_DIKIRIM && ! $transaction->shipped_at) {
            $transaction->shipped_at = now();
        }
        if ($data['shipping_status'] === Transaction::SHIPPING_SAMPAI) {
            $transaction->delivered_at = now();
            if (! $transaction->shipped_at) {
                $transaction->shipped_at = now();
            }
        }
        if (in_array($data['shipping_status'], [Transaction::SHIPPING_DIPROSES, Transaction::SHIPPING_DIKEMAS, Transaction::SHIPPING_DIBATALKAN], true)) {
            $transaction->delivered_at = null;
        }
        if (in_array($data['shipping_status'], [Transaction::SHIPPING_DIPROSES, Transaction::SHIPPING_DIKEMAS], true)) {
            $transaction->shipped_at = null;
        }

        $transaction->timestamps = false;
        $transaction->save();

        if ($oldShipping !== $transaction->shipping_status) {
            TransactionStatusLog::create([
                'transaction_id' => $transaction->id,
                'type' => 'shipping',
                'old_status' => $oldShipping,
                'new_status' => $transaction->shipping_status,
                'actor' => 'admin:'.(auth()->id() ?? 'unknown'),
                'note' => $transaction->shipping_resi ? 'Resi: '.$transaction->shipping_resi : null,
            ]);
        }

        if ($transaction->user_id) {
            $label = $transaction->shippingStatusLabel();
            $msg = 'Pesanan '.$transaction->order_id.' status pengiriman: '.$label;
            if ($transaction->shipping_resi) {
                $msg .= ' (Resi: '.$transaction->shipping_resi.')';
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

    private function applySyncedPaymentStatus(Transaction $transaction, string $verifiedStatus, array $payload): void
    {
        DB::transaction(function () use ($transaction, $verifiedStatus, $payload) {
            $locked = Transaction::with(['details.product'])->whereKey($transaction->id)->lockForUpdate()->first();
            if (! $locked) {
                return;
            }

            $oldPayment = (string) $locked->transaction_status;
            $oldShipping = $locked->shipping_status;
            $terminalFail = ['expire', 'cancel', 'failure', 'deny'];

            if ($oldPayment === 'settlement' || $oldPayment === $verifiedStatus) {
                return;
            }

            $locked->payment_gateway_transaction_id = $payload['transaction_id'] ?? $locked->payment_gateway_transaction_id;
            $locked->payment_type = $payload['payment_type'] ?? $locked->payment_type;
            $locked->payment_metadata = array_merge($locked->payment_metadata ?? [], [
                'sync_transaction_id' => $payload['transaction_id'] ?? null,
                'sync_status' => $payload['transaction_status'] ?? $verifiedStatus,
                'sync_settlement_time' => $payload['settlement_time'] ?? null,
                'sync_received_at' => now()->toIso8601String(),
            ]);

            if (in_array($verifiedStatus, ['settlement', 'capture'], true)) {
                $locked->transaction_status = 'settlement';
                $paidAt = $payload['settlement_time'] ?? $payload['transaction_time'] ?? null;
                $locked->paid_at = $locked->paid_at ?: ($paidAt ? now()->parse($paidAt) : now());
            } elseif (in_array($verifiedStatus, $terminalFail, true)) {
                if (! in_array($oldPayment, array_merge($terminalFail, ['settlement']), true)) {
                    foreach ($locked->details as $detail) {
                        if ($detail->product) {
                            $detail->product->increment('stock', $detail->quantity);
                        }
                    }
                }
                $locked->transaction_status = $verifiedStatus;
                $locked->shipping_status = Transaction::SHIPPING_DIBATALKAN;
                $locked->delivered_at = null;
            } else {
                $locked->transaction_status = $verifiedStatus;
            }

            $locked->save();

            if ($oldPayment !== $locked->transaction_status) {
                TransactionStatusLog::create([
                    'transaction_id' => $locked->id,
                    'type' => 'payment',
                    'old_status' => $oldPayment,
                    'new_status' => $locked->transaction_status,
                    'actor' => 'system',
                    'note' => 'Auto-sync Midtrans di halaman admin transaksi.',
                ]);
            }
            if ($oldShipping !== $locked->shipping_status) {
                TransactionStatusLog::create([
                    'transaction_id' => $locked->id,
                    'type' => 'shipping',
                    'old_status' => $oldShipping,
                    'new_status' => $locked->shipping_status,
                    'actor' => 'system',
                    'note' => 'Pengiriman dibatalkan karena pembayaran '.$locked->transaction_status.'.',
                ]);
            }

            $transaction->forceFill($locked->only([
                'transaction_status', 'shipping_status', 'payment_gateway_transaction_id',
                'paid_at', 'payment_metadata', 'payment_type', 'delivered_at',
            ]));
        });
    }
}
