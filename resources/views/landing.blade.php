<!doctype html>
<html lang="tr" dir="ltr" data-bs-theme="light" data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MCAI — Nükleer Simülasyon Araştırma Platformu</title>
    <meta name="description" content="Monte Carlo nötron taşınımı ve açıklanabilir yapay zekâ ile nükleer simülasyon araştırma platformu.">
    <link rel="icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}">
    <style>
        body { min-height: 100vh; min-height: 100svh; display: grid; place-items: center; padding: 1.5rem; }
        .mcai-welcome { width: 100%; max-width: 40rem; }
        .mcai-welcome h1 { letter-spacing: .08em; }
        .mcai-welcome p { line-height: 1.75; }
    </style>
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/template-customizer.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}?v={{ filemtime(public_path('assets/js/config.js')) }}"></script>
</head>
<body>
    <main class="card mcai-welcome">
        <div class="card-body p-5 p-sm-6">
            <h1 class="text-primary fw-bold mb-3">MCAI</h1>
            <h2 class="h4 mb-4">Nükleer Simülasyon Araştırma Platformu</h2>
            <p class="mb-5">Monte Carlo nötron taşınımı ve açıklanabilir yapay zekâ ile geliştirilen araştırma platformunda senaryoları inceleyin ve model tahminlerini etkileşimli olarak keşfedin.</p>
            <a class="btn btn-primary" href="{{ route('login') }}">Giriş Yap</a>
        </div>
    </main>
</body>
</html>
