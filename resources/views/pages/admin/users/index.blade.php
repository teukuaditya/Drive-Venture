@extends('layouts.admin')

@section('admin_title', 'Kelola Pengguna')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-users"></i> {{ __('ui.eyebrow_user_management') }}</div>
                <h1 class="adm-page-header__title">{{ __('ui.manage_users') }}</h1>
                <p class="adm-page-header__sub">Kelola akun pengguna, peran, dan akses admin.</p>
            </div>
            <div class="adm-page-header__actions">
                <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#userModal">
                    <i class="fas fa-plus"></i> {{ __('ui.add_user') }}
                </button>
            </div>
        </div>

        <x-flash-alert />

        <div class="adm-table-card">
            <div class="adm-table-card__header">
                <h2 class="adm-table-card__title">
                    <span class="adm-table-card__title-icon"><i class="fas fa-user-friends"></i></span>
                    User List
                </h2>
                <span class="adm-table-card__meta" id="usersMeta">{{ $users->total() }} total users</span>
            </div>
            <div class="adm-table-card__body">
                <form id="usersFilterForm" class="mb-3" method="GET" action="{{ route('admin.users.index') }}">
                    <div class="form-row align-items-end">
                        <div class="col-md-6 mb-2">
                            <label class="small text-muted mb-1" for="usersFilterQ">Cari</label>
                            <input type="text" id="usersFilterQ" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Nama / email / telepon">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small text-muted mb-1" for="usersFilterRole">Role</label>
                            <select id="usersFilterRole" name="role" class="form-control form-control-sm">
                                <option value="">Semua</option>
                                <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option>
                                <option value="user" @selected(($filters['role'] ?? '') === 'user')>{{ __("ui.user") }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2 d-flex" style="gap:6px;">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary flex-fill" id="usersFilterReset">Reset</a>
                        </div>
                    </div>
                </form>
                <div id="usersTableWrap">
                    @include('pages.admin.users._table')
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk Create dan Edit User -->
    <div class="modal fade" id="userModal" tabindex="-1" role="dialog" aria-labelledby="userModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content" style="border:0;border-radius:16px;overflow:hidden;box-shadow:0 16px 48px rgba(15,23,42,.16);">
                <form id="userForm" action="{{ route('admin.users.store') }}" method="POST">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="id" id="user_id">

                    <div class="modal-header" style="padding:16px 20px;border-bottom:1px solid #EEF2F7;background:#FCFDFF;">
                        <div>
                            <p style="margin:0;font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#64748B;font-weight:700;">{{ __('ui.eyebrow_user_management') }}</p>
                            <h5 class="modal-title" id="userModalLabel" style="margin-top:4px;color:#111827;font-weight:700;">{{ __('ui.add_user') }}</h5>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body" style="padding:20px;">
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="name" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.name") }}</label>
                            <input type="text" class="form-control" name="name" id="name" required style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                        </div>
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="email" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.email") }}</label>
                            <input type="email" class="form-control" name="email" id="email" required style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                        </div>
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="phone" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">Phone</label>
                            <input type="text" class="form-control" name="phone" id="phone" style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                        </div>
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="role" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">Role</label>
                            <select class="form-control" name="role" id="role" required style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                                <option value="user">{{ __("ui.user") }}</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group" id="passwordField" style="margin-bottom:0;">
                            <label for="password" style="font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">{{ __("ui.password") }}</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="{{ app()->getLocale()=='en' ? 'Enter password (leave blank to keep)' : 'Masukkan password (kosongkan untuk tetap)' }}" style="height:40px;border-radius:10px;border:1px solid #DDE5F0;padding:8px 12px;font-size:13px;box-shadow:none;">
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:14px 20px;border-top:1px solid #EEF2F7;background:#FCFDFF;gap:8px;">
                        <button type="button" class="btn adm-modal-btn-cancel" data-dismiss="modal">{{ __("ui.cancel") }}</button>
                        <button type="submit" class="btn adm-modal-btn-save" id="submitBtn">{{ __('ui.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>

        var wrap = document.getElementById('usersTableWrap');
        function loadUsers(url, push) {
            if (!wrap || !url) return;
            wrap.style.opacity = '0.55'; wrap.style.pointerEvents = 'none';
            var meta = document.getElementById('usersMeta'); if (meta) meta.textContent = 'Memuat...';
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                .then(function(r){ return r.json(); })
                .then(function(data){
                    wrap.innerHTML = data.html || wrap.innerHTML;
                    if (meta && typeof data.total !== 'undefined') meta.textContent = data.total + ' total users';
                    if (push) window.history.pushState({ usersUrl: url }, '', url);
                }).catch(function(){ if(window.admin&&window.admin.toast) window.admin.toast('Gagal memuat data user.','err'); })
                .finally(function(){ wrap.style.opacity=''; wrap.style.pointerEvents=''; });
        }
        if (wrap) wrap.addEventListener('click', function(e){ var a=e.target.closest('.pagination a'); if(!a) return; e.preventDefault(); loadUsers(a.href,true); });
        var filterForm = document.getElementById('usersFilterForm');
        if (filterForm) {
            var filterTimer;
            var triggerFilter = function(push){
                clearTimeout(filterTimer);
                filterTimer = setTimeout(function(){
                    loadUsers(filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString(), push !== false);
                }, 350);
            };
            filterForm.addEventListener('submit', function(e){ e.preventDefault(); triggerFilter(true); });
            filterForm.querySelectorAll('input, select, textarea').forEach(function(el){
                el.addEventListener('input', function(){ triggerFilter(true); });
                el.addEventListener('change', function(){ triggerFilter(true); });
            });
            var reset = document.getElementById('usersFilterReset');
            if (reset) reset.addEventListener('click', function(e){ e.preventDefault(); filterForm.reset(); clearTimeout(filterTimer); loadUsers(filterForm.action, true); });
        }
        window.addEventListener('popstate', function(e){ if (e.state && e.state.usersUrl) loadUsers(e.state.usersUrl, false); });

        $('#userModal').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget); // Button yang men-trigger modal
            var id = button.data('id');
            var name = button.data('name');
            var email = button.data('email');
            var phone = button.data('phone');
            var role = button.data('role');

            var modal = $(this);
            modal.find('.modal-title').text(id ? 'Edit User' : '{{ __('ui.add_user') }}');
            modal.find('#user_id').val(id); // Set ID untuk Edit
            modal.find('#name').val(name);
            modal.find('#email').val(email);
            modal.find('#phone').val(phone);
            modal.find('#role').val(role);

            // Tampilkan password field untuk edit
            if (id) {
                modal.find('#passwordField').show();
            } else {
                modal.find('#passwordField').show(); // Selalu tampilkan untuk add user
            }

            // Ubah form action untuk Edit atau Add
            if (id) {
                modal.find('form').attr('action', '/admin/users/' + id); // URL untuk update
                modal.find('form').append('@method('PUT')'); // Method spoofing untuk PUT (Edit)
            } else {
                modal.find('form').attr('action', '{{ route('admin.users.store') }}'); // URL untuk store
                modal.find('form').find('input[name="_method"]').remove(); // Hapus method spoofing jika tambah
            }
        });
    </script>
@endpush
