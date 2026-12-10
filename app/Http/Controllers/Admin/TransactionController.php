<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Http\Requests\UpdateTransactionShippingRequest;
use App\Models\AppNotification;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $query = Transaction::with('user')->latest('created_at');

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('payment_gateway_transaction_id', 'like', "%{$search}%");
            });
        }

        $paymentStatus = trim((string) $request->input('payment_status', ''));
        if ($paymentStatus !== '') {
            $query->where('transaction_status', $paymentStatus);
        }

        $shippingStatus = trim((string) $request->input('shipping_status', ''));
        if ($shippingStatus !== '') {
            $query->where('shipping_status', $shippingStatus);
        }

        $transactions = $query->paginate(20)->withQueryString();
        $filters = [
            'q' => $search,
            'payment_status' => $paymentStatus,
            'shipping_status' => $shippingStatus,
        ];
        $paymentStatuses = Transaction::query()
            ->whereNotNull('transaction_status')
            ->where('transaction_status', '!=', '')
            ->distinct()
            ->orderBy('transaction_status')
            ->pluck('transaction_status')
            ->values();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.admin.transactions._table', compact('transactions'))->render(),
                'total' => $transactions->total(),
            ]);
        }

        return view('pages.admin.transactions.index', compact('transactions', 'filters', 'paymentStatuses'));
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

    public function updateShipping(UpdateTransactionShippingRequest $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);
        $data = $request->validated();

        if (! $transaction->isPaid() && $data['shipping_status'] !== Transaction::SHIPPING_DIBATALKAN) {
            return back()->withErrors([
                'shipping_status' => 'Status pengiriman hanya bisa diubah setelah pembayaran berhasil (settlement).',
            ])->withInput();
        }

        $oldShipping = $transaction->shipping_status;
        $transaction->applyShippingStatus($data['shipping_status'], $data['shipping_resi'] ?? null);

        $transaction->timestamps = false;
        $transaction->save();

        if ($oldShipping !== $transaction->shipping_status) {
            $transaction->logStatus(
                'shipping',
                $oldShipping,
                $transaction->shipping_status,
                'admin:'.(auth()->id() ?? 'unknown'),
                $transaction->shipping_resi ? 'Resi: '.$transaction->shipping_resi : null
            );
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
                'url' => route('user.order.index', [], false),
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

    public function updateRefund(Request $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);
        $data = $request->validate([
            'refund_status' => 'required|in:none,requested,approved,rejected,refunded',
        ]);

        $from = (string) ($transaction->refund_status ?? 'none');
        $to = $data['refund_status'];
        $allowed = [
            'none' => ['requested'],
            'requested' => ['approved', 'rejected', 'none'],
            'approved' => ['refunded', 'rejected'],
            'rejected' => ['requested', 'none'],
            'refunded' => [],
        ];
        if ($from !== $to) {
            if (! in_array($to, $allowed[$from] ?? [], true)) {
                return back()->withErrors(['refund_status' => "Transisi refund dari '{$from}' ke '{$to}' tidak diizinkan."])->withInput();
            }
        }

        $transaction->refund_status = $to;
        $transaction->refund_processed_at = in_array($to, ['approved', 'rejected', 'refunded'], true) ? now() : $transaction->refund_processed_at;
        $transaction->save();

        if ($transaction->user_id) {
            $labels = [
                'none' => 'Tidak ada',
                'requested' => 'Diminta',
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                'refunded' => 'Dana dikembalikan',
            ];
            $statusLabel = $labels[$to] ?? $to;
            AppNotification::create([
                'user_id' => $transaction->user_id,
                'target_role' => 'user',
                'type' => 'refund_status',
                'title' => 'Update Refund',
                'message' => 'Pesanan '.$transaction->order_id.' status refund: '.$statusLabel.'.',
                'url' => route('user.order.index', [], false),
                'data' => ['transaction_id' => $transaction->id, 'refund_status' => $to],
            ]);

            try {
                $transaction->loadMissing('user');
                $email = $transaction->user?->email;
                if ($email) {
                    \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\OrderStatusMail($transaction, 'Status refund: '.$statusLabel.'.'));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Refund status email failed', ['order_id' => $transaction->order_id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('success', 'Status refund berhasil diperbarui.');
    }
}
