@extends('layouts.main')

@section('title', 'Verifikasi Email | DRVN')
@section('hide-header', true)
@section('hide-footer', true)
@section('body-class', 'auth-page')

@section('content')
<div class="app-auth">
    <div class="app-auth__card" style="max-width:560px;grid-template-columns:1fr;">
        <div class="app-auth__form">
            <a href="{{ route('user.home') }}" class="app-auth__back" style="margin-bottom:18px;">
                <i class="fa fa-arrow-left"></i> Kembali ke beranda
            </a>
            <div class="app-auth__head">
                <h2>Verifikasi email Anda</h2>
                <p>Sebelum lanjut, cek link verifikasi yang sudah dikirim ke email Anda.</p>
            </div>

            @if (session('resent'))
                <div class="app-auth__alert-error" style="background:#F0FDF4;border-color:#BBF7D0;color:#166534;" role="alert">
                    Link verifikasi baru sudah dikirim ke alamat email Anda.
                </div>
            @endif

            <p style="font-size:14px;color:#4B5563;margin-bottom:16px;">
                Jika belum menerima email, Anda bisa meminta kirim ulang.
            </p>

            <form method="POST" action="{{ route('verification.resend') }}">
                @csrf
                <button type="submit" class="app-auth__submit">Kirim Ulang Email Verifikasi</button>
            </form>
        </div>
    </div>
</div>
@endsection
