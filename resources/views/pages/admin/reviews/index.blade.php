@extends('layouts.admin')

@section('title', 'DRVN | Reviews')

@push('styles')
<style>
    .adm-rv-stars { color:#f59e0b; font-size:.85rem; letter-spacing:1px; white-space:nowrap; }
    .adm-rv-stars .off { color:#d1d5db; }
    .adm-rv-comment { max-width: 320px; white-space: normal; font-size: .8rem; color:#475569; line-height:1.45; }
    .adm-rv-media { display:flex; gap:6px; flex-wrap:wrap; }
    .adm-rv-media img { width:44px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0; }
    .adm-rv-reply { max-width: 260px; white-space: normal; font-size: .78rem; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; line-height:1.45; }
    .adm-rv-reply__meta { font-size:.7rem; color:#64748b; margin-top:4px; }
    .adm-rv-reply--empty { color:#94a3b8; font-size:.78rem; font-style:italic; }
    body.adm-dark .adm-rv-comment { color:#cbd5e1; }
    body.adm-dark .adm-rv-reply { background:#1e293b; border-color:#334155; color:#e2e8f0; }
    body.adm-dark .adm-rv-reply__meta { color:#94a3b8; }
    body.adm-dark .adm-rv-media img { border-color:#334155; }
</style>
@endpush

@section('content')
<div class="mb-4">
    <div class="adm-page-header">
        <div>
            <h1 class="adm-page-header__title">Reviews</h1>
            <p class="adm-page-header__subtitle">Kelola ulasan pembeli dan balasan admin.</p>
        </div>
    </div>
</div>

<div class="adm-table-card">
    <div class="adm-table-card__header">
        <div class="adm-table-card__title">
            <div class="adm-table-card__title-icon"><i class="fas fa-star"></i></div>
            <div>
                <div>Daftar Ulasan</div>
                <div class="adm-table-card__subtitle">{{ $reviews->count() }} ulasan</div>
            </div>
        </div>
    </div>
    <div class="adm-table-card__body">
        <div class="table-responsive">
            <table class="table adm-table" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produk</th>
                        <th>Pembeli</th>
                        <th>Rating</th>
                        <th>Komentar</th>
                        <th>Media</th>
                        <th>Balasan Admin</th>
                        <th>Waktu</th>
                        <th data-orderable="false">Aksi</th>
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
                                <div class="adm-text-strong">{{ $review->product->title ?? 'Produk dihapus' }}</div>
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
                                            <a href="{{ asset('storage/reviews/' . $img) }}" target="_blank"><img src="{{ asset('storage/reviews/' . $img) }}" alt="media"></a>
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
                                    data-product="{{ e($review->product->title ?? 'Produk') }}">
                                    <i class="fas fa-reply"></i> {{ $review->admin_reply ? 'Edit Balasan' : 'Balas' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada ulasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Reply Modal --}}
<div class="modal fade" id="reviewReplyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;">
            <div class="modal-header">
                <h5 class="modal-title">Balas Ulasan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <form id="reviewReplyForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-2" style="font-size:.82rem;color:#64748b;">
                        <div><strong>Produk:</strong> <span id="replyProduct"></span></div>
                        <div><strong>Pembeli:</strong> <span id="replyCustomer"></span></div>
                    </div>
                    <label class="font-weight-600" style="font-size:.82rem;">Balasan Admin</label>
                    <textarea name="admin_reply" id="replyText" class="form-control" rows="4" maxlength="1000" placeholder="Tulis balasan untuk ulasan ini..."></textarea>
                    <div style="font-size:.72rem;color:#94a3b8;margin-top:4px;">Kosongkan dan simpan untuk menghapus balasan.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Balasan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    var modal = $('#reviewReplyModal');
    var form = $('#reviewReplyForm');
    var actionTpl = @json(route('admin.reviews.reply', ['review' => '__ID__']));

    $('.js-reply-review').on('click', function () {
        var btn = $(this);
        form.attr('action', actionTpl.replace('__ID__', btn.data('id')));
        $('#replyText').val(btn.data('reply') || '');
        $('#replyCustomer').text(btn.data('customer') || '-');
        $('#replyProduct').text(btn.data('product') || '-');
        modal.modal('show');
    });
});
</script>
@endpush
