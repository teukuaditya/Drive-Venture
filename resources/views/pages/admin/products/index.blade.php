@extends('layouts.admin')

@section('admin_title', 'Manage Products')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-box-open"></i> {{ __('ui.eyebrow_catalog') }}</div>
                <h1 class="adm-page-header__title">{{ __('ui.manage_products') }}</h1>
                <p class="adm-page-header__sub">Kelola produk, harga, stok, dan detail katalog.</p>
            </div>
            <div class="adm-page-header__actions">
                <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#productModal">
                    <i class="fas fa-plus"></i> {{ __('ui.add_product') }}
                </button>
            </div>
        </div>

        <x-flash-alert />

        <div class="adm-table-card">
            <div class="adm-table-card__header">
                <h2 class="adm-table-card__title">
                    <span class="adm-table-card__title-icon"><i class="fas fa-shopping-bag"></i></span>
                    Product List
                </h2>
                <span class="adm-table-card__meta" id="productsMeta">{{ $products->total() }} products</span>
            </div>
            <div class="adm-table-card__body">
                <form id="productsFilterForm" class="mb-3" method="GET" action="{{ route('admin.products.index') }}">
                    <div class="form-row align-items-end">
                        <div class="col-md-5 mb-2">
                            <label class="small text-muted mb-1" for="productsFilterQ">Search</label>
                            <input type="text" id="productsFilterQ" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Judul / brand / kategori">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="small text-muted mb-1" for="productsFilterCategory">{{ __("ui.category") }}</label>
                            <select id="productsFilterCategory" name="category" class="form-control form-control-sm">
                                <option value="">All</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(($filters['category'] ?? '') == (string)$cat->id)>{{ $cat->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-2 d-flex" style="gap:6px;">
                            <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" id="productsFilterReset">Reset</a>
                        </div>
                    </div>
                </form>
                <div id="productsTableWrap">
                    @include('pages.admin.products._table')
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk Create dan Edit Product -->
    <div class="modal fade" id="productModal" tabindex="-1" role="dialog" aria-labelledby="productModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:hidden;box-shadow:0 16px 48px rgba(15,23,42,.16);">
                <form id="productForm" action="{{ route('admin.products.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="id" id="product_id">

                    <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid #EEF2F7;background:#F8FAFC;">
                        <div>
                            <h5 class="modal-title" id="productModalLabel" style="font-size:1.1rem;font-weight:700;color:#0F172A;margin:0;">{{ __('ui.add_product') }}</h5>
                            <p style="margin:2px 0 0;color:#64748B;font-size:12px;">Isi detail produk, ukuran, stok, dan gambar.</p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="opacity:.55;font-size:24px;line-height:1;padding:0;margin:0;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body" style="padding:18px 20px;max-height:68vh;overflow-y:auto;">
                        <div class="adm-product-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
                            <div class="form-group" style="margin:0;">
                                <label for="category_id" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.category") }}</label>
                                <select class="form-control" name="category_id" id="category_id" required style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" id="category_{{ $category->id }}">
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group" style="margin:0;">
                                <label for="brand" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.brand") }}</label>
                                <input type="text" class="form-control" name="brand" id="brand" value="{{ old('brand') }}" placeholder="Contoh: Nike"
                                    style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                            </div>

                            <div class="form-group" style="margin:0;grid-column:1 / -1;">
                                <label for="title" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.product_name") }}</label>
                                <input type="text" class="form-control" name="title" id="title" value="{{ old('title') }}" placeholder="Product name"
                                    style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                            </div>

                            <div class="form-group" style="margin:0;grid-column:1 / -1;">
                                <label for="description" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.description") }}</label>
                                <textarea class="form-control" name="description" id="description" rows="2" placeholder="Product description"
                                    style="border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;resize:vertical;">{{ old('description') }}</textarea>
                            </div>

                            <div class="form-group" style="margin:0;">
                                <label for="price" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.price") }}</label>
                                <input type="number" step="0.01" class="form-control" name="price" id="price" value="{{ old('price') }}" placeholder="0"
                                    style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                            </div>

                            <div class="form-group" style="margin:0;">
                                <label for="weight" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.weight_grams") }}</label>
                                <input type="number" class="form-control" id="weight" name="weight" min="0" value="{{ old('weight') }}" required placeholder="0"
                                    style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                            </div>

                            <div class="form-group" id="productSizeSection" style="margin:0;grid-column:1 / -1;">
                                <input type="hidden" name="size_mode" id="size_mode" value="letter">
                                <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;display:block;">{{ __("ui.size_and_stock") }}</label>
                                <small id="sizeTypeHint" class="text-muted d-block mb-2" style="font-size:11px;">{{ __('ui.select_category_size_hint') }}</small>

                                <div id="sizeTypeNone" class="size-type-panel" style="display:none;">
                                    <label for="stock" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;">{{ __("ui.total_stock") }}</label>
                                    <input type="number" class="form-control" name="size_stock_total" id="stock" value="{{ old('stock', 0) }}" min="0" placeholder="0"
                                        style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;max-width:240px;">
                                </div>

                                <div id="sizeTypeLetter" class="size-type-panel" style="display:none;">
                                    <div id="letterSizeRows" style="display:flex;flex-wrap:wrap;gap:10px;">
                                        @foreach(['S','M','L','XL','XXL'] as $sz)
                                        <div class="letter-size-item" data-size="{{ $sz }}" style="border:1px solid #E2E8F0;border-radius:10px;padding:8px 10px;min-width:92px;background:#F8FAFC;">
                                            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#334155;margin:0 0 6px;">
                                                <input type="checkbox" class="letter-size-check" data-size="{{ $sz }}"> {{ $sz }}
                                            </label>
                                            <input type="number" min="0" class="form-control letter-size-stock" data-size="{{ $sz }}" placeholder="Stock" disabled
                                                style="height:36px;border-radius:8px;border:1px solid #DDE5F0;padding:6px 8px;font-size:12px;box-shadow:none;">
                                        </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div id="sizeTypeNumber" class="size-type-panel" style="display:none;">
                                    <div class="d-flex flex-wrap align-items-end" style="gap:8px;margin-bottom:10px;">
                                        <div>
                                            <label style="font-size:11px;color:#64748B;margin-bottom:4px;">Dari</label>
                                            <input type="number" id="sizeRangeFrom" class="form-control" placeholder="38" style="height:38px;width:90px;border-radius:8px;border:1px solid #DDE5F0;padding:6px 8px;font-size:12px;">
                                        </div>
                                        <div>
                                            <label style="font-size:11px;color:#64748B;margin-bottom:4px;">Sampai</label>
                                            <input type="number" id="sizeRangeTo" class="form-control" placeholder="44" style="height:38px;width:90px;border-radius:8px;border:1px solid #DDE5F0;padding:6px 8px;font-size:12px;">
                                        </div>
                                        <button type="button" id="generateSizeRangeBtn" class="btn btn-sm" style="height:38px;border-radius:8px;padding:6px 14px;font-size:12px;font-weight:600;color:#fff;background:#4F46E5;border:1px solid #4F46E5;box-shadow:0 1px 2px rgba(79,70,229,.18);">{{ __("ui.generate_range") }}</button>
                                        <button type="button" id="addNumberSizeBtn" class="btn btn-sm" style="height:38px;border-radius:8px;padding:6px 14px;font-size:12px;font-weight:600;color:#4F46E5;background:#EEF2FF;border:1px solid #C7D2FE;">{{ __("ui.add_number") }}</button>
                                    </div>
                                    <div id="numberSizeRows" style="display:flex;flex-wrap:wrap;gap:10px;"></div>
                                    <small class="text-muted d-block mt-1" style="font-size:11px;">Isi stok tiap ukuran angka. Ukuran bisa dihapus.</small>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #EEF2F7;">
                            <div style="font-size:12px;font-weight:700;color:#334155;margin-bottom:8px;">{{ __("ui.product_images") }}</div>
                            <div class="adm-product-images-grid" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
                                <div class="form-group" style="margin:0;padding:10px;border:1px dashed #CBD5E1;border-radius:10px;background:#F8FAFC;">
                                    <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.image_n", ["n"=>1]) }}</label>
                                    <div class="adm-file-picker" style="padding:8px;gap:6px;">
                                        <label for="image1" class="adm-file-btn" style="padding:6px 8px;font-size:11px;"><i class="fas fa-cloud-upload-alt"></i> Select</label>
                                        <span class="adm-file-name" data-file-name-for="image1" style="font-size:11px;">No file</span>
                                        <input type="file" name="image1" id="image1" class="adm-file-input" accept="image/*">
                                    </div>
                                    <div id="existingImage1" class="mt-2"></div>
                                    <button type="button" id="deleteImage1" class="btn btn-sm mt-2" style="display:none;border-radius:8px;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;font-weight:600;font-size:11px;padding:4px 8px;">{{ __("ui.delete") }}</button>
                                </div>

                                <div class="form-group" style="margin:0;padding:10px;border:1px dashed #CBD5E1;border-radius:10px;background:#F8FAFC;">
                                    <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.image_n", ["n"=>2]) }}</label>
                                    <div class="adm-file-picker" style="padding:8px;gap:6px;">
                                        <label for="image2" class="adm-file-btn" style="padding:6px 8px;font-size:11px;"><i class="fas fa-cloud-upload-alt"></i> Select</label>
                                        <span class="adm-file-name" data-file-name-for="image2" style="font-size:11px;">No file</span>
                                        <input type="file" name="image2" id="image2" class="adm-file-input" accept="image/*">
                                    </div>
                                    <div id="existingImage2" class="mt-2"></div>
                                    <button type="button" id="deleteImage2" class="btn btn-sm mt-2" style="display:none;border-radius:8px;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;font-weight:600;font-size:11px;padding:4px 8px;">{{ __("ui.delete") }}</button>
                                </div>

                                <div class="form-group" style="margin:0;padding:10px;border:1px dashed #CBD5E1;border-radius:10px;background:#F8FAFC;">
                                    <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.image_n", ["n"=>3]) }}</label>
                                    <div class="adm-file-picker" style="padding:8px;gap:6px;">
                                        <label for="image3" class="adm-file-btn" style="padding:6px 8px;font-size:11px;"><i class="fas fa-cloud-upload-alt"></i> Select</label>
                                        <span class="adm-file-name" data-file-name-for="image3" style="font-size:11px;">No file</span>
                                        <input type="file" name="image3" id="image3" class="adm-file-input" accept="image/*">
                                    </div>
                                    <div id="existingImage3" class="mt-2"></div>
                                    <button type="button" id="deleteImage3" class="btn btn-sm mt-2" style="display:none;border-radius:8px;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;font-weight:600;font-size:11px;padding:4px 8px;">{{ __("ui.delete") }}</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer" style="padding:14px 20px;border-top:1px solid #EEF2F7;background:#FCFDFF;gap:8px;">
                        <button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                        <button type="submit" class="btn adm-modal-btn-save" id="submitBtn">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    <script>
        (function(){
            var wrap = document.getElementById('productsTableWrap');
            function loadProducts(url, push) {
                if (!wrap || !url) return;
                wrap.style.opacity = '0.55'; wrap.style.pointerEvents = 'none';
                var meta = document.getElementById('productsMeta'); if (meta) meta.textContent = 'Memuat...';
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(function(r){ return r.json(); })
                    .then(function(data){
                        wrap.innerHTML = data.html || wrap.innerHTML;
                        if (meta && typeof data.total !== 'undefined') meta.textContent = data.total + ' products';
                        if (push) window.history.pushState({ productsUrl: url }, '', url);
                    }).catch(function(){ if(window.admin&&window.admin.toast) window.admin.toast('Failed memuat produk.','err'); })
                    .finally(function(){ wrap.style.opacity=''; wrap.style.pointerEvents=''; });
            }
            if (wrap) wrap.addEventListener('click', function(e){ var a=e.target.closest('.pagination a'); if(!a) return; e.preventDefault(); loadProducts(a.href,true); });
            var filterForm = document.getElementById('productsFilterForm');
            if (filterForm) {
                var filterTimer;
                var triggerFilter = function(push){
                    clearTimeout(filterTimer);
                    filterTimer = setTimeout(function(){
                        loadProducts(filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString(), push !== false);
                    }, 350);
                };
                filterForm.addEventListener('submit', function(e){ e.preventDefault(); triggerFilter(true); });
                filterForm.querySelectorAll('input, select, textarea').forEach(function(el){
                    el.addEventListener('input', function(){ triggerFilter(true); });
                    el.addEventListener('change', function(){ triggerFilter(true); });
                });
                var reset = document.getElementById('productsFilterReset');
                if (reset) reset.addEventListener('click', function(e){ e.preventDefault(); filterForm.reset(); clearTimeout(filterTimer); loadProducts(filterForm.action, true); });
            }
            window.addEventListener('popstate', function(e){ if (e.state && e.state.productsUrl) loadProducts(e.state.productsUrl, false); });
        })();

        const CATEGORY_SIZE_TYPES = @json($categories->mapWithKeys(fn($c)=>[$c->id => ($c->size_type ?? 'letter')]));

        function currentSizeType() {
            var catId = $('#category_id').val();
            return CATEGORY_SIZE_TYPES[catId] || 'letter';
        }

        function renderSizeTypePanels(type, existingRows) {
            $('.size-type-panel').hide();
            $('#size_mode').val(type);
            // clear names to avoid leaking hidden values across types
            $('.letter-size-stock').attr('name','').prop('disabled', true).val('');
            $('.letter-size-check').prop('checked', false);
            $('#numberSizeRows').empty();
            $('#stock').attr('name','size_stock_total');
            $('#sizeTypeHint').text(type === 'none'
                ? 'Kategori ini tanpa ukuran. Isi stok total saja.'
                : (type === 'number' ? 'Kategori angka: isi rentang/angka ukuran dan stok tiap ukuran.' : 'Kategori huruf: pilih ukuran dan isi stok tiap ukuran.'));
            if (type === 'none') {
                $('#sizeTypeNone').show();
                var total = 0;
                if (existingRows && existingRows.length) total = existingRows.reduce((a,r)=>a + (parseInt(r.stock||0,10)||0), 0);
                $('#stock').val(total);
                return;
            }
            if (type === 'letter') {
                $('#sizeTypeLetter').show();
                var map = {};
                (existingRows || []).forEach(function(r){ if(r && r.size) map[String(r.size).toUpperCase()] = parseInt(r.stock||0,10)||0; });
                $('.letter-size-check').each(function(){
                    var sz = $(this).data('size');
                    var checked = Object.prototype.hasOwnProperty.call(map, String(sz).toUpperCase());
                    $(this).prop('checked', checked);
                    var $stock = $('.letter-size-stock[data-size="'+sz+'"]');
                    $stock.prop('disabled', !checked).val(checked ? map[String(sz).toUpperCase()] : '');
                    // name only when checked so backend only receives selected
                    $stock.attr('name', checked ? ('size_stocks['+sz+']') : '');
                });
                return;
            }
            // number
            $('#sizeTypeNumber').show();
            var $rows = $('#numberSizeRows');
            $rows.empty();
            var rows = (existingRows || []).filter(function(r){ return r && r.size !== null && r.size !== ''; });
            if (rows.length === 0) {
                // default empty; admin can generate range
            } else {
                rows.forEach(function(r){ addNumberSizeRow(r.size, r.stock); });
            }
        }

        function addNumberSizeRow(size, stock) {
            var safeSize = String(size ?? '').replace(/"/g,'&quot;');
            var valStock = (stock === undefined || stock === null) ? 0 : stock;
            var $row = $(
                '<div class="number-size-item" style="border:1px solid #E2E8F0;border-radius:10px;padding:8px 10px;min-width:110px;background:#F8FAFC;">' +
                    '<div class="d-flex align-items-center justify-content-between" style="gap:8px;margin-bottom:6px;">' +
                        '<input type="text" class="form-control number-size-label" value="'+safeSize+'" placeholder="Ukuran" style="height:34px;border-radius:8px;border:1px solid #DDE5F0;padding:6px 8px;font-size:12px;font-weight:600;">' +
                        '<button type="button" class="btn btn-sm number-size-remove" title="Delete" style="border-radius:8px;background:#FEE2E2;color:#DC2626;border:1px solid #FECACA;padding:4px 8px;line-height:1;">&times;</button>' +
                    '</div>' +
                    '<input type="number" min="0" class="form-control number-size-stock" value="'+valStock+'" placeholder="Stock" style="height:36px;border-radius:8px;border:1px solid #DDE5F0;padding:6px 8px;font-size:12px;">' +
                '</div>'
            );
            $('#numberSizeRows').append($row);
            syncNumberSizeNames();
        }

        function syncNumberSizeNames() {
            $('#numberSizeRows .number-size-item').each(function(){
                var size = ($(this).find('.number-size-label').val() || '').toString().trim();
                var $stock = $(this).find('.number-size-stock');
                if (size !== '') {
                    $stock.attr('name', 'size_stocks['+size+']');
                } else {
                    $stock.removeAttr('name');
                }
            });
        }

        $(document).on('change', '#category_id', function(){
            renderSizeTypePanels(currentSizeType(), []);
        });
        $(document).on('change', '.letter-size-check', function(){
            var sz = $(this).data('size');
            var checked = $(this).is(':checked');
            var $stock = $('.letter-size-stock[data-size="'+sz+'"]');
            $stock.prop('disabled', !checked);
            if (checked) { if($stock.val()==='') $stock.val(0); $stock.attr('name','size_stocks['+sz+']'); }
            else { $stock.val(''); $stock.attr('name',''); }
        });
        $(document).on('input change', '.number-size-label, .number-size-stock', syncNumberSizeNames);
        $(document).on('click', '.number-size-remove', function(){ $(this).closest('.number-size-item').remove(); syncNumberSizeNames(); });
        $('#generateSizeRangeBtn').on('click', function(){
            var from = parseInt($('#sizeRangeFrom').val(),10);
            var to = parseInt($('#sizeRangeTo').val(),10);
            if (isNaN(from) || isNaN(to)) return;
            if (from > to) { var t=from; from=to; to=t; }
            for (var i=from; i<=to; i++) {
                if ($('#numberSizeRows .number-size-label').filter(function(){ return String($(this).val())===String(i); }).length) continue;
                addNumberSizeRow(i, 0);
            }
        });
        $('#addNumberSizeBtn').on('click', function(){ addNumberSizeRow('', 0); });

        // Before submit: ensure number rows names synced
        $('#productForm').on('submit', function(){ syncNumberSizeNames(); });

        $('#productModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget); // Button yang membuka modal
            var action = '{{ route('admin.products.store') }}'; // Default untuk menambah produk
            var method = 'POST'; // Default untuk menambah produk

            // Cek apakah kita sedang mengedit produk yang sudah ada
            if (button.data('id')) {
                action = '{{ route('admin.products.update', ':id') }}'.replace(':id', button.data('id'));
                method = 'PUT'; // Gunakan PUT untuk mengedit produk
            }

            // Set action dan method form secara dinamis
            $('#productForm').attr('action', action);
            $('#productForm').find('input[name="_method"]').val(method); // Set method dinamis

            // Set nilai form
            $('#product_id').val(button.data('id') || ''); // Set ID produk (kosong untuk produk baru)
            $('#category_id').val(button.data('category_id') || $('#category_id option:first').val()); // Set kategori produk
            $('#brand').val(button.data('brand')); // Set brand produk
            $('#title').val(button.data('title')); // Set nama produk
            $('#description').val(button.data('description')); // Set deskripsi produk
            $('#price').val(button.data('price')); // Set harga produk

            var sizeStocks = button.data('size_stocks');
            if (typeof sizeStocks === 'string') { try { sizeStocks = JSON.parse(sizeStocks); } catch(e) { sizeStocks = []; } }
            if (!Array.isArray(sizeStocks)) sizeStocks = [];
            // fallback from old comma-separated sizes
            if (sizeStocks.length === 0 && button.data('size')) {
                String(button.data('size')).split(',').filter(Boolean).forEach(function(sz){ sizeStocks.push({size: $.trim(sz), stock: parseInt(button.data('stock')||0,10)||0}); });
            }
            if (!button.data('id')) { sizeStocks = []; $('#stock').val(0); }
            renderSizeTypePanels(currentSizeType(), sizeStocks);
            if (currentSizeType() === 'none') $('#stock').val(button.data('stock') || 0);

            // Menampilkan gambar lama saat mengedit produk
            for (let i = 1; i <= 3; i++) {
                var image = button.data('image') ? button.data('image').split(',')[i - 1] : null;
                if (image) {
                    $('#existingImage' + i).html('<div class="img-skel" style="width:100%;max-width:140px;height:100px;border-radius:10px;overflow:hidden;border:1px solid #E2E8F0;"><img src="{{ asset('storage/products/') }}/' + image +
                        '" alt="Gambar produk" class="img-skel-target" loading="lazy" decoding="async" style="width:100%;height:100px;object-fit:cover;display:block;"></div>');
                    $('#deleteImage' + i).show();
                    $('#deleteImage' + i).data('image', image);
                } else {
                    $('#existingImage' + i).empty(); // Kosongkan jika tidak ada gambar
                    $('#deleteImage' + i).hide(); // Sembunyikan tombol delete jika tidak ada gambar
                }
            }

            // Set nilai berat produk
            $(this).find('#weight').val(button.data('id') ? (button.data('weight') ?? 0) : '');
        });

        // Fungsi untuk menghapus gambar
        $('[id^="deleteImage"]').click(function() {
            var imageToDelete = $(this).data('image');
            if (imageToDelete) {
                var imageIndex = $(this).attr('id').replace('deleteImage', '');
                $('#existingImage' + imageIndex).empty();
                $(this).hide();

                $('<input>').attr({
                    type: 'hidden',
                    name: 'delete_image' + imageIndex,
                    value: imageToDelete
                }).appendTo('#productForm');
            }
        });
    </script>
@endpush
