<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — PRESENSI UJMK</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="{{ asset('css/presensi-ujmk.css') }}" rel="stylesheet">
</head>
<body>
@php
    $user = auth()->user();
    $roleName = ucfirst($user->role);

    $menuItems = match ($user->role) {
        'admin' => [
            ['label' => 'Dashboard', 'route' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['label' => 'Data Mahasiswa', 'route' => route('admin.modul', 'mahasiswa'), 'active' => request()->is('admin/modul/mahasiswa'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
            ['label' => 'Data Dosen', 'route' => route('admin.modul', 'dosen'), 'active' => request()->is('admin/modul/dosen'), 'icon' => 'M3 4h18v12H3zM8 21h8M12 16v5'],
            ['label' => 'Program Studi', 'route' => route('admin.modul', 'program-studi'), 'active' => request()->is('admin/modul/program-studi'), 'icon' => 'M12 3l9 5-9 5-9-5 9-5zM5 10.5V16c0 2 3 4 7 4s7-2 7-4v-5.5'],
            ['label' => 'Mata Kuliah', 'route' => route('admin.modul', 'mata-kuliah'), 'active' => request()->is('admin/modul/mata-kuliah'), 'icon' => 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2zM4 19a2 2 0 012-2h13'],
            ['label' => 'Kelas', 'route' => route('admin.modul', 'kelas'), 'active' => request()->is('admin/modul/kelas'), 'icon' => 'M3 21h18M5 21V5h14v16M9 9h2M13 9h2M9 13h2M13 13h2'],
            ['label' => 'Akun Pengguna', 'route' => route('admin.modul', 'akun'), 'active' => request()->is('admin/modul/akun'), 'icon' => 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 12l2 2 4-4'],
            ['label' => 'Laporan & EWS', 'route' => route('admin.modul', 'laporan'), 'active' => request()->is('admin/modul/laporan') || request()->is('admin/modul/ews'), 'icon' => 'M6 3h9l4 4v14H6zM9 12h7M9 16h7'],
        ],
        'dosen' => [
            ['label' => 'Dashboard', 'route' => route('dosen.dashboard'), 'active' => request()->routeIs('dosen.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['label' => 'Sesi Presensi', 'route' => route('dosen.modul', 'sesi'), 'active' => request()->is('dosen/modul/sesi'), 'icon' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 3'],
            ['label' => 'Daftar Kehadiran', 'route' => route('dosen.modul', 'kehadiran'), 'active' => request()->is('dosen/modul/kehadiran'), 'icon' => 'M4 4h16v16H4zM8 12l3 3 5-6'],
            ['label' => 'Rekap Presensi', 'route' => route('dosen.modul', 'rekap'), 'active' => request()->is('dosen/modul/rekap'), 'icon' => 'M5 21V11M12 21V4M19 21v-7'],
            ['label' => 'Persetujuan Izin', 'route' => route('dosen.modul', 'izin'), 'active' => request()->is('dosen/modul/izin'), 'icon' => 'M6 3h9l4 4v14H6zM9 14l2 2 4-4'],
        ],
        default => [
            ['label' => 'Home', 'route' => route('mahasiswa.dashboard'), 'active' => request()->routeIs('mahasiswa.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['label' => 'Riwayat', 'route' => route('mahasiswa.modul', 'riwayat'), 'active' => request()->is('mahasiswa/modul/riwayat'), 'icon' => 'M4 12a8 8 0 108-8 8 8 0 00-6 3M5 3v5h5M12 8v4l3 2'],
            ['label' => 'Izin', 'route' => route('mahasiswa.modul', 'izin'), 'active' => request()->is('mahasiswa/modul/izin'), 'icon' => 'M6 3h9l4 4v14H6zM9 14l2 2 4-4'],
            ['label' => 'Kode', 'route' => route('mahasiswa.modul', 'presensi'), 'active' => request()->is('mahasiswa/modul/presensi'), 'icon' => 'M3 7h18v10H3zM7 12h.01M12 12h.01M17 12h.01'],
            ['label' => 'Profil', 'route' => route('mahasiswa.modul', 'profil'), 'active' => request()->is('mahasiswa/modul/profil'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
        ],
    };

    $mobileTabs = array_slice($menuItems, 0, 4);
@endphp

<div class="ujmk-app">
    <nav class="ujmk-side" aria-label="Navigasi utama">
        <p class="ujmk-role-label">{{ $roleName }} · {{ $user->name }}</p>

        @foreach ($menuItems as $item)
            <a href="{{ $item['route'] }}" class="ujmk-nav-link {{ $item['active'] ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $item['icon'] }}"></path>
                </svg>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        <a href="{{ route('password.edit') }}" class="ujmk-nav-link {{ request()->routeIs('password.edit') ? 'active' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 11h12v10H6zM8 11V8a4 4 0 018 0v3"></path>
            </svg>
            <span>Ubah Sandi</span>
        </a>

        <form method="POST" action="{{ route('logout') }}" class="ujmk-nav-logout">
            @csrf
            <button type="submit" class="ujmk-nav-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"></path>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </nav>

    <div class="ujmk-col">
        <header class="ujmk-top">
            <a href="{{ route($user->dashboardRoute()) }}" class="ujmk-logo">
                <b>UJMK</b>
                <span>PRESENSI UJMK</span>
            </a>

            <div class="dropdown ms-auto">
                <button class="ujmk-who dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="ujmk-txt">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $roleName }} · {{ $user->username }}</small>
                    </span>
                    <span class="ujmk-av">{{ $user->initials() }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:16px;border-color:#F0CDD7!important;">
                    <li><span class="dropdown-item-text small text-muted">{{ $user->username }}</span></li>
                    <li><a class="dropdown-item" href="{{ route('password.edit') }}">Ubah Kata Sandi</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger fw-semibold">Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="ujmk-main">
            @if (session('status'))
                <div class="ujmk-okbox" role="status">{{ session('status') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <nav class="ujmk-tabs" aria-label="Navigasi bawah">
        @foreach ($mobileTabs as $tab)
            <a href="{{ $tab['route'] }}" class="ujmk-tab {{ $tab['active'] ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $tab['icon'] }}"></path>
                </svg>
                <span>{{ \Illuminate\Support\Str::limit($tab['label'], 10, '') }}</span>
            </a>
        @endforeach
    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
