<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Handle the user after authenticated.
     * Redirect based on user role.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function authenticated(Request $request, $user)
    {
        // Jika pengguna adalah admin, arahkan ke halaman admin
        if ($user->role == 'admin') {
            return redirect()->route('admin.dashboard.index'); // Ganti dengan rute admin yang sesuai
        }

        // Jika pengguna bukan admin, arahkan ke halaman user
        return redirect()->route('user.home'); // Ganti dengan rute user yang sesuai
    }

    protected function loggedOut(Request $request)
    {
        if ($request->is('admin/*')) {
            return redirect()->route('admin.login');
        }

        return redirect('/');
    }
}
