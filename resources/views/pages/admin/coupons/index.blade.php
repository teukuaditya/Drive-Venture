@extends('layouts.admin')
@section('admin_title', 'Manage Coupons')
@section('content')
<div class="container-fluid">
    <div class="adm-page-header">
        <div>
            <div class="adm-page-header__eyebrow"><i class="fas fa-ticket-alt"></i> {{ __('ui.eyebrow_marketing') }}</div>
            <h1 class="adm-page-header__title">{{ __('ui.manage_coupons') }}</h1>
            <p class="adm-page-header__sub">Buat dan kelola kode kupon diskon.</p>
        </div>
        <div class="adm-page-header__actions">
            <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#couponModal" id="addCouponBtn"><i class="fas fa-plus"></i> {{ __('ui.add_coupon') }}</button>
        </div>
    </div>
    <x-flash-alert />
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
            <div class="font-weight-bold mb-1">Failed to save coupon:</div>
            <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="adm-table-card">
        <div class="adm-table-card__header">
            <h2 class="adm-table-card__title"><span class="adm-table-card__title-icon"><i class="fas fa-tags"></i></span> {{ __('ui.coupon_list') }}</h2>
            <span class="adm-table-card__meta">{{ $coupons->total() }} coupons</span>
        </div>
        <div class="adm-table-card__body"><div class="table-responsive">
            <table class="table adm-table" width="100%">
                <thead><tr><th scope="col">Kode</th><th scope="col">Tipe</th><th scope="col">Nilai</th><th scope="col">Min Order</th><th scope="col">Pakai</th><th scope="col">Aktif</th><th scope="col" style="width:110px">{{ __("ui.action") }}</th></tr></thead>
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
                                <button class="btn btn-adm-action dropdown-toggle" type="button" data-toggle="dropdown"><i class="fas fa-ellipsis-h"></i>{{ __("ui.actions") }}</button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item text-warning edit-coupon" href="#" data-id="{{ $coupon->id }}" data-code="{{ $coupon->code }}" data-type="{{ $coupon->type }}" data-value="{{ $coupon->value }}" data-min_order="{{ $coupon->min_order }}" data-max_discount="{{ $coupon->max_discount }}" data-max_uses="{{ $coupon->max_uses }}" data-starts_at="{{ optional($coupon->starts_at)->format('Y-m-d\TH:i') }}" data-ends_at="{{ optional($coupon->ends_at)->format('Y-m-d\TH:i') }}" data-active="{{ $coupon->is_active ? 1 : 0 }}"><i class="fas fa-pen"></i> {{ __("ui.edit") }}</a>
                                    <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="m-0" data-confirm="Delete this coupon?" data-confirm-title="{{ __('ui.delete') }} {{ __('ui.coupon') }}">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger w-100 text-left border-0 bg-transparent"><i class="fas fa-trash-alt"></i> {{ __("ui.delete") }}</button></form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="adm-empty"><i class="fas fa-inbox"></i><strong>{{ __('ui.no_coupons') }}</strong><p>{{ __('ui.create_coupon_hint') }}</p></div></td></tr>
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
                        <p style="margin:0;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#64748B;font-weight:700;">{{ __("ui.coupon") }}</p>
                        <h5 class="modal-title" id="couponModalTitle" style="margin-top:4px;font-weight:700;">{{ __('ui.add_coupon') }}</h5>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup" style="opacity:.6;font-size:28px;line-height:1;padding:0;margin:-4px 0 0;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="padding:24px 28px;">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group" style="margin-bottom:20px;">
                                <label for="coupon_code" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Coupon Code</label>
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
                                    <input class="form-control adm-date-input" type="text" name="starts_at" id="coupon_starts_at" placeholder="Select date & time" autocomplete="off" style="height:48px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 72px 10px 14px;box-shadow:none;background:#fff;">
                                    <button type="button" class="adm-date-clear" data-clear-picker="starts" aria-label="Clear start date" title="Delete"><i class="fas fa-times"></i></button>
                                    <span class="adm-date-field__icon"><i class="far fa-calendar-alt"></i></span>
                                </div>
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Biarkan kosong jika langsung aktif.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="coupon_ends_at" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Berakhir <span style="color:#64748B;font-weight:500;">(Opsional)</span></label>
                                <div class="adm-date-field">
                                    <input class="form-control adm-date-input" type="text" name="ends_at" id="coupon_ends_at" placeholder="Select date & time" autocomplete="off" style="height:48px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 72px 10px 14px;box-shadow:none;background:#fff;">
                                    <button type="button" class="adm-date-clear" data-clear-picker="ends" aria-label="Delete tanggal berakhir" title="Delete"><i class="fas fa-times"></i></button>
                                    <span class="adm-date-field__icon"><i class="far fa-calendar-alt"></i></span>
                                </div>
                                <div style="font-size:12px;color:#64748B;margin-top:8px;">Biarkan kosong jika tidak ada batas waktu.</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="coupon_is_active" style="font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">{{ __("ui.status") }}</label>
                                <select class="form-control" name="is_active" id="coupon_is_active" style="height:48px;border-radius:12px;border:1px solid #DDE5F0;padding:10px 14px;box-shadow:none;">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding:18px 28px 24px;border-top:1px solid #EEF2F7;background:#FCFDFF;gap:10px;border-radius:0 0 16px 16px;">
                    <button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                    <button type="submit" class="btn adm-modal-btn-save">Save Coupon</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  var form=document.getElementById('couponForm'), method=document.getElementById('couponMethod'), title=document.getElementById('couponModalTitle');
  var typeEl=document.getElementById('coupon_type'), valueEl=document.getElementById('coupon_value');
  function enhancePicker(fp){
    if(!fp || !fp.calendarContainer || fp.calendarContainer.dataset.drvnEnhanced) return;
    fp.calendarContainer.dataset.drvnEnhanced = '1';
    fp.calendarContainer.classList.add('drvn-fp');

    // Replace year number input with a dropdown for quick jumps (far future/past).
    var yearWrap = fp.calendarContainer.querySelector('.numInputWrapper');
    var yearInput = yearWrap ? yearWrap.querySelector('input.cur-year') : null;
    if(yearWrap && yearInput && !fp.calendarContainer.querySelector('.drvn-year-select')){
      var yearSelect = document.createElement('select');
      yearSelect.className = 'drvn-year-select';
      yearSelect.setAttribute('aria-label', 'Select tahun');
      var currentYear = (fp.currentYear || new Date().getFullYear());
      var minYear = currentYear - 5;
      var maxYear = currentYear + 15;
      for(var y = minYear; y <= maxYear; y++){
        var opt = document.createElement('option');
        opt.value = String(y);
        opt.textContent = String(y);
        yearSelect.appendChild(opt);
      }
      yearSelect.value = String(currentYear);
      yearSelect.addEventListener('change', function(){
        fp.changeYear(parseInt(this.value, 10));
        fp._drvnYearSelect = yearSelect;
        syncYearSelect(fp);
      });
      yearWrap.style.display = 'none';
      yearWrap.parentNode.insertBefore(yearSelect, yearWrap.nextSibling);
      fp._drvnYearSelect = yearSelect;
    }

    var footer = document.createElement('div');
    footer.className = 'drvn-fp-footer';
    footer.innerHTML = '<button type="button" class="drvn-fp-btn drvn-fp-btn-clear" data-fp-action="clear">{{ __("ui.delete") }}</button><button type="button" class="drvn-fp-btn drvn-fp-btn-now" data-fp-action="today">Hari ini</button>';
    footer.addEventListener('click', function(e){
      var btn = e.target.closest('[data-fp-action]');
      if(!btn) return;
      e.preventDefault(); e.stopPropagation();
      if(btn.dataset.fpAction === 'clear'){ fp.clear(); fp.close(); }
      if(btn.dataset.fpAction === 'today'){
        var now = new Date();
        now.setSeconds(0,0);
        var mins = now.getMinutes();
        var step = 5;
        now.setMinutes(Math.ceil(mins / step) * step);
        fp.setDate(now, true);
      }
    });
    fp.calendarContainer.appendChild(footer);
  }
  function clearPickerOpenState(fp){
    if(!fp || !fp.calendarContainer) return;
    fp.calendarContainer.querySelectorAll('select.is-open-select').forEach(function(s){ s.classList.remove('is-open-select'); s.blur(); });
  }
  function syncYearSelect(fp){
    var sel = fp && fp._drvnYearSelect;
    if(sel){
      var year = String(fp.currentYear);
      var exists = Array.prototype.some.call(sel.options, function(o){ return o.value === year; });
      if(!exists){
        var opt = document.createElement('option');
        opt.value = year;
        opt.textContent = year;
        var first = parseInt(sel.options[0].value, 10);
        var last = parseInt(sel.options[sel.options.length - 1].value, 10);
        if(parseInt(year,10) < first) sel.insertBefore(opt, sel.firstChild);
        else if(parseInt(year,10) > last) sel.appendChild(opt);
        else sel.appendChild(opt);
      }
      sel.value = year;
    }
    clearPickerOpenState(fp);
  }
  function syncDateFieldState(picker){
    var wrap = picker && (picker.altInput || picker.input);
    if(!wrap) return;
    var field = wrap.closest('.adm-date-field');
    if(field){ field.classList.toggle('has-value', !!picker.input.value); }
  }
  var fpOptions = {
    locale: (flatpickr.l10ns && flatpickr.l10ns.id) ? flatpickr.l10ns.id : 'default',
    enableTime: true,
    time_24hr: true,
    minuteIncrement: 5,
    dateFormat: 'Y-m-dTH:i',
    altInput: true,
    altFormat: 'j F Y, H:i',
    allowInput: false,
    disableMobile: true,
    monthSelectorType: 'dropdown',
    prevArrow: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>',
    nextArrow: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"></polyline></svg>',
    onReady: function(selectedDates, dateStr, fp){ enhancePicker(fp); syncDateFieldState(fp); syncYearSelect(fp); },
    onMonthChange: function(selectedDates, dateStr, fp){ syncYearSelect(fp); },
    onYearChange: function(selectedDates, dateStr, fp){ syncYearSelect(fp); },
    onValueUpdate: function(selectedDates, dateStr, fp){ syncYearSelect(fp); }
  };
  var startsPicker = flatpickr('#coupon_starts_at', Object.assign({}, fpOptions, {
    onChange: function(selectedDates, dateStr, fp){
      if(selectedDates[0]) { endsPicker.set('minDate', selectedDates[0]); } else { endsPicker.set('minDate', null); }
      syncDateFieldState(fp || startsPicker);
    }
  }));
  var endsPicker = flatpickr('#coupon_ends_at', Object.assign({}, fpOptions, {
    onChange: function(selectedDates, dateStr, fp){
      if(selectedDates[0]) { startsPicker.set('maxDate', selectedDates[0]); } else { startsPicker.set('maxDate', null); }
      syncDateFieldState(fp || endsPicker);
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
    form.action='{{ route('admin.coupons.store') }}'; method.value='POST'; title.textContent='{{ __('ui.add_coupon') }}'; form.reset(); document.getElementById('coupon_id').value=''; document.getElementById('coupon_is_active').value='1'; clearDateLimits(); startsPicker.clear(); endsPicker.clear(); syncCouponValueUi();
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
    title.textContent=@json(old('_method') === 'PUT' ? __('ui.edit') . ' ' . __('ui.coupon') : __('ui.add_coupon'));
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
