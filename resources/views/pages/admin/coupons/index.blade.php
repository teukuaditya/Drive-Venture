@extends('layouts.admin')
@section('admin_title', 'Kelola Kupon')
@section('content')
<div class="container-fluid">
    <div class="adm-page-header">
        <div>
            <div class="adm-page-header__eyebrow"><i class="fas fa-ticket-alt"></i> Marketing</div>
            <h1 class="adm-page-header__title">Manage Coupons</h1>
            <p class="adm-page-header__sub">Buat dan kelola kode kupon diskon.</p>
        </div>
        <div class="adm-page-header__actions">
            <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#couponModal" id="addCouponBtn"><i class="fas fa-plus"></i> Add Coupon</button>
        </div>
    </div>
    <x-flash-alert />
    <div class="adm-table-card">
        <div class="adm-table-card__header">
            <h2 class="adm-table-card__title"><span class="adm-table-card__title-icon"><i class="fas fa-tags"></i></span> Coupon List</h2>
            <span class="adm-table-card__meta">{{ $coupons->total() }} coupons</span>
        </div>
        <div class="adm-table-card__body"><div class="table-responsive">
            <table class="table adm-table" width="100%">
                <thead><tr><th scope="col">Kode</th><th scope="col">Tipe</th><th scope="col">Nilai</th><th scope="col">Min Order</th><th scope="col">Pakai</th><th scope="col">Aktif</th><th scope="col" style="width:110px">Aksi</th></tr></thead>
                <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td><strong>{{ $coupon->code }}</strong></td>
                        <td>{{ $coupon->type }}</td>
                        <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : 'Rp '.number_format($coupon->value,0,',','.') }}</td>
                        <td>Rp {{ number_format($coupon->min_order,0,',','.') }}</td>
                        <td>{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                        <td>{{ $coupon->is_active ? 'Ya' : 'Tidak' }}</td>
                        <td>
                            <div class="dropdown adm-action-dropdown">
                                <button class="btn btn-adm-action dropdown-toggle" type="button" data-toggle="dropdown"><i class="fas fa-ellipsis-h"></i> Actions</button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item text-warning edit-coupon" href="#" data-id="{{ $coupon->id }}" data-code="{{ $coupon->code }}" data-type="{{ $coupon->type }}" data-value="{{ $coupon->value }}" data-min_order="{{ $coupon->min_order }}" data-max_discount="{{ $coupon->max_discount }}" data-max_uses="{{ $coupon->max_uses }}" data-starts_at="{{ optional($coupon->starts_at)->format('Y-m-d\TH:i') }}" data-ends_at="{{ optional($coupon->ends_at)->format('Y-m-d\TH:i') }}" data-active="{{ $coupon->is_active ? 1 : 0 }}"><i class="fas fa-pen"></i> Edit</a>
                                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="m-0" data-confirm="Hapus kupon ini?" data-confirm-title="Hapus Kupon">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger w-100 text-left border-0 bg-transparent"><i class="fas fa-trash-alt"></i> Delete</button></form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="adm-empty"><i class="fas fa-inbox"></i><strong>Belum ada kupon</strong><p>Buat kupon untuk promosi.</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
        @if($coupons->hasPages())<div class="p-3">{{ $coupons->links() }}</div>@endif
    </div>
</div>

<div class="modal fade" id="couponModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content" style="border:0;border-radius:16px;overflow:hidden;">
<form id="couponForm" method="POST" action="{{ route('admin.coupons.store') }}">@csrf <input type="hidden" name="_method" id="couponMethod" value="POST">
<div class="modal-header" style="padding:16px 20px;border-bottom:1px solid #EEF2F7;background:#FCFDFF;"><div><p style="margin:0;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#64748B;font-weight:700;">Coupon</p><h5 class="modal-title" id="couponModalTitle" style="margin-top:4px;font-weight:700;">Add Coupon</h5></div><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
<div class="modal-body" style="padding:20px;">
<div class="row"><div class="col-md-6 form-group"><label for="coupon_code">Kode</label><input class="form-control" name="code" id="coupon_code" required></div>
<div class="col-md-3 form-group"><label for="coupon_type">Tipe</label><select class="form-control" name="type" id="coupon_type"><option value="fixed">fixed</option><option value="percent">percent</option></select></div>
<div class="col-md-3 form-group"><label for="coupon_value">Nilai</label><input class="form-control" type="number" min="1" name="value" id="coupon_value" required></div></div>
<div class="row"><div class="col-md-4 form-group"><label for="coupon_min_order">Min Order</label><input class="form-control" type="number" min="0" name="min_order" id="coupon_min_order" value="0"></div>
<div class="col-md-4 form-group"><label for="coupon_max_discount">Max Diskon</label><input class="form-control" type="number" min="0" name="max_discount" id="coupon_max_discount"></div>
<div class="col-md-4 form-group"><label for="coupon_max_uses">Max Pakai</label><input class="form-control" type="number" min="1" name="max_uses" id="coupon_max_uses"></div></div>
<div class="row"><div class="col-md-5 form-group"><label for="coupon_starts_at">Mulai</label><input class="form-control" type="datetime-local" name="starts_at" id="coupon_starts_at"></div>
<div class="col-md-5 form-group"><label for="coupon_ends_at">Selesai</label><input class="form-control" type="datetime-local" name="ends_at" id="coupon_ends_at"></div>
<div class="col-md-2 form-group"><label for="coupon_is_active">Aktif</label><select class="form-control" name="is_active" id="coupon_is_active"><option value="1">Ya</option><option value="0">Tidak</option></select></div></div>
</div>
<div class="modal-footer" style="padding:14px 20px;border-top:1px solid #EEF2F7;background:#FCFDFF;"><button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">Batal</button><button type="submit" class="btn adm-modal-btn-save">Simpan</button></div>
</form></div></div></div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  var form=document.getElementById('couponForm'), method=document.getElementById('couponMethod'), title=document.getElementById('couponModalTitle');
  document.getElementById('addCouponBtn').addEventListener('click', function(){
    form.action='{{ route('admin.coupons.store') }}'; method.value='POST'; title.textContent='Add Coupon'; form.reset(); document.getElementById('coupon_is_active').value='1';
  });
  document.querySelectorAll('.edit-coupon').forEach(function(btn){
    btn.addEventListener('click', function(e){ e.preventDefault();
      form.action='{{ url('admin/coupons') }}/'+btn.dataset.id; method.value='PUT'; title.textContent='Edit Coupon';
      document.getElementById('coupon_code').value=btn.dataset.code||'';
      document.getElementById('coupon_type').value=btn.dataset.type||'fixed';
      document.getElementById('coupon_value').value=btn.dataset.value||'';
      document.getElementById('coupon_min_order').value=btn.dataset.minOrder||btn.dataset.min_order||0;
      document.getElementById('coupon_max_discount').value=btn.dataset.maxDiscount||btn.dataset.max_discount||'';
      document.getElementById('coupon_max_uses').value=btn.dataset.maxUses||btn.dataset.max_uses||'';
      document.getElementById('coupon_starts_at').value=btn.dataset.startsAt||btn.dataset.starts_at||'';
      document.getElementById('coupon_ends_at').value=btn.dataset.endsAt||btn.dataset.ends_at||'';
      document.getElementById('coupon_is_active').value=btn.dataset.active||'1';
      $('#couponModal').modal('show');
    });
  });
});
</script>
@endpush
