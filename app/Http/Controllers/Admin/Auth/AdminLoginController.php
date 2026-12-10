<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        $attempt = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'admin',
        ], $request->boolean('remember'));

        if (! $attempt) {
            RateLimiter::hit($this->throttleKey($request), 60);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));
        $request->session()->regenerate();

        return redirect()->to($this->safeIntendedUrl($request));
    }

    protected function safeIntendedUrl(Request $request): string
    {
        $fallback = route('admin.dashboard.index');
        $intended = $request->session()->pull('url.intended', $fallback);

        if (! is_string($intended) || $intended === '') {
            return $fallback;
        }

        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        $intendedParts = parse_url($intended);
        $intendedHost = $intendedParts['host'] ?? null;
        $intendedPath = '/' . ltrim((string) ($intendedParts['path'] ?? '/'), '/');

        // Only allow same-host (or relative) URLs under /admin.
        if ($intendedHost && $appHost && ! hash_equals(strtolower($appHost), strtolower($intendedHost))) {
            // Allow same host as current request (e.g. tunnel/127.0.0.1).
            if (! hash_equals(strtolower($intendedHost), strtolower($request->getHost()))) {
                return $fallback;
            }
        }

        if ($intendedHost && ! $appHost && ! hash_equals(strtolower($intendedHost), strtolower($request->getHost()))) {
            return $fallback;
        }

        if (! str_starts_with($intendedPath, '/admin')) {
            return $fallback;
        }

        $blockedExact = [
            '/admin/dashboard/telemetry',
            '/admin/dashboard/export',
            '/admin/quick-search',
        ];

        if (in_array($intendedPath, $blockedExact, true)) {
            return $fallback;
        }

        if (str_starts_with($intendedPath, '/admin/notifications/')) {
            return $fallback;
        }

        if (preg_match('#^/admin/chats/.+/fetch$#', $intendedPath) === 1) {
            return $fallback;
        }

        return $intended;
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());
    }
}
