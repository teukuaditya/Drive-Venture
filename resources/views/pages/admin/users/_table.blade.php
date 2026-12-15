<div class="table-responsive">
    <table class="table adm-table" id="dataTable" data-server="true" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ __("ui.user") }}</th>
                <th>{{ __("ui.email") }}</th>
                <th>Phone</th>
                <th>Role</th>
                <th style="width:110px;">{{ __("ui.actions") }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                @php
                    $nameParts = preg_split('/\s+/', trim($user->name ?? 'U'));
                    $initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
                    $role = strtolower($user->role ?? 'user');
                @endphp
                <tr>
                    <td class="adm-num adm-id">#{{ $user->id }}</td>
                    <td>
                        <div class="adm-user-cell">
                            <span class="adm-avatar">{{ $initials }}</span>
                            <div>
                                <div class="adm-user-cell__name">{{ $user->name }}</div>
                                <div class="adm-user-cell__sub">ID #{{ $user->id }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @if($user->phone)
                            <span class="adm-num">{{ $user->phone }}</span>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($role === 'admin')
                            <span class="adm-badge adm-badge--primary">Admin</span>
                        @else
                            <span class="adm-badge adm-badge--gray">{{ __("ui.user") }}</span>
                        @endif
                    </td>
                    <td>
                        <div class="dropdown adm-action-dropdown">
                            <button class="btn btn-adm-action dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-ellipsis-h"></i> {{ __("ui.actions") }}
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item text-warning" data-toggle="modal"
                                    data-target="#userModal" data-id="{{ $user->id }}"
                                    data-name="{{ $user->name }}" data-email="{{ $user->email }}"
                                    data-phone="{{ $user->phone }}" data-role="{{ $user->role }}">
                                    <i class="fas fa-pen"></i> {{ __("ui.edit") }}
                                </a>
                                <form action="{{ route('admin.users.destroy', $user->id) }}"
                                    method="POST" class="m-0"
                                    data-confirm="{{ app()->getLocale()==='en' ? 'Are you sure you want to delete this user?' : 'Are you sure you want to delete this user?' }}" data-confirm-title="{{ __('ui.delete') }} {{ __('ui.user') }}">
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
                    <td colspan="6">
                        <div class="adm-empty">
                            <i class="fas fa-inbox"></i>
                            <strong>{{ __('ui.no_users_found') }}</strong>
                            <p>Coba ubah filter atau kata kunci pencarian.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap:10px;">
    <div class="small text-muted">
        {{ __('ui.showing_entries', ['from' => $users->firstItem() ?? 0, 'to' => $users->lastItem() ?? 0, 'total' => $users->total()]) }}
    </div>
    @if($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif
</div>
