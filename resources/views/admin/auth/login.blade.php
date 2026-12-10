<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login | {{ config('app.name', 'DRVN') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/drvn-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/font-awesome-4.7.0/css/font-awesome.min.css') }}">
    <style>
        :root {
            --bg: #0f1117;
            --bg2: #171923;
            --card: #1c2030;
            --card-border: #2a2f42;
            --text: #eef0f6;
            --muted: #9aa3b8;
            --indigo: #6366f1;
            --indigo-2: #818cf8;
            --danger: #f87171;
            --danger-bg: rgba(248, 113, 113, 0.10);
            --input-bg: #121622;
            --input-border: #31384d;
            --input-radius: 12px;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            min-height: 100dvh;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(900px 420px at 10% -10%, rgba(99,102,241,.22), transparent 60%),
                radial-gradient(700px 360px at 100% 100%, rgba(129,140,248,.18), transparent 60%),
                linear-gradient(180deg, #0d1018 0%, #131722 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }
        .admin-login { width: 100%; max-width: 440px; }
        .admin-login__brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 22px;
            color: var(--text);
            font-family: 'Poppins', Inter, "Segoe UI", Arial, sans-serif;
            font-weight: 800;
            letter-spacing: .06em;
            font-size: 15px;
        }
        .admin-login__brand img { width: 38px; height: 38px; border-radius: 10px; }
        .admin-login__card {
            background: rgba(28, 32, 48, .96);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 28px 28px 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,.35);
            backdrop-filter: blur(8px);
            color-scheme: dark;
        }
        .admin-login__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #a5b4fc;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .admin-login__title { font-size: 26px; font-weight: 700; margin: 0 0 6px; color: #fff; }
        .admin-login__sub { margin: 0 0 20px; color: var(--muted); font-size: 14px; line-height: 1.5; }
        .admin-login__alert {
            background: var(--danger-bg);
            border: 1px solid rgba(248,113,113,.35);
            color: #fecaca;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .admin-login__field { margin-bottom: 14px; }
        .admin-login__field label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: #d7dbea;
        }
        .admin-login__field input[type="email"],
        .admin-login__field input[type="password"],
        .admin-login__field input[type="text"] {
            width: 100%;
            min-height: 50px;
            padding: 14px 14px;
            border-radius: 12px;
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            color: var(--text);
            font-size: 14px;
            outline: none;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        .admin-login__field.is-float { position: relative; }
        .admin-login__field.is-float .admin-login__pass-wrap { position: relative; }
        .admin-login__field.is-float > label,
        .admin-login__field.is-float .admin-login__pass-wrap > label {
            position: absolute;
            left: 12px;
            top: 16px;
            margin: 0;
            padding: 0 6px;
            font-size: 14px;
            font-weight: 500;
            color: #9aa3b8;
            line-height: 1.2;
            pointer-events: none;
            transition: top .18s ease, font-size .18s ease, color .18s ease;
            background: transparent;
            z-index: 2;
        }
        .admin-login__field.is-float input:focus ~ label,
        .admin-login__field.is-float input:not(:placeholder-shown) ~ label,
        .admin-login__field.is-float input:-webkit-autofill ~ label {
            top: -7px;
            font-size: 11px;
            font-weight: 700;
            color: var(--indigo-2);
            background: var(--card);
        }
        .admin-login__field.is-float input.is-invalid ~ label { color: var(--danger); }
        .admin-login__field input::placeholder { color: #7f88a1; }
        .admin-login__field input:focus {
            border-color: #818cf8;
            box-shadow: 0 0 0 4px rgba(99,102,241,.16);
        }
        .admin-login__field input.is-invalid { border-color: rgba(248,113,113,.8); }
        .admin-login__field input:-webkit-autofill,
        .admin-login__field input:-webkit-autofill:hover,
        .admin-login__field input:-webkit-autofill:focus,
        .admin-login__field input:-webkit-autofill:active {
            -webkit-text-fill-color: var(--text) !important;
            -webkit-box-shadow: 0 0 0 1000px var(--input-bg) inset !important;
            box-shadow: 0 0 0 1000px var(--input-bg) inset !important;
            caret-color: var(--text);
            border-radius: var(--input-radius);
            transition: background-color 9999s ease-out 0s;
        }
        .admin-login__field input.is-invalid:-webkit-autofill,
        .admin-login__field input.is-invalid:-webkit-autofill:hover,
        .admin-login__field input.is-invalid:-webkit-autofill:focus,
        .admin-login__field input.is-invalid:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 1000px var(--input-bg) inset, 0 0 0 1px rgba(248,113,113,.8) !important;
            box-shadow: 0 0 0 1000px var(--input-bg) inset, 0 0 0 1px rgba(248,113,113,.8) !important;
        }
        .admin-login__pass-wrap { position: relative; }
        .admin-login__pass-wrap input { padding-right: 44px; }
        .admin-login__toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #a3abc2;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            cursor: pointer;
        }
        .admin-login__toggle:hover { color: #fff; background: rgba(255,255,255,.05); }
        .admin-login__toggle:focus-visible,
        .admin-login__submit:focus-visible,
        .admin-login__remember input:focus-visible,
        .admin-login__back:focus-visible {
            outline: 2px solid #a5b4fc;
            outline-offset: 2px;
        }
        .admin-login__row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 4px 0 18px;
        }
        .admin-login__remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            color: #cfd5e6;
            font-size: 13px;
            line-height: 1.2;
            cursor: pointer;
        }
        .admin-login__remember input {
            width: 16px; height: 16px; margin: 0; accent-color: var(--indigo); flex: 0 0 auto;
        }
        .admin-login__submit {
            width: 100%;
            min-height: 46px;
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            background: linear-gradient(120deg, var(--indigo), #7c6cf3);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(79,70,229,.30);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .admin-login__submit:hover { transform: translateY(-1px); box-shadow: 0 14px 28px rgba(79,70,229,.38); }
        .admin-login__submit:active { transform: none; }
        .admin-login__footer {
            margin-top: 16px;
            display: flex;
            justify-content: center;
        }
        .admin-login__back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #a3abc2;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 10px;
            transition: color .2s ease, background-color .2s ease, transform .2s ease;
        }
        .admin-login__back i { transition: transform .2s ease; }
        .admin-login__back:hover {
            color: #c7d2fe;
            background: rgba(99, 102, 241, 0.12);
            text-decoration: none;
            transform: translateY(-1px);
        }
        .admin-login__back:hover i { transform: translateX(-3px); }
        @media (max-width: 420px) {
            .admin-login__card { padding: 22px 18px 20px; border-radius: 16px; }
            .admin-login__title { font-size: 23px; }
            .admin-login__row { align-items: flex-start; }
        }
        @media (max-height: 760px) {
            body { padding: 14px 14px; }
            .admin-login__brand { margin-bottom: 14px; }
            .admin-login__card { padding: 22px 22px 20px; }
            .admin-login__sub { margin-bottom: 16px; }
            .admin-login__field { margin-bottom: 12px; }
        }
    </style>
</head>
<body>
    <div class="admin-login">
        <div class="admin-login__brand">
            <img src="{{ asset('images/drvn-logo.png') }}" alt="DRVN">
            <span>DRVN ADMIN</span>
        </div>

        <div class="admin-login__card">
            <div class="admin-login__eyebrow"><i class="fa fa-shield" aria-hidden="true"></i> Admin Panel</div>
            <h1 class="admin-login__title">Login Admin</h1>
            <p class="admin-login__sub">Masuk untuk mengelola dashboard dan data toko.</p>

            @if ($errors->any())
                <div class="admin-login__alert" role="alert" aria-live="assertive">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('error'))
                <div class="admin-login__alert" role="alert" aria-live="assertive">
                    {{ session('error') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}">
                @csrf

                <div class="admin-login__field is-float">
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           placeholder=" " required autocomplete="username" autofocus
                           aria-invalid="{{ $errors->any() ? 'true' : 'false' }}"
                           class="{{ $errors->any() ? 'is-invalid' : '' }}">
                    <label for="email">Email</label>
                </div>

                <div class="admin-login__field is-float">
                    <div class="admin-login__pass-wrap">
                        <input type="password" id="password" name="password" placeholder=" " 
                               required autocomplete="current-password"
                               aria-invalid="{{ $errors->any() ? 'true' : 'false' }}"
                               class="{{ $errors->any() ? 'is-invalid' : '' }}">
                        <label for="password">Password</label>
                        <button type="button" class="admin-login__toggle" data-target="password"
                                aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                            <i class="fa fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="admin-login__row">
                    <label class="admin-login__remember" for="remember">
                        <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="admin-login__submit">Masuk ke Dashboard</button>
            </form>

            <div class="admin-login__footer">
                <a class="admin-login__back" href="{{ route('user.home') }}">
                    <i class="fa fa-arrow-left" aria-hidden="true"></i> Kembali ke toko
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.admin-login__toggle');
            if (!btn) return;
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = '<i class="fa ' + (show ? 'fa-eye-slash' : 'fa-eye') + '" aria-hidden="true"></i>';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            btn.setAttribute('title', show ? 'Sembunyikan password' : 'Tampilkan password');
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            input.focus({ preventScroll: true });
        });
    </script>
</body>
</html>
