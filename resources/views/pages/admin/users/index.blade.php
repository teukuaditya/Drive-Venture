@extends('layouts.admin')

@section('admin_title', 'Kelola Pengguna')

@section('content')
    <div class="container-fluid">

        <div class="adm-page-header">
            <div>
                <div class="adm-page-header__eyebrow"><i class="fas fa-users"></i> User Management</div>
                <h1 class="adm-page-header__title">Manage Users</h1>
                <p class="adm-page-header__sub">Kelola akun pengguna, peran, dan akses admin.</p>
            </div>
            <div class="adm-page-header__actions">
                <button type="button" class="adm-btn adm-btn-primary" data-toggle="modal" data-target="#userModal">
                    <i class="fas fa-plus"></i> Add User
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
                                <option value="user" @selected(($filters['role'] ?? '') === 'user')>User</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2 d-flex" style="gap:6px;">
                            <button type="submit" class="btn btn-sm btn-dark flex-fill">Filter</button>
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
    <div class="modal fade" id="userModal" tabindex="-1" role="dialog" aria-labelledby="userModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="userForm" action="{{ route('admin.users.store') }}" method="POST">
                    @csrf
                    @method('POST') <!-- Default untuk tambah user -->

                    <!-- Hidden field untuk id jika mengedit user -->
                    <input type="hidden" name="id" id="user_id">

                    <div class="modal-header">
                        <h5 class="modal-title" id="userModalLabel">Add User</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <!-- Name -->
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>

                        <!-- Email -->
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" name="email" id="email" required>
                        </div>

                        <!-- Phone -->
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" class="form-control" name="phone" id="phone">
                        </div>

                        <!-- Role -->
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select class="form-control" name="role" id="role" required>
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>

                        <!-- Password -->
                        <div class="form-group" id="passwordField">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter password (Leave blank to keep current)">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save User</button>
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
            filterForm.addEventListener('submit', function(e){ e.preventDefault(); loadUsers(filterForm.action + '?' + new URLSearchParams(new FormData(filterForm)).toString(), true); });
            var reset = document.getElementById('usersFilterReset');
            if (reset) reset.addEventListener('click', function(e){ e.preventDefault(); filterForm.reset(); loadUsers(filterForm.action, true); });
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
            modal.find('.modal-title').text(id ? 'Edit User' : 'Add User');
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
