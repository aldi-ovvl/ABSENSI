@extends('layouts.app')

@section('title', 'Pengaturan GPS Presensi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 21s-6-5.3-6-10a6 6 0 1112 0c0 4.7-6 10-6 10z"></path>
                <circle cx="12" cy="11" r="2.2"></circle>
            </svg>
        </div>
        <div>
            <h1>Pengaturan GPS Presensi</h1>
            <p class="ujmk-sub">Konfigurasi validasi lokasi kampus saat mahasiswa melakukan presensi menggunakan kode sesi.</p>
        </div>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="ujmk-btn">← Dashboard</a>
</div>

@include('admin.partials.errors')

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="ujmk-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h2>Konfigurasi Lokasi Kampus</h2>
                <span class="ujmk-status-pill {{ $settings['enabled'] ? 'aktif' : 'nonaktif' }}">
                    {{ $settings['enabled'] ? 'GPS Aktif' : 'GPS Nonaktif' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.pengaturan.gps.update') }}" class="d-flex flex-column gap-3" novalidate>
                @csrf
                @method('PUT')

                <div class="form-check form-switch">
                    <input type="hidden" name="fitur_gps_aktif" value="0">
                    <input
                        id="fitur_gps_aktif"
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        name="fitur_gps_aktif"
                        value="1"
                        @checked(old('fitur_gps_aktif', $settings['enabled']))
                    >
                    <label class="form-check-label fw-bold" for="fitur_gps_aktif">
                        Wajibkan validasi lokasi GPS saat presensi kode sesi
                    </label>
                    @error('fitur_gps_aktif')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="gps_campus_latitude" class="ujmk-lbl">Latitude Kampus (-90 s.d. 90)</label>
                        <input
                            id="gps_campus_latitude"
                            type="number"
                            step="any"
                            name="gps_campus_latitude"
                            value="{{ old('gps_campus_latitude', $settings['latitude']) }}"
                            class="ujmk-input @error('gps_campus_latitude') is-invalid @enderror"
                            placeholder="Contoh: -6.2000000"
                        >
                        @error('gps_campus_latitude')<div class="ujmk-err">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="gps_campus_longitude" class="ujmk-lbl">Longitude Kampus (-180 s.d. 180)</label>
                        <input
                            id="gps_campus_longitude"
                            type="number"
                            step="any"
                            name="gps_campus_longitude"
                            value="{{ old('gps_campus_longitude', $settings['longitude']) }}"
                            class="ujmk-input @error('gps_campus_longitude') is-invalid @enderror"
                            placeholder="Contoh: 106.8166667"
                        >
                        @error('gps_campus_longitude')<div class="ujmk-err">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div>
                    <label for="radius_gps_default_meter" class="ujmk-lbl">Radius Lokasi yang Diizinkan (meter) <span class="text-danger">*</span></label>
                    <input
                        id="radius_gps_default_meter"
                        type="number"
                        min="1"
                        max="50000"
                        step="1"
                        name="radius_gps_default_meter"
                        value="{{ old('radius_gps_default_meter', $settings['radius_meter']) }}"
                        class="ujmk-input @error('radius_gps_default_meter') is-invalid @enderror"
                        required
                    >
                    <div class="small ujmk-sub mt-1">Default: 100 meter. Nilai harus berupa bilangan bulat positif.</div>
                    @error('radius_gps_default_meter')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div class="ujmk-actions pt-1">
                    <button type="submit" class="ujmk-btn ujmk-btn-primary">Simpan Pengaturan GPS</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="ujmk-card">
            <h2>Ketentuan Validasi GPS</h2>
            <ul class="small ujmk-sub mb-0 ps-3 d-flex flex-column gap-2">
                <li>Secara default GPS <strong>nonaktif</strong> agar presensi kode berjalan normal.</li>
                <li>GPS tidak dapat diaktifkan sebelum latitude dan longitude kampus diisi lengkap.</li>
                <li>Jarak mahasiswa dihitung langsung di <strong>server</strong> menggunakan rumus Haversine; nilai jarak dari browser selalu diabaikan.</li>
                <li>Batas akurasi GPS maksimal yang diterima server adalah <strong>{{ number_format($settings['max_accuracy_meter'], 0, ',', '.') }} meter</strong>.</li>
                <li>Lokasi hanya diminta satu kali saat mahasiswa menekan tombol presensi (tidak ada pelacakan terus-menerus).</li>
                <li>Koreksi manual oleh Dosen serta persetujuan Izin dan Sakit tidak memerlukan GPS.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
