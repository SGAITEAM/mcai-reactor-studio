@extends('layouts.authLayout')

@section('title', 'Giriş Yap')
@section('brand', 'MCAI')
@section('compact-auth', 'true')
@section('auth-wrapper', 'authentication-basic container-p-y px-4 mcai-auth')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/mcai-auth.css') }}">
@endpush

@section('content')
<main class="authentication-inner" aria-labelledby="login-heading">
    <div class="card">
        <div class="card-body p-5 p-sm-6">
            <a href="{{ url('/') }}" class="h3 fw-bold text-primary d-inline-block mb-2 text-decoration-none" aria-label="MCAI ana sayfa">MCAI</a>
            <p class="text-body-secondary small mb-5">Nükleer Simülasyon Araştırma Platformu</p>

            <h1 id="login-heading" class="h4 mb-2">Araştırma platformuna giriş</h1>
            <p class="text-body-secondary mb-5">Çalışma alanına hesabınızla erişin.</p>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-4">
                    <label for="email" class="form-label">E-posta adresi</label>
                    <input type="email" name="email" id="email"
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}" autocomplete="username" required autofocus
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <div id="email-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Şifre</label>
                    <input type="password" name="password" id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="current-password" required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <div id="password-error" class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-5">
                    <div class="form-check mb-0">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input" @checked(old('remember'))>
                        <label for="remember" class="form-check-label">Beni hatırla</label>
                    </div>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="small">Şifremi unuttum</a>
                    @endif
                </div>

                <button type="submit" class="btn btn-primary w-100">Giriş Yap</button>
            </form>

            @if (Route::has('register'))
                <p class="text-center small mt-4 mb-0"><a href="{{ route('register') }}">Hesap oluştur</a></p>
            @endif
        </div>
    </div>
    <p class="text-center text-body-secondary small mt-4 mb-0">Sabiha Gökçen MTAL · TÜBİTAK 2204-A</p>
</main>
@endsection
