@extends('layouts.admin')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1 font-clash" style="font-weight:800;color:#0F172A;">{{ __('ui.system_settings') }}</h1>
            <p class="mb-0 text-muted" style="font-size:.9rem;">Kelola pengaturan toko. Konfigurasi sensitif (API key, secret, password) tetap dikelola lewat <code>.env</code>.</p>
        </div>
        <div class="flex-shrink-0">
            <button type="submit" form="settingsForm" class="btn adm-modal-btn-save px-4">
                <i class="fas fa-save mr-1"></i> {{ __('ui.save_settings') }}
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;">
            <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="settingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-7 mb-4">
                <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-store text-primary mr-2"></i>{{ __('ui.general_store') }}</h5>
                        @foreach(['store_name','store_tagline','store_email','store_phone','store_whatsapp','store_address','operating_hours'] as $key)
                            @php $meta = $defaults[$key]; @endphp
                            <div class="form-group mb-2">
                                <label class="mb-1" style="font-size:12px;font-weight:600;color:#334155;">{{ $meta['label'] }}</label>
                                @if($meta['type'] === 'textarea')
                                    <textarea name="{{ $key }}" class="form-control" rows="2" style="border-radius:8px;font-size:13px;">{{ old($key, $settings[$key]) }}</textarea>
                                @else
                                    <input type="{{ $key === 'store_email' ? 'email' : 'text' }}" name="{{ $key }}" class="form-control" value="{{ old($key, $settings[$key]) }}" style="height:38px;border-radius:8px;font-size:13px;">
                                @endif
                                <small class="text-muted" style="font-size:11px;line-height:1.3;">{{ $meta['desc'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-file-alt text-info mr-2"></i>Konten Halaman</h5>
                        @foreach(['about_text','footer_text'] as $key)
                            @php $meta = $defaults[$key]; @endphp
                            <div class="form-group mb-2">
                                <label class="mb-1" style="font-size:12px;font-weight:600;color:#334155;">{{ $meta['label'] }}</label>
                                <textarea name="{{ $key }}" class="form-control" rows="2" style="border-radius:8px;font-size:13px;">{{ old($key, $settings[$key]) }}</textarea>
                                <small class="text-muted" style="font-size:11px;line-height:1.3;">{{ $meta['desc'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card border-0 shadow-sm" style="border-radius:16px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-share-alt text-primary mr-2"></i>Sosial Media</h5>
                        @foreach(['social_instagram','social_facebook','social_tiktok'] as $key)
                            @php $meta = $defaults[$key]; @endphp
                            <div class="form-group mb-2">
                                <label class="mb-1" style="font-size:12px;font-weight:600;color:#334155;">{{ $meta['label'] }}</label>
                                <input type="url" name="{{ $key }}" class="form-control" value="{{ old($key, $settings[$key]) }}" placeholder="https://..." style="height:38px;border-radius:8px;font-size:13px;">
                                <small class="text-muted" style="font-size:11px;line-height:1.3;">{{ $meta['desc'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-4">
                <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-chart-line text-success mr-2"></i>Commerce & Target</h5>
                        @foreach(['currency_symbol','monthly_revenue_goal','min_order_amount','default_shipping_fallback','order_id_prefix'] as $key)
                            @php $meta = $defaults[$key]; @endphp
                            <div class="form-group mb-2">
                                <label class="mb-1" style="font-size:12px;font-weight:600;color:#334155;">{{ $meta['label'] }}</label>
                                <input type="{{ $meta['type'] === 'number' ? 'number' : 'text' }}" name="{{ $key }}" class="form-control" value="{{ old($key, $settings[$key]) }}" {{ $meta['type'] === 'number' ? 'min=0 step=1' : '' }} style="height:38px;border-radius:8px;font-size:13px;">
                                <small class="text-muted" style="font-size:11px;line-height:1.3;">{{ $meta['desc'] }}</small>
                            </div>
                        @endforeach
                        @php $showOos = old('show_out_of_stock', $settings['show_out_of_stock'] ?? '1') == '1'; @endphp
                        <div class="form-group mb-0">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="show_out_of_stock" value="0">
                                <input type="checkbox" class="custom-control-input" id="show_out_of_stock" name="show_out_of_stock" value="1" {{ $showOos ? 'checked' : '' }}>
                                <label class="custom-control-label" for="show_out_of_stock" style="font-size:12px;font-weight:600;color:#334155;">Tampilkan Produk Habis Stok</label>
                            </div>
                            <small class="text-muted">{{ $defaults['show_out_of_stock']['desc'] }}</small>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-3" style="border-radius:14px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-image text-warning mr-2"></i>Branding</h5>
                        @foreach(['store_logo','store_favicon'] as $key)
                            @php $meta = $defaults[$key]; $val = $settings[$key] ?? ''; @endphp
                            <div class="form-group mb-3" data-branding-field="{{ $key }}">
                                <label class="mb-1" style="font-size:12px;font-weight:600;color:#334155;display:block;">{{ $meta['label'] }}</label>
                                <input type="hidden" name="delete_{{ $key }}" id="delete_{{ $key }}" value="0">

                                <div class="adm-branding-preview {{ $val ? '' : 'd-none' }}" id="{{ $key }}_preview_wrap" style="margin-bottom:10px;">
                                    <div class="p-2" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;display:inline-flex;align-items:center;gap:10px;">
                                        <img src="{{ $val ? asset('storage/'.$val) : '' }}" alt="{{ $meta['label'] }}" id="{{ $key }}_preview_img" style="max-height:48px;max-width:140px;object-fit:contain;{{ $val ? '' : 'display:none;' }}">
                                        <button type="button" class="btn btn-sm btn-outline-danger adm-branding-delete" data-target="{{ $key }}" style="border-radius:8px;font-size:11px;font-weight:600;padding:5px 10px;">
                                            <i class="fas fa-trash-alt"></i> Hapus
                                        </button>
                                    </div>
                                </div>

                                <div class="adm-branding-delete-note d-none" id="{{ $key }}_delete_note" style="margin-bottom:10px;">
                                    <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;border-radius:10px;padding:8px 10px;font-size:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                                        <span><i class="fas fa-exclamation-circle mr-1"></i>{!! __('ui.photo_delete_on_save') !!}</span>
                                        <button type="button" class="btn btn-sm btn-light adm-branding-undo" data-target="{{ $key }}" style="border-radius:8px;font-size:11px;font-weight:600;padding:4px 10px;border:1px solid #E5E7EB;">Batalkan</button>
                                    </div>
                                </div>

                                <div class="adm-file-picker">
                                    <label for="{{ $key }}" class="adm-file-btn"><i class="fas fa-cloud-upload-alt"></i> {{ __('ui.choose_file') }}</label>
                                    <span class="adm-file-name" id="{{ $key }}_file_name" data-file-name-for="{{ $key }}">{{ $val ? basename($val) : (app()->getLocale()==='en' ? 'No file chosen' : 'Belum ada file dipilih') }}</span>
                                    <input type="file" name="{{ $key }}" id="{{ $key }}" class="adm-file-input" accept="image/*{{ $key === 'store_favicon' ? ',.ico' : '' }}">
                                </div>
                                <small class="text-muted d-block mt-1" style="font-size:11px;line-height:1.3;">{{ $meta['desc'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card border-0 shadow-sm" style="border-radius:16px;">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="mb-3 font-clash" style="font-weight:700;font-size:1rem;"><i class="fas fa-shield-alt text-danger mr-2"></i>Integration Status</h5>
                        <div style="font-size:12px;">
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Database</span><span class="font-weight-bold">{{ config('database.default') }}</span></div>
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Midtrans Mode</span><span class="font-weight-bold">{{ config('midtrans.is_production') ? 'Production' : 'Sandbox' }}</span></div>
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">RajaOngkir</span><span class="font-weight-bold">{{ config('rajaongkir.api_key') ? 'Configured' : 'Not configured' }}</span></div>
                            <div class="d-flex justify-content-between py-1"><span class="text-muted">App Env</span><span class="font-weight-bold">{{ config('app.env') }}</span></div>
                        </div>
                        <small class="text-muted d-block mt-2" style="font-size:11px;">API key/secret/password tetap di <code>.env</code>.</small>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  function setDeleteState(key, shouldDelete) {
    var del = document.getElementById('delete_' + key);
    var preview = document.getElementById(key + '_preview_wrap');
    var note = document.getElementById(key + '_delete_note');
    var input = document.getElementById(key);
    var name = document.getElementById(key + '_file_name');
    if (!del) return;
    del.value = shouldDelete ? '1' : '0';
    if (preview) preview.classList.toggle('d-none', shouldDelete);
    if (note) note.classList.toggle('d-none', !shouldDelete);
    if (shouldDelete) {
      if (input) input.value = '';
      if (name) name.textContent = 'Belum ada file dipilih';
    }
  }

  document.querySelectorAll('.adm-branding-delete').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setDeleteState(btn.dataset.target, true);
    });
  });

  document.querySelectorAll('.adm-branding-undo').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.dataset.target;
      var del = document.getElementById('delete_' + key);
      if (del) del.value = '0';
      var preview = document.getElementById(key + '_preview_wrap');
      var note = document.getElementById(key + '_delete_note');
      var name = document.getElementById(key + '_file_name');
      var img = document.getElementById(key + '_preview_img');
      if (note) note.classList.add('d-none');
      if (preview && img && img.getAttribute('src')) {
        preview.classList.remove('d-none');
        if (name && !name.dataset.hasNewFile) {
          try { name.textContent = img.getAttribute('src').split('/').pop() || 'File tersimpan'; } catch(e) { name.textContent = 'File tersimpan'; }
        }
      }
    });
  });

  // If user picks a new file, cancel pending delete.
  ['store_logo', 'store_favicon'].forEach(function (key) {
    var input = document.getElementById(key);
    if (!input) return;
    input.addEventListener('change', function () {
      if (input.files && input.files.length > 0) {
        var del = document.getElementById('delete_' + key);
        if (del) del.value = '0';
        var note = document.getElementById(key + '_delete_note');
        if (note) note.classList.add('d-none');
      }
    });
  });
});
</script>
@endpush
