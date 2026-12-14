<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __("ui.product") }}</th>
                <th>{{ __("ui.category") }}</th>
                <th>{{ __("ui.price") }}</th>
                <th>{{ __("ui.size") }}</th>
                <th>{{ __("ui.stock") }}</th>
                <th>{{ __('ui.weight') }}</th>
                <th style="width:110px;">{{ __("ui.actions") }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                @php
                    $img = is_array($product->image) ? ($product->image[0] ?? null) : $product->image;
                    $stock = (int) ($product->stock ?? 0);
                    $stockClass = $stock <= 0 ? 'adm-badge--danger' : ($stock <= 10 ? 'adm-badge--warning' : 'adm-badge--success');
                    $stockLabel = $stock <= 0 ? __('ui.out_of_stock_short') : $stock . ' ' . __('ui.pieces');
                @endphp
                <tr>
                    <td class="adm-num adm-id">#{{ $product->id }}</td>
                    <td>
                        <div class="adm-product-cell">
                            @if ($img)
                                <div class="img-skel" style="width:46px;height:46px;border-radius:10px;overflow:hidden;flex-shrink:0;">
                                    <img src="{{ asset('storage/products/' . $img) }}" alt="{{ $product->title }}" class="adm-thumb img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                                </div>
                            @else
                                <span class="adm-thumb-empty"><i class="fas fa-image"></i></span>
                            @endif
                            <div>
                                <div class="adm-text-strong">{{ $product->title }}</div>
                                <div class="adm-text-sm">{{ $product->brand ?? '—' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="adm-badge adm-badge--primary adm-badge--no-dot">{{ optional($product->category)->category_name ?? '—' }}</span>
                    </td>
                    <td class="adm-num adm-nowrap">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                    <td>
                        @if (($product->category?->size_type ?? 'letter') === 'none')
                            <span class="adm-badge adm-badge--secondary adm-badge--no-dot">{{ __('ui.size_none') }}</span>
                        @elseif (!empty($product->size) && is_array($product->size))
                            <div class="d-flex flex-wrap" style="gap:4px;">
                                @foreach ($product->size as $size)
                                    <span class="adm-badge adm-badge--gray adm-badge--no-dot">{{ $size }}</span>
                                @endforeach
                            </div>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                    </td>
                    <td><span class="adm-badge {{ $stockClass }} adm-badge--no-dot adm-num">{{ $stockLabel }}</span></td>
                    <td class="adm-num adm-nowrap">{{ number_format((float) ($product->weight ?? 0), 0, ',', '.') }} g</td>
                    <td>
                        <div class="dropdown adm-action-dropdown">
                            <button class="btn btn-adm-action dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-ellipsis-h"></i> {{ __('ui.actions') }}
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item text-warning" data-toggle="modal"
                                    data-target="#productModal" data-id="{{ $product->id }}"
                                    data-category_id="{{ $product->category_id }}"
                                    data-brand="{{ $product->brand }}" data-title="{{ $product->title }}"
                                    data-description="{{ $product->description }}"
                                    data-price="{{ $product->price }}"
                                    data-size="{{ is_array($product->size) ? implode(',', $product->size) : ($product->size ?? '') }}"
                                    data-size_stocks='@json($product->sizeStockRows())'
                                    data-stock="{{ $product->stock }}"
                                    data-weight="{{ $product->weight }}"
                                    data-image="{{ is_array($product->image) ? implode(',', $product->image) : $product->image }}">
                                    <i class="fas fa-pen"></i> {{ __('ui.edit') }}
                                </a>
                                <form action="{{ route('admin.products.destroy', $product->id) }}"
                                    method="POST" class="m-0"
                                    data-confirm="{{ app()->getLocale()==='en' ? 'Are you sure you want to delete this product?' : 'Apakah Anda yakin ingin menghapus produk ini?' }}" data-confirm-title="{{ __('ui.delete') }} {{ __('ui.product') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger w-100 text-left border-0 bg-transparent">
                                        <i class="fas fa-trash-alt"></i> {{ __('ui.delete') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="adm-empty">
                            <i class="fas fa-inbox"></i>
                            <strong>{{ __('ui.no_products_found') }}</strong>
                            <p>{{ __('ui.try_change_filter') }}</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap:10px;">
    <div class="small text-muted">
        {{ __('ui.showing_entries', ['from' => $products->firstItem() ?? 0, 'to' => $products->lastItem() ?? 0, 'total' => $products->total()]) }}
    </div>
    @if($products->hasPages())
        <div>{{ $products->links() }}</div>
    @endif
</div>
