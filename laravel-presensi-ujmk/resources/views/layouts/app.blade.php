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

    $mobilePrimaryKeys = match ($user->role) {
        'admin' => ['dashboard', 'mahasiswa', 'dosen', 'laporan'],
        'dosen' => ['dashboard', 'sesi', 'kehadiran', 'izin'],
        default => ['dashboard', 'riwayat', 'izin', 'presensi'],
    };

    $menuItems = match ($user->role) {
        'admin' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Home', 'route' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['key' => 'program-studi', 'label' => 'Program Studi', 'short' => 'Prodi', 'route' => route('admin.program-studi.index'), 'active' => request()->routeIs('admin.program-studi.*'), 'icon' => 'M12 3l9 5-9 5-9-5 9-5zM5 10.5V16c0 2 3 4 7 4s7-2 7-4v-5.5'],
            ['key' => 'kelas', 'label' => 'Kelas', 'short' => 'Kelas', 'route' => route('admin.kelas.index'), 'active' => request()->routeIs('admin.kelas.*'), 'icon' => 'M3 21h18M5 21V5h14v16M9 9h2M13 9h2M9 13h2M13 13h2'],
            ['key' => 'mahasiswa', 'label' => 'Data Mahasiswa', 'short' => 'Mahasiswa', 'route' => route('admin.mahasiswa.index'), 'active' => request()->routeIs('admin.mahasiswa.*'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
            ['key' => 'dosen', 'label' => 'Data Dosen', 'short' => 'Dosen', 'route' => route('admin.dosen.index'), 'active' => request()->routeIs('admin.dosen.*'), 'icon' => 'M3 4h18v12H3zM8 21h8M12 16v5'],
            ['key' => 'mata-kuliah', 'label' => 'Mata Kuliah', 'short' => 'Matkul', 'route' => route('admin.mata-kuliah.index'), 'active' => request()->routeIs('admin.mata-kuliah.*'), 'icon' => 'M4 5a2 2 0 012-2h13v18H6a2 2 0 01-2-2zM4 19a2 2 0 012-2h13'],
            ['key' => 'penugasan', 'label' => 'Penugasan Dosen', 'short' => 'Tugas', 'route' => route('admin.penugasan.index'), 'active' => request()->routeIs('admin.penugasan.*'), 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 012 2M9 14l2 2 4-4'],
            ['key' => 'peserta-kelas', 'label' => 'Peserta Kelas', 'short' => 'Peserta', 'route' => route('admin.peserta-kelas.index'), 'active' => request()->routeIs('admin.peserta-kelas.*'), 'icon' => 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75'],
            ['key' => 'jadwal', 'label' => 'Jadwal Kuliah', 'short' => 'Jadwal', 'route' => route('admin.jadwal.index'), 'active' => request()->routeIs('admin.jadwal.*'), 'icon' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z'],
            ['key' => 'akun', 'label' => 'Akun Pengguna', 'short' => 'Akun', 'route' => route('admin.akun.index'), 'active' => request()->routeIs('admin.akun.*'), 'icon' => 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 12l2 2 4-4'],
            ['key' => 'laporan', 'label' => 'Laporan Presensi', 'short' => 'Laporan', 'route' => route('admin.laporan.index'), 'active' => request()->routeIs('admin.laporan.*'), 'icon' => 'M6 3h9l4 4v14H6zM9 12h7M9 16h7'],
            ['key' => 'ews', 'label' => 'Early Warning (EWS)', 'short' => 'EWS', 'route' => route('admin.ews.index'), 'active' => request()->routeIs('admin.ews.*'), 'icon' => 'M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01'],
            ['key' => 'pengaturan-gps', 'label' => 'Pengaturan GPS', 'short' => 'GPS', 'route' => route('admin.pengaturan.gps.edit'), 'active' => request()->routeIs('admin.pengaturan.gps.*'), 'icon' => 'M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0zM12 13a3 3 0 100-6 3 3 0 000 6z'],
            ['key' => 'profil', 'label' => 'Profil Saya', 'short' => 'Profil', 'route' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
        ],
        'dosen' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Home', 'route' => route('dosen.dashboard'), 'active' => request()->routeIs('dosen.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['key' => 'sesi', 'label' => 'Sesi Presensi', 'short' => 'Sesi', 'route' => route('dosen.sesi.index'), 'active' => request()->routeIs('dosen.sesi.index', 'dosen.sesi.create', 'dosen.sesi.show'), 'icon' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 3'],
            ['key' => 'kehadiran', 'label' => 'Daftar Kehadiran', 'short' => 'Hadir', 'route' => route('dosen.kehadiran.index'), 'active' => request()->routeIs('dosen.kehadiran.*', 'dosen.sesi.kehadiran'), 'icon' => 'M4 4h16v16H4zM8 12l3 3 5-6'],
            ['key' => 'rekap', 'label' => 'Rekap Presensi', 'short' => 'Rekap', 'route' => route('dosen.rekap.index'), 'active' => request()->routeIs('dosen.rekap.*'), 'icon' => 'M5 21V11M12 21V4M19 21v-7'],
            ['key' => 'izin', 'label' => 'Persetujuan Izin', 'short' => 'Izin', 'route' => route('dosen.izin.index'), 'active' => request()->routeIs('dosen.izin.*'), 'icon' => 'M6 3h9l4 4v14H6zM9 14l2 2 4-4'],
            ['key' => 'profil', 'label' => 'Profil Saya', 'short' => 'Profil', 'route' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
        ],
        default => [
            ['key' => 'dashboard', 'label' => 'Home', 'short' => 'Home', 'route' => route('mahasiswa.dashboard'), 'active' => request()->routeIs('mahasiswa.dashboard'), 'icon' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z'],
            ['key' => 'riwayat', 'label' => 'Riwayat', 'short' => 'Riwayat', 'route' => route('mahasiswa.riwayat.index'), 'active' => request()->routeIs('mahasiswa.riwayat.*'), 'icon' => 'M4 12a8 8 0 108-8 8 8 0 00-6 3M5 3v5h5M12 8v4l3 2'],
            ['key' => 'izin', 'label' => 'Izin', 'short' => 'Izin', 'route' => route('mahasiswa.izin.index'), 'active' => request()->routeIs('mahasiswa.izin.*'), 'icon' => 'M6 3h9l4 4v14H6zM9 14l2 2 4-4'],
            ['key' => 'presensi', 'label' => 'Kode Presensi', 'short' => 'Kode', 'route' => route('mahasiswa.presensi.create'), 'active' => request()->routeIs('mahasiswa.presensi.*'), 'icon' => 'M3 7h18v10H3zM7 12h.01M12 12h.01M17 12h.01'],
            ['key' => 'profil', 'label' => 'Profil Saya', 'short' => 'Profil', 'route' => route('profile.show'), 'active' => request()->routeIs('profile.*'), 'icon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
        ],
    };

    $mobileTabs = array_values(array_filter(
        $menuItems,
        fn (array $item) => in_array($item['key'], $mobilePrimaryKeys, true)
    ));
    $mobileMoreItems = array_values(array_filter(
        $menuItems,
        fn (array $item) => ! in_array($item['key'], $mobilePrimaryKeys, true)
    ));
    $moreActive = request()->routeIs('password.edit')
        || collect($mobileMoreItems)->contains(fn (array $item) => $item['active']);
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
                    <li><a class="dropdown-item" href="{{ route('profile.show') }}">Profil Saya</a></li>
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
            @if (session('warning'))
                <div class="ujmk-alert" role="alert">{{ session('warning') }}</div>
            @endif

            @if (session('status'))
                <div class="ujmk-okbox" role="status">{{ session('status') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    <nav class="ujmk-tabs" aria-label="Navigasi bawah">
        @foreach ($mobileTabs as $tab)
            <a href="{{ $tab['route'] }}" class="ujmk-tab {{ $tab['active'] ? 'active' : '' }}" aria-label="{{ $tab['label'] }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $tab['icon'] }}"></path>
                </svg>
                <span>{{ $tab['short'] }}</span>
            </a>
        @endforeach

        <div class="dropup ujmk-tab-wrap">
            <button
                type="button"
                class="ujmk-tab ujmk-tab-btn {{ $moreActive ? 'active' : '' }}"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Menu lainnya"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h.01M12 12h.01M19 12h.01"></path>
                </svg>
                <span>Lainnya</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end ujmk-more-menu">
                <li class="dropdown-header small fw-bold" style="color:#8A1538;">Menu {{ $roleName }}</li>
                @foreach ($mobileMoreItems as $item)
                    <li>
                        <a href="{{ $item['route'] }}" class="dropdown-item ujmk-more-item {{ $item['active'] ? 'active' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $item['icon'] }}"></path>
                            </svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a href="{{ route('password.edit') }}" class="dropdown-item ujmk-more-item {{ request()->routeIs('password.edit') ? 'active' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 11h12v10H6zM8 11V8a4 4 0 018 0v3"></path>
                        </svg>
                        <span>Ubah Sandi</span>
                    </a>
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item ujmk-more-item text-danger fw-semibold">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"></path>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
