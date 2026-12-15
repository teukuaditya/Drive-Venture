@extends('layouts.admin')

@section('admin_title', 'Manage Categories')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-tags"></i> {{ __('ui.eyebrow_catalog') }}</div>
                <h1 class="adm-page-header__title">{{ __("ui.categories") }}</h1>
                <p class="adm-page-header__sub">Atur kategori produk agar katalog tetap rapi dan mudah dijelajahi.</p>
            </div>
            <div class="adm-page-header__actions">
                <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#categoryModal">
                    <i class="fas fa-plus"></i> {{ __("ui.add") }} {{ __("ui.category") }}
                </button>
            </div>
        </div>

        <x-flash-alert />

        <div class="adm-table-card">
            <div class="adm-table-card__header">
                <h2 class="adm-table-card__title">
                    <span class="adm-table-card__title-icon"><i class="fas fa-folder-open"></i></span>
                    {{ __('ui.categories') }}
                </h2>
                <span class="adm-table-card__meta">{{ $categories->count() }} categories</span>
            </div>
            <div class="adm-table-card__body">
                <div class="table-responsive">
                    <table class="table adm-table" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>{{ __("ui.category") }}</th>
                                <th>{{ __('ui.size_type') }}</th>
                                <th>{{ __("ui.products") }}</th>
                                <th style="width:110px;">{{ __("ui.actions") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td class="adm-num adm-id">#{{ $category->id }}</td>
                                    <td>
                                        <div class="adm-product-cell">
                                            @if ($category->image)
                                                <img src="{{ asset('storage/categories/' . $category->image) }}" alt="{{ $category->category_name }}" class="adm-thumb">
                                            @else
                                                <span class="adm-thumb-empty"><i class="fas fa-image"></i></span>
                                            @endif
                                            <div>
                                                <div class="adm-text-strong">{{ $category->category_name }}</div>
                                                <div class="adm-text-sm">Slug: {{ \Illuminate\Support\Str::slug($category->category_name) }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @php $st = $category->size_type ?? 'letter'; @endphp
                                        <span class="adm-badge {{ $st==='none' ? 'adm-badge--secondary' : ($st==='number' ? 'adm-badge--warning' : 'adm-badge--info') }} adm-badge--no-dot">
                                            {{ $st==='none' ? __('ui.size_none') : ($st==='number' ? __('ui.size_number') : __('ui.size_letter')) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="adm-badge adm-badge--info adm-badge--no-dot">{{ $category->products_count ?? 0 }} items</span>
                                    </td>
                                    <td>
                                        <div class="dropdown adm-action-dropdown">
                                            <button class="btn btn-adm-action dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-ellipsis-h"></i> {{ __("ui.actions") }}
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item text-warning" data-toggle="modal"
                                                    data-target="#categoryModal" data-id="{{ $category->id }}"
                                                    data-category_name="{{ $category->category_name }}"
                                                    data-size_type="{{ $category->size_type ?? 'letter' }}"
                                                    data-image="{{ $category->image }}">
                                                    <i class="fas fa-pen"></i> {{ __("ui.edit") }}
                                                </a>
                                                <form action="{{ route('admin.categories.destroy', $category->id) }}"
                                                    method="POST" class="m-0"
                                                    data-confirm="{{ app()->getLocale()==='en' ? 'Are you sure you want to delete this category?' : 'Are you sure you want to delete this category?' }}" data-confirm-title="{{ __('ui.delete') }} {{ __('ui.category') }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger w-100 text-left border-0 bg-transparent">
                                                        <i class="fas fa-trash-alt"></i> {{ __("ui.delete") }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="adm-empty">
                                            <i class="fas fa-inbox"></i>
                                            <strong>{{ __("ui.no_data") }}</strong>
                                            <p>Data kategori akan tampil di sini begitu tersedia.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk Create dan Edit Category -->
    <div class="modal fade" id="categoryModal" tabindex="-1" role="dialog" aria-labelledby="categoryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 560px;">
            <div class="modal-content" style="border: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(15,23,42,.18);">
                <form id="categoryForm" action="{{ route('admin.categories.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="id" id="category_id">

                    <div class="modal-header" style="padding: 24px 28px 18px; border-bottom: 1px solid #EEF2F7; background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%);">
                        <div>
                            <h5 class="modal-title" id="categoryModalLabel" style="font-size: 1.35rem; font-weight: 700; color: #0F172A; margin: 0;">{{ __('ui.add') }} {{ __('ui.category') }}</h5>
                            <p style="margin:6px 0 0; color:#64748B; font-size:13px;">Atur nama dan gambar kategori dengan tampilan yang rapi.</p>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="opacity:.6; font-size: 28px; line-height: 1; padding: 0; margin: -4px 0 0;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body" style="padding: 24px 28px;">
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="category_name" style="font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px;">{{ __("ui.category_name") }}</label>
                            <input type="text" class="form-control" name="category_name" id="category_name" required
                                placeholder="Contoh: Sneakers"
                                style="height: 46px; border-radius: 12px; border: 1px solid #DDE5F0; padding: 10px 14px; box-shadow: none;">
                        </div>

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="size_type" style="font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px;">{{ __('ui.size_type') }}</label>
                            <select class="form-control" name="size_type" id="size_type" style="height: 46px; border-radius: 12px; border: 1px solid #DDE5F0; padding: 10px 14px; box-shadow: none;">
                                <option value="letter">{{ __('ui.size_letter') }} (S, M, L, XL, XXL)</option>
                                <option value="number">{{ __('ui.size_number') }} (38-44)</option>
                                <option value="none">{{ __('ui.size_none') }}</option>
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size:11px;">Menentukan jenis input ukuran pada produk di kategori ini.</small>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 8px;">{{ __("ui.image") }}</label>
                            <div class="adm-file-picker">
                                <label for="image" class="adm-file-btn"><i class="fas fa-cloud-upload-alt"></i> {{ __("ui.choose") }}</label>
                                <span class="adm-file-name" data-file-name-for="image">{{ __("ui.no_data") }}</span>
                                <input type="file" class="adm-file-input" name="image" id="image" accept="image/*">
                            </div>
                            <div style="font-size: 12px; color:#64748B; margin-top:8px;">PNG/JPG, disarankan rasio gambar konsisten.</div>
                        </div>

                        <div id="image-preview" style="margin-top: 14px;"></div>
                    </div>

                    <div class="modal-footer" style="padding: 18px 28px 24px; border-top: 1px solid #EEF2F7; background: #FCFDFF; gap: 10px;">
                        <button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                        <button type="submit" class="btn adm-modal-btn-save">{{ __("ui.save") }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    <script>

        $('#categoryModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget); // Button yang men-trigger modal
            var id = button.data('id');
            var name = button.data('category_name');
            var image = button.data('image');
            var sizeType = button.data('size_type') || 'letter';

            var modal = $(this);
            modal.find('.modal-title').text(id ? @json(__('ui.edit') . ' ' . __('ui.category')) : @json(__('ui.add') . ' ' . __('ui.category')));
            modal.find('#category_id').val(id); // Set ID untuk Edit
            modal.find('#category_name').val(name);
            modal.find('#size_type').val(sizeType);

            // Cek jika ada gambar
            if (image) {
                modal.find('#image-preview').html(
                    '<div style="border:1px solid #E2E8F0;border-radius:14px;padding:10px;background:#F8FAFC;">' +
                    '<div style="font-size:12px;font-weight:600;color:#475569;margin-bottom:8px;">Current Image</div>' +
                    '<img src="{{ asset('storage/categories/') }}/' + image + '" alt="Category Image" style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid #E2E8F0;">' +
                    '</div>'
                );
            } else {
                modal.find('#image-preview').html('');
            }

            // Change form action untuk Edit atau Add
            if (id) {
                modal.find('form').attr('action', '/admin/categories/' + id); // URL untuk update
                modal.find('form').append('@method('PUT')'); // Method spoofing untuk PUT (Edit)
            } else {
                modal.find('form').attr('action', '{{ route('admin.categories.store') }}'); // URL untuk store
                modal.find('form').find('input[name="_method"]').remove(); // Delete method spoofing jika tambah
            }
        });
    </script>
@endpush
