@php
    $homeUrl = '/';
    $ctaUrl = '/login';
    $ctaLabel = 'Ke Halaman Masuk';

    try {
        $homeUrl = route('home');
        if (auth()->check()) {
            $ctaUrl = route(auth()->user()->dashboardRoute());
            $ctaLabel = 'Kembali ke Dashboard';
        } else {
            $ctaUrl = route('login');
        }
    } catch (\Throwable) {
        // Tetap gunakan tautan statis aman apabila layanan sesi/database sedang bermasalah.
    }
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi Kesalahan Server — PRESENSI UJMK</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="{{ asset('css/presensi-ujmk.css') }}" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4 px-3">
    <div class="ujmk-card text-center" style="max-width:460px;width:100%;">
        <div class="ujmk-rico mx-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01"></path>
            </svg>
        </div>
        <h1 class="h3 fw-bold">500 — Terjadi Kesalahan Server</h1>
        <p class="ujmk-sub">Maaf, permintaan Anda belum dapat diproses saat ini. Silakan coba beberapa saat lagi atau kembali ke halaman utama.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ $ctaUrl }}" class="ujmk-btn ujmk-btn-primary">{{ $ctaLabel }}</a>
            <a href="{{ $homeUrl }}" class="ujmk-btn">Halaman Utama</a>
        </div>
    </div>
</div>
</body>
</html>
