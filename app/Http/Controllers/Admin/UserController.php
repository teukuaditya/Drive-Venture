<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(\Illuminate\Http\Request $request): \Illuminate\View\View|\Illuminate\Http\JsonResponse
    {
        $query = User::query()->latest('id');
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        $role = trim((string) $request->input('role', ''));
        if (in_array($role, ['admin', 'user'], true)) {
            $query->where('role', $role);
        }
        $users = $query->paginate(20)->withQueryString();
        $filters = ['q' => $search, 'role' => $role];
        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.admin.users._table', compact('users'))->render(),
                'total' => $users->total(),
            ]);
        }

        return view('pages.admin.users.index', compact('users', 'filters'));
    }

    public function store(AdminUserRequest $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => bcrypt($validated['password']),
        ]);
        $user->forceFill(['role' => $validated['role']])->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User has been added successfully.');
    }

    public function update(AdminUserRequest $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validated();

        $newRole = $validated['role'] ?? $user->role;
        if ($user->role === 'admin' && $newRole !== 'admin') {
            if (Auth::id() === $user->id) {
                return redirect()
                    ->route('admin.users.index')
                    ->with('error', 'Anda tidak dapat menurunkan role akun sendiri.');
            }
            if (User::where('role', 'admin')->count() <= 1) {
                return redirect()
                    ->route('admin.users.index')
                    ->with('error', 'Tidak dapat menurunkan role admin terakhir.');
            }
        }

        // Password hanya di-update jika dikosongkan tidak; kalau diisi, hash dulu
        if ($request->filled('password')) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        $role = $validated['role'] ?? $user->role;
        unset($validated['role']);

        $user->update($validated);
        $user->forceFill(['role' => $role])->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User has been updated successfully.');
    }

    public function destroy(User $user): \Illuminate\Http\RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri dari halaman admin.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Tidak dapat menghapus admin terakhir.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
