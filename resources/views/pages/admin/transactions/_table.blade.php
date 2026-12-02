<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Order</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Kurir</th>
                <th>Payment</th>
                <th>Waktu</th>
                <th>Status Bayar</th>
                <th>Status Pengiriman</th>
                <th data-orderable="false" data-searchable="false">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                @php
                    $status = strtolower($transaction->transaction_status ?? '');
                    $statusClass = match (true) {
                        in_array($status, ['settlement', 'capture', 'paid', 'completed', 'success']) => 'adm-badge--success',
                        $status === 'pending' => 'adm-badge--warning',
                        in_array($status, ['expire', 'cancel', 'cancelled', 'failure', 'deny', 'denied']) => 'adm-badge--danger',
                        default => 'adm-badge--gray',
                    };
                    $shipStatus = $transaction->shipping_status;
                    $shipLabel = $transaction->shippingStatusLabel();
                    $shipClass = match ($shipStatus) {
                        'diproses' => 'adm-badge--info',
                        'dikemas' => 'adm-badge--warning',
                        'dikirim' => 'adm-badge--primary',
                        'sampai' => 'adm-badge--success',
                        'dibatalkan' => 'adm-badge--danger',
                        default => $transaction->isPaid() ? 'adm-badge--info' : 'adm-badge--gray',
                    };
                @endphp
                <tr>
                    <td class="adm-num adm-id" data-order="{{ $transaction->id }}">#{{ $transaction->id }}</td>
                    <td>
                        <div class="adm-text-strong adm-num">{{ $transaction->order_id ?? '—' }}</div>
                        <div class="adm-text-sm">Invoice / Order</div>
                    </td>
                    <td>
                        <div class="adm-text-strong">{{ $transaction->customer_name ?? '—' }}</div>
                    </td>
                    <td class="adm-num adm-nowrap">Rp {{ number_format((float) ($transaction->gross_amount ?? 0), 0, ',', '.') }}</td>
                    <td>
                        @if($transaction->courier || $transaction->courier_service)
                            <div class="adm-text-strong">{{ strtoupper($transaction->courier ?? '-') }}</div>
                            <div class="adm-text-sm">{{ $transaction->courier_service ?? '—' }}</div>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($transaction->payment_type)
                            <span class="adm-badge adm-badge--info adm-badge--no-dot">{{ strtoupper(str_replace('_', ' ', $transaction->payment_type)) }}</span>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                    </td>
                    <td class="adm-nowrap adm-text-sm">{{ $transaction->transaction_time ?? '—' }}</td>
                    <td>
                        <span class="adm-badge {{ $statusClass }}">{{ ucfirst($status ?: 'unknown') }}</span>
                    </td>
                    <td class="js-shipping-cell">
                        <span class="adm-badge {{ $shipClass }}">{{ $shipLabel }}</span>
                        @if($transaction->shipping_resi)
                            <div class="adm-text-sm" style="margin-top:4px;">Resi: <span class="adm-num">{{ $transaction->shipping_resi }}</span></div>
                        @endif
                    </td>
                    <td class="adm-nowrap">
                        <div class="d-flex align-items-center" style="gap:6px;">
                            <a href="{{ route('admin.transactions.show', $transaction) }}" class="btn btn-sm btn-outline-primary" title="Lihat detail transaksi">
                                <i class="fas fa-eye"></i> Lihat
                            </a>
                            @php
                                $canUpdateShipping = $transaction->isPaid() || $transaction->shipping_status === 'dibatalkan';
                                $updateReason = $transaction->isPaid()
                                    ? 'Update status pengiriman'
                                    : 'Aktif setelah pembayaran settlement. Gunakan halaman detail untuk pembatalan.';
                            @endphp
                            <span class="d-inline-block" @if(!$canUpdateShipping) tabindex="0" data-toggle="tooltip" title="{{ $updateReason }}" @endif>
                                <button type="button"
                                    class="btn btn-sm btn-outline-dark js-update-shipping"
                                    data-id="{{ $transaction->id }}"
                                    data-order="{{ $transaction->order_id }}"
                                    data-status="{{ $transaction->shipping_status ?? ($transaction->isPaid() ? 'diproses' : '') }}"
                                    data-resi="{{ $transaction->shipping_resi ?? '' }}"
                                    data-paid="{{ $transaction->isPaid() ? '1' : '0' }}"
                                    data-update-url="{{ route('admin.transactions.shipping.update', $transaction) }}"
                                    {{ !$canUpdateShipping ? 'disabled style=pointer-events:none;' : '' }}
                                    @if($canUpdateShipping) title="{{ $updateReason }}" @endif>
                                    <i class="fas fa-shipping-fast"></i> Update
                                </button>
                            </span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">
                        <div class="adm-empty">
                            <i class="fas fa-inbox"></i>
                            <strong>Belum ada data</strong>
                            <p>Data transaksi akan tampil di sini begitu tersedia.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($transactions->hasPages())
    <div class="p-3 border-top d-flex justify-content-end">
        {{ $transactions->links() }}
    </div>
@endif
