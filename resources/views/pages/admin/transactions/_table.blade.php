<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __("ui.order") }}</th>
                <th>{{ __("ui.customer") }}</th>
                <th>{{ __("ui.total") }}</th>
                <th>Kurir</th>
                <th>Payment</th>
                <th>Waktu</th>
                <th>Status Bayar</th>
                <th>Status Pengiriman</th>
                <th data-orderable="false" data-searchable="false">{{ __("ui.action") }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                @php
                    $statusClass = 'adm-badge--' . $transaction->paymentStatusTone();
                    $shipClass = 'adm-badge--' . $transaction->shippingStatusTone();
                    $shipLabel = $transaction->shippingStatusLabel();
                @endphp
                <tr>
                    <td class="adm-num adm-id" data-order="{{ $transaction->id }}">#{{ $transaction->id }}</td>
                    <td class="adm-nowrap">
                        <div class="adm-text-strong adm-num">{{ $transaction->order_id ?? '—' }}</div>
                        <div class="adm-text-sm">{{ app()->getLocale()==='en' ? 'Invoice / Order' : 'Faktur / Pesanan' }}</div>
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
                        <span class="adm-badge {{ $statusClass }}">{{ $transaction->paymentStatusLabel() }}</span>
                    </td>
                    <td class="js-shipping-cell">
                        <span class="adm-badge {{ $shipClass }}">{{ $shipLabel }}</span>
                        @if($transaction->shipping_resi)
                            <div class="adm-text-sm" style="margin-top:4px;">Resi: <span class="adm-num">{{ $transaction->shipping_resi }}</span></div>
                        @endif
                    </td>
                    <td style="width:1%; white-space:nowrap;">
                        <div class="d-inline-flex align-items-center" style="gap:4px; flex-wrap:nowrap; white-space:nowrap;">
                            <a href="{{ route('admin.transactions.show', $transaction) }}" class="btn btn-sm btn-outline-primary px-2" title="{{ app()->getLocale()==='en' ? 'View transaction detail' : 'Lihat detail transaksi' }}"  style="white-space:nowrap;">
                                <i class="fas fa-eye"></i> {{ __('ui.detail') }}
                            </a>
                            @php
                                $canUpdateShipping = $transaction->isPaid() || $transaction->shipping_status === 'dibatalkan';
                                $updateReason = $transaction->isPaid()
                                    ? (app()->getLocale()==='en' ? 'Update shipping status' : 'Update status pengiriman')
                                    : 'Aktif setelah pembayaran settlement. Gunakan halaman detail untuk pembatalan.';
                            @endphp
                            <span class="d-inline-block" @if(!$canUpdateShipping) tabindex="0" data-toggle="tooltip" title="{{ $updateReason }}" @endif>
                                <button type="button"
                                    class="btn btn-sm btn-outline-dark js-update-shipping px-2"
                                    data-id="{{ $transaction->id }}"
                                    data-order="{{ $transaction->order_id }}"
                                    data-status="{{ $transaction->shipping_status ?? ($transaction->isPaid() ? 'diproses' : '') }}"
                                    data-resi="{{ $transaction->shipping_resi ?? '' }}"
                                    data-paid="{{ $transaction->isPaid() ? '1' : '0' }}"
                                    data-update-url="{{ route('admin.transactions.shipping.update', $transaction) }}"
                                    {{ !$canUpdateShipping ? 'disabled style=pointer-events:none;' : '' }}
                                    @if($canUpdateShipping) title="{{ $updateReason }}" @endif style="white-space:nowrap;">
                                    <i class="fas fa-shipping-fast"></i> {{ __('ui.update') }}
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
                            <strong>{{ __('ui.no_transactions_found') }}</strong>
                            <p>Coba ubah filter atau kata kunci pencarian Anda.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap:10px;">
    <div class="small text-muted">
        {{ __('ui.showing_entries', ['from' => $transactions->firstItem() ?? 0, 'to' => $transactions->lastItem() ?? 0, 'total' => $transactions->total()]) }}
    </div>
    @if($transactions->hasPages())
        <div>{{ $transactions->links() }}</div>
    @endif
</div>
