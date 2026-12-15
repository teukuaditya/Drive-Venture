<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __("ui.user") }}</th>
                <th>{{ __("ui.product") }}</th>
                <th>{{ __("ui.size") }}</th>
                <th>Qty</th>
                <th>{{ __("ui.subtotal") }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($carts as $cart)
                @php
                    $user = $cart->user ?? null;
                    $product = $cart->product ?? null;
                    $pImg = $product ? (is_array($product->image) ? ($product->image[0] ?? null) : $product->image) : null;
                    $price = (float) ($product->price ?? 0);
                    $qty = (int) ($cart->quantity ?? 0);
                    $subtotal = $price * $qty;
                    $nameParts = preg_split('/\s+/', trim($user->name ?? 'U'));
                    $initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
                @endphp
                <tr>
                    <td class="adm-num adm-id">#{{ $cart->id }}</td>
                    <td>
                        <div class="adm-user-cell">
                            <span class="adm-avatar">{{ $user ? $initials : '?' }}</span>
                            <div>
                                <div class="adm-user-cell__name">{{ $user->name ?? ('User #' . $cart->user_id) }}</div>
                                <div class="adm-user-cell__sub">{{ $user->email ?? ('ID #' . $cart->user_id) }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="adm-product-cell">
                            @if ($pImg)
                                <div class="img-skel" style="width:46px;height:46px;border-radius:10px;overflow:hidden;flex-shrink:0;">
                                    <img src="{{ asset('storage/products/' . $pImg) }}" alt="{{ $product->title ?? 'Product' }}" class="adm-thumb img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                                </div>
                            @else
                                <span class="adm-thumb-empty"><i class="fas fa-box"></i></span>
                            @endif
                            <div>
                                <div class="adm-text-strong">{{ $product->title ?? ('Product #' . $cart->product_id) }}</div>
                                <div class="adm-text-sm adm-num">Rp {{ number_format($price, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($cart->size)
                            <span class="adm-badge adm-badge--gray adm-badge--no-dot">{{ $cart->size }}</span>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                    </td>
                    <td class="adm-num">{{ $qty }}</td>
                    <td class="adm-num adm-nowrap adm-text-strong">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="adm-empty">
                            <i class="fas fa-inbox"></i>
                            <strong>{{ __('ui.no_carts_found') }}</strong>
                            <p>Coba ubah kata kunci pencarian.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap:10px;">
    <div class="small text-muted">
        {{ __('ui.showing_entries', ['from' => $carts->firstItem() ?? 0, 'to' => $carts->lastItem() ?? 0, 'total' => $carts->total()]) }}
    </div>
    @if($carts->hasPages())
        <div>{{ $carts->links() }}</div>
    @endif
</div>
