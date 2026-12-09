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
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
            <div class="font-weight-bold mb-1">Gagal menyimpan kupon:</div>
            <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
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

<div class="modal fade" id="couponModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border:0;border-radius:16px;overflow:visible;">
            <form id="couponForm" method="POST" action="{{ route('admin.coupons.store') }}">
                @csrf
                <input type="hidden" name="_method" id="couponMethod" value="POST">
                <input type="hidden" name="coupon_id" id="coupon_id" value="">
                <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid #EEF2F7;background:#FCFDFF;border-radius:16px 16px 0 0;">
                    <div>
                        <p style="margin:0;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#64748B;font-weight:700;">Coupon</p>
                        <h5 class="modal-title" id="couponModalTitle" style="margin-top:4px;font-weight:700;">Add Coupon</h5>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="opacity:.6;font-size:28px;line-height:1;padding:0;margin:-4px 0 0;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="padding:24px 28px;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_code" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Kode Kupon</label>
                                <input class="form-control" name="code" id="coupon_code" required placeholder="Contoh: HEMAT10" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Gunakan huruf/angka tanpa spasi. Otomatis disimpan sebagai huruf besar.</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_type" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Tipe Diskon</label>
                                <select class="form-control" name="type" id="coupon_type" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                    <option value="fixed">Nominal (Rp)</option>
                                    <option value="percent">Persen (%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_value" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Nilai Diskon</label>
                                <input class="form-control" type="number" min="1" name="value" id="coupon_value" required placeholder="Contoh: 10000" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Nominal: isi 10000. Persen: isi 10 (maks 100).</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_min_order" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Minimal Belanja</label>
                                <input class="form-control" type="number" min="0" name="min_order" id="coupon_min_order" value="0" placeholder="Contoh: 50000" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Isi 0 jika tidak ada minimum.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_max_discount" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Maks. Potongan <span style="color:#64748B;font-weight:500;">(Opsional)</span></label>
                                <input class="form-control" type="number" min="0" name="max_discount" id="coupon_max_discount" placeholder="Contoh: 20000" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Berguna untuk kupon persen agar potongan tidak terlalu besar.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_max_uses" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Batas Pemakaian <span style="color:#64748B;font-weight:500;">(Opsional)</span></label>
                                <input class="form-control" type="number" min="1" name="max_uses" id="coupon_max_uses" placeholder="Contoh: 100" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Biarkan kosong jika kupon bisa dipakai tanpa batas.</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="coupon_starts_at" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Mulai Berlaku <span style="color:#64748B;font-weight:500;">(Opsional)</span></label>
                                <div class="adm-date-field">
                                    <input class="form-control adm-date-input" type="text" name="starts_at" id="coupon_starts_at" placeholder="Pilih tanggal & waktu mulai" autocomplete="off" style="height:48px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 72px 10px 14px;box-shadow:none;background:#fff;">
                                    <button type="button" class="adm-date-clear" data-clear-picker="starts" aria-label="Hapus tanggal mulai" title="Hapus"><i class="fas fa-times"></i></button>
                                    <span class="adm-date-field__icon"><i class="far fa-calendar-alt"></i></span>
                                </div>
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Biarkan kosong jika langsung aktif.</div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="coupon_ends_at" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Berakhir <span style="color:#64748B;font-weight:500;">(Opsional)</span></label>
                                <div class="adm-date-field">
                                    <input class="form-control adm-date-input" type="text" name="ends_at" id="coupon_ends_at" placeholder="Pilih tanggal & waktu berakhir" autocomplete="off" style="height:48px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 72px 10px 14px;box-shadow:none;background:#fff;">
                                    <button type="button" class="adm-date-clear" data-clear-picker="ends" aria-label="Hapus tanggal berakhir" title="Hapus"><i class="fas fa-times"></i></button>
                                    <span class="adm-date-field__icon"><i class="far fa-calendar-alt"></i></span>
                                </div>
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Biarkan kosong jika tidak ada batas waktu.</div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="coupon_is_active" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Status</label>
                                <select class="form-control" name="is_active" id="coupon_is_active" style="height:46px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding:18px 28px 24px;border-top:1px solid #EEF2F7;background:#FCFDFF;gap:10px;border-radius:0 0 16px 16px;">
                    <button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn adm-modal-btn-save">Save Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/airbnb.css">
<style>
  .adm-date-field{position:relative;}
  .adm-date-field__icon{position:absolute;right:14px;top:50%;transform:translateY(-50%);color:#64748B;pointer-events:none;z-index:3;font-size:14px;}
  .adm-date-clear{position:absolute;right:40px;top:50%;transform:translateY(-50%);width:24px;height:24px;border:0;border-radius:8px;background:transparent;color:#94A3B8;display:none;align-items:center;justify-content:center;z-index:4;padding:0;}
  .adm-date-clear:hover{background:#F1F5F9;color:#334155;}
  .adm-date-field.has-value .adm-date-clear{display:inline-flex;}
  .adm-date-input{cursor:pointer;background:#fff !important;}
  .adm-date-input:focus{border-color:#94A3B8 !important;box-shadow:0 0 0 3px rgba(148,163,184,.15) !important;}
  .flatpickr-calendar{border:0;border-radius:18px;box-shadow:0 20px 45px rgba(15,23,42,.16);font-family:inherit;overflow:hidden;padding:6px;}
  .flatpickr-calendar{z-index:1065;}
  .flatpickr-calendar.open{z-index:1065;}
  .flatpickr-months{padding:8px 4px 0;}
  .flatpickr-months .flatpickr-month,.flatpickr-current-month .flatpickr-monthDropdown-months,.flatpickr-current-month input.cur-year{font-weight:700;color:#0F172A;font-size:14px;}
  .flatpickr-current-month .flatpickr-monthDropdown-months{border-radius:8px;padding:2px 4px;}
  .flatpickr-weekdays{padding:8px 0 4px;}
  span.flatpickr-weekday{color:#64748B;font-weight:700;font-size:12px;}
  .flatpickr-day{border-radius:10px;color:#334155;max-width:38px;height:38px;line-height:38px;margin:2px 0;}
  .flatpickr-day.selected,.flatpickr-day.startRange,.flatpickr-day.endRange,.flatpickr-day.selected:hover,.flatpickr-day.startRange:hover,.flatpickr-day.endRange:hover{background:#2563EB;border-color:#2563EB;color:#fff;box-shadow:none;}
  .flatpickr-day.today{border-color:#93C5FD;color:#2563EB;}
  .flatpickr-day.today:hover,.flatpickr-day:hover{background:#EFF6FF;border-color:#EFF6FF;color:#1D4ED8;}
  .flatpickr-day.prevMonthDay,.flatpickr-day.nextMonthDay{color:#94A3B8;}
  .flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month{padding:10px;border-radius:10px;fill:#334155;color:#334155;}
  .flatpickr-months .flatpickr-prev-month:hover,.flatpickr-months .flatpickr-next-month:hover{background:#F1F5F9;}
  .flatpickr-time{border-top:1px solid #EEF2F7;margin-top:8px;padding-top:10px;max-height:52px;}
  .flatpickr-time input,.flatpickr-time .flatpickr-am-pm{font-weight:700;color:#0F172A;font-size:14px;border-radius:8px;}
  .flatpickr-time input:hover,.flatpickr-time .flatpickr-am-pm:hover,.flatpickr-time input:focus,.flatpickr-time .flatpickr-am-pm:focus{background:#F8FAFC;}
  .flatpickr-time .numInputWrapper span.arrowUp:after{border-bottom-color:#64748B;}
  .flatpickr-time .numInputWrapper span.arrowDown:after{border-top-color:#64748B;}
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  var form=document.getElementById('couponForm'), method=document.getElementById('couponMethod'), title=document.getElementById('couponModalTitle');
  var typeEl=document.getElementById('coupon_type'), valueEl=document.getElementById('coupon_value');
  var fpOptions = {
    locale: 'id',
    enableTime: true,
    time_24hr: true,
    minuteIncrement: 5,
    dateFormat: 'Y-m-dTH:i',
    altInput: true,
    altFormat: 'j F Y, H:i',
    allowInput: false,
    disableMobile: true,
    monthSelectorType: 'dropdown',
    prevArrow: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>',
    nextArrow: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 6 15 12 9 18"></polyline></svg>'
  };
  function syncDateFieldState(picker){
    var wrap = picker && (picker.altInput || picker.input);
    if(!wrap) return;
    var field = wrap.closest('.adm-date-field');
    if(field){ field.classList.toggle('has-value', !!picker.input.value); }
  }
  var startsPicker = flatpickr('#coupon_starts_at', Object.assign({}, fpOptions, {
    onChange: function(selectedDates){
      if(selectedDates[0]) { endsPicker.set('minDate', selectedDates[0]); } else { endsPicker.set('minDate', null); }
      syncDateFieldState(startsPicker);
    }
  }));
  var endsPicker = flatpickr('#coupon_ends_at', Object.assign({}, fpOptions, {
    onChange: function(selectedDates){
      if(selectedDates[0]) { startsPicker.set('maxDate', selectedDates[0]); } else { startsPicker.set('maxDate', null); }
      syncDateFieldState(endsPicker);
    }
  }));
  function setDateValue(picker, value){
    if(!value){ picker.clear(); syncDateFieldState(picker); return; }
    picker.setDate(value, true, 'Y-m-dTH:i');
    syncDateFieldState(picker);
  }
  function clearDateLimits(){ startsPicker.set('maxDate', null); endsPicker.set('minDate', null); }
  document.querySelectorAll('[data-clear-picker]').forEach(function(btn){
    btn.addEventListener('click', function(e){
      e.preventDefault();
      e.stopPropagation();
      if(btn.dataset.clearPicker === 'starts'){ startsPicker.clear(); endsPicker.set('minDate', null); syncDateFieldState(startsPicker); startsPicker.open(); }
      if(btn.dataset.clearPicker === 'ends'){ endsPicker.clear(); startsPicker.set('maxDate', null); syncDateFieldState(endsPicker); endsPicker.open(); }
    });
  });
  [startsPicker, endsPicker].forEach(function(p){ if(p && p.altInput){ p.altInput.classList.add('adm-date-input'); } syncDateFieldState(p); });
  function syncCouponValueUi(){
    if(typeEl.value==='percent'){ valueEl.max=100; valueEl.placeholder='Contoh: 10'; }
    else { valueEl.removeAttribute('max'); valueEl.placeholder='Contoh: 10000'; }
  }
  typeEl.addEventListener('change', syncCouponValueUi);
  syncCouponValueUi();
  document.getElementById('addCouponBtn').addEventListener('click', function(){
    form.action='{{ route('admin.coupons.store') }}'; method.value='POST'; title.textContent='Add Coupon'; form.reset(); document.getElementById('coupon_id').value=''; document.getElementById('coupon_is_active').value='1'; clearDateLimits(); startsPicker.clear(); endsPicker.clear(); syncCouponValueUi();
  });
  document.querySelectorAll('.edit-coupon').forEach(function(btn){
    btn.addEventListener('click', function(e){ e.preventDefault();
      form.action='{{ url('admin/coupons') }}/'+btn.dataset.id; method.value='PUT'; title.textContent='Edit Coupon'; document.getElementById('coupon_id').value=btn.dataset.id;
      document.getElementById('coupon_code').value=btn.dataset.code||'';
      document.getElementById('coupon_type').value=btn.dataset.type||'fixed';
      syncCouponValueUi();
      document.getElementById('coupon_value').value=btn.dataset.value||'';
      document.getElementById('coupon_min_order').value=btn.dataset.minOrder||btn.dataset.min_order||0;
      document.getElementById('coupon_max_discount').value=btn.dataset.maxDiscount||btn.dataset.max_discount||'';
      document.getElementById('coupon_max_uses').value=btn.dataset.maxUses||btn.dataset.max_uses||'';
      clearDateLimits();
      setDateValue(startsPicker, btn.dataset.startsAt||btn.dataset.starts_at||'');
      setDateValue(endsPicker, btn.dataset.endsAt||btn.dataset.ends_at||'');
      document.getElementById('coupon_is_active').value=btn.dataset.active||'1';
      $('#couponModal').modal('show');
    });
  });

  @if($errors->any() && old('code'))
    form.action='{{ old('_method') === 'PUT' ? url('admin/coupons/'.old('coupon_id')) : route('admin.coupons.store') }}';
    method.value='{{ old('_method', 'POST') }}';
    title.textContent='{{ old('_method') === 'PUT' ? 'Edit Coupon' : 'Add Coupon' }}';
    document.getElementById('coupon_code').value=@json(old('code'));
    document.getElementById('coupon_type').value=@json(old('type', 'fixed'));
    syncCouponValueUi();
    document.getElementById('coupon_value').value=@json(old('value'));
    document.getElementById('coupon_min_order').value=@json(old('min_order', 0));
    document.getElementById('coupon_max_discount').value=@json(old('max_discount'));
    document.getElementById('coupon_max_uses').value=@json(old('max_uses'));
    clearDateLimits();
    setDateValue(startsPicker, @json(old('starts_at')));
    setDateValue(endsPicker, @json(old('ends_at')));
    document.getElementById('coupon_is_active').value=@json(old('is_active', '1'));
    $('#couponModal').modal('show');
  @endif
});
</script>
@endpush
