<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __("ui.product") }}</th>
                <th>Pembeli</th>
                <th>Rating</th>
                <th>Komentar</th>
                <th>Media</th>
                <th>Balasan Admin</th>
                <th>Waktu</th>
                <th data-orderable="false">{{ __("ui.action") }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reviews as $review)
                @php
                    $imgs = is_array($review->images) ? $review->images : [];
                @endphp
                <tr>
                    <td class="adm-num adm-id" data-order="{{ $review->id }}">#{{ $review->id }}</td>
                    <td>
                        <div class="adm-text-strong">{{ $review->product->title ?? 'Product dihapus' }}</div>
                        <div class="adm-text-sm">ID: {{ $review->product_id }}</div>
                    </td>
                    <td>
                        <div class="adm-text-strong">{{ $review->user->name ?? 'User' }}</div>
                        <div class="adm-text-sm">{{ $review->user->email ?? '-' }}</div>
                    </td>
                    <td data-order="{{ $review->rating }}">
                        <div class="adm-rv-stars">
                            @for($i=1;$i<=5;$i++)
                                <i class="fas fa-star {{ $i <= $review->rating ? '' : 'off' }}"></i>
                            @endfor
                        </div>
                        <div class="adm-text-sm">{{ $review->rating }}/5</div>
                    </td>
                    <td><div class="adm-rv-comment">{{ $review->comment }}</div></td>
                    <td>
                        @if(count($imgs))
                            <div class="adm-rv-media">
                                @foreach(array_slice($imgs, 0, 3) as $img)
                                    <a href="{{ asset('storage/reviews/' . $img) }}" class="js-rv-preview" data-src="{{ asset('storage/reviews/' . $img) }}"><img src="{{ asset('storage/reviews/' . $img) }}" alt="media"></a>
                                @endforeach
                                @if(count($imgs) > 3)
                                    <span class="adm-text-sm align-self-center">+{{ count($imgs)-3 }}</span>
                                @endif
                            </div>
                        @else
                            <span class="adm-text-sm">-</span>
                        @endif
                    </td>
                    <td>
                        @if($review->admin_reply)
                            <div class="adm-rv-reply">
                                <div>{{ $review->admin_reply }}</div>
                                <div class="adm-rv-reply__meta">{{ optional($review->replied_at)->format('d M Y, H:i') }}</div>
                            </div>
                        @else
                            <span class="adm-rv-reply--empty">Belum dibalas</span>
                        @endif
                    </td>
                    <td class="adm-nowrap adm-text-sm" data-order="{{ optional($review->created_at)->timestamp ?? 0 }}">{{ optional($review->created_at)->format('d M Y, H:i') ?? '-' }}</td>
                    <td class="adm-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary js-reply-review"
                            data-id="{{ $review->id }}"
                            data-reply="{{ e($review->admin_reply ?? '') }}"
                            data-customer="{{ e($review->user->name ?? 'User') }}"
                            data-product="{{ e($review->product->title ?? 'Product') }}">
                            <i class="fas fa-reply"></i> {{ $review->admin_reply ? 'Edit Balasan' : 'Balas' }}
                        </button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="adm-empty"><i class="fas fa-inbox"></i><strong>{{ __('ui.no_reviews_found') }}</strong><p>{{ app()->getLocale()==='en' ? 'Try changing filter or keyword.' : 'Coba ubah filter atau kata kunci.' }}</p></div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap:10px;">
    <div class="small text-muted">
        {{ __('ui.showing_entries', ['from' => $reviews->firstItem() ?? 0, 'to' => $reviews->lastItem() ?? 0, 'total' => $reviews->total()]) }}
    </div>
    @if($reviews->hasPages())
        <div>{{ $reviews->links() }}</div>
    @endif
</div>
