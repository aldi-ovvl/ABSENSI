@extends('layouts.app')

@section('title', 'Input Kode Presensi')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 7h18v10H3zM7 12h.01M12 12h.01M17 12h.01"></path>
            </svg>
        </div>
        <div>
            <h1>Input Kode Presensi</h1>
            <p class="ujmk-sub">Masukkan kode yang dibagikan dosen saat perkuliahan berlangsung. Kode divalidasi langsung di server.</p>
        </div>
    </div>
    <a href="{{ route('mahasiswa.riwayat.index') }}" class="ujmk-btn">Riwayat Presensi</a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="ujmk-card">
            <h2>Masukkan Kode Sesi</h2>

            @if ($terkunciDetik > 0)
                <div class="ujmk-alert" role="alert">
                    Terlalu banyak percobaan kode yang salah. Silakan tunggu sekitar {{ max(1, (int) ceil($terkunciDetik / 60)) }} menit sebelum mencoba kembali.
                </div>
            @elseif ($sisaPercobaan < 5)
                <p class="small text-muted mb-0">Sisa percobaan sebelum pembatasan sementara: <strong>{{ $sisaPercobaan }} kali</strong>.</p>
            @endif

            @if (! empty($gpsSettings['enabled']))
                <div class="p-3 rounded-4 border small" style="background:#FBEFF2;border-color:#F0CDD7!important;">
                    <strong>Validasi Lokasi GPS Aktif</strong><br>
                    <span class="ujmk-sub">
                        Saat Anda menekan tombol presensi, browser akan meminta izin lokasi satu kali (radius maks. <strong>{{ $gpsSettings['radius_meter'] }} m</strong>, akurasi maks. <strong>{{ number_format($gpsSettings['max_accuracy_meter'], 0, ',', '.') }} m</strong>). Aplikasi tidak melacak lokasi secara terus-menerus.
                    </span>
                </div>
            @endif

            @error('lokasi')<div class="ujmk-alert" role="alert">{{ $message }}</div>@enderror
            <div id="gps-client-error" class="ujmk-alert d-none" role="alert"></div>

            <form
                id="form-presensi-kode"
                method="POST"
                action="{{ route('mahasiswa.presensi.store') }}"
                class="d-flex flex-column gap-3"
                data-gps-enabled="{{ ! empty($gpsSettings['enabled']) ? '1' : '0' }}"
                novalidate
            >
                @csrf
                <input type="hidden" name="latitude" id="gps-latitude" value="">
                <input type="hidden" name="longitude" id="gps-longitude" value="">
                <input type="hidden" name="akurasi_meter" id="gps-accuracy" value="">
                <div>
                    <label for="kode_sesi" class="ujmk-lbl">Kode Presensi <span class="text-danger">*</span></label>
                    <input
                        id="kode_sesi"
                        type="text"
                        name="kode_sesi"
                        value="{{ old('kode_sesi') }}"
                        maxlength="12"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        class="ujmk-input fw-bold @error('kode_sesi') is-invalid @enderror"
                        style="letter-spacing:2px;text-transform:uppercase;font-size:18px;"
                        placeholder="CONTOH: K7M9P2Q4"
                        @disabled($terkunciDetik > 0)
                        required
                    >
                    @error('kode_sesi')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>
                <button id="btn-submit-presensi" type="submit" class="ujmk-btn ujmk-btn-primary" @disabled($terkunciDetik > 0)>Kirim Kode &amp; Catat Hadir</button>
            </form>
            <p class="small ujmk-sub mb-0">
                Presensi dicatat atas akun login <strong>{{ $mahasiswa->nama_lengkap }} ({{ $mahasiswa->nim }})</strong> dengan status Hadir (H). Mahasiswa tidak dapat mengubah status presensinya sendiri.
            </p>
            @if (! empty($gpsSettings['enabled']))
                <script>
                    (function () {
                        const form = document.getElementById('form-presensi-kode');
                        if (!form || form.dataset.gpsEnabled !== '1') return;

                        const latInput = document.getElementById('gps-latitude');
                        const lonInput = document.getElementById('gps-longitude');
                        const accInput = document.getElementById('gps-accuracy');
                        const errBox = document.getElementById('gps-client-error');
                        const btn = document.getElementById('btn-submit-presensi');
                        let submittingWithLocation = false;

                        function showGpsError(msg) {
                            errBox.textContent = msg;
                            errBox.classList.remove('d-none');
                            btn.disabled = false;
                            btn.textContent = 'Kirim Kode & Catat Hadir';
                        }

                        form.addEventListener('submit', function (event) {
                            if (submittingWithLocation) return;

                            event.preventDefault();
                            errBox.classList.add('d-none');

                            const code = (document.getElementById('kode_sesi').value || '').trim();
                            if (!code) {
                                showGpsError('Kode presensi wajib diisi.');
                                return;
                            }

                            if (!navigator.geolocation) {
                                showGpsError('Browser Anda tidak mendukung layanan lokasi GPS. Gunakan perangkat atau browser lain yang mendukung GPS.');
                                return;
                            }

                            btn.disabled = true;
                            btn.textContent = 'Mengambil lokasi GPS...';

                            navigator.geolocation.getCurrentPosition(
                                function (position) {
                                    latInput.value = String(position.coords.latitude);
                                    lonInput.value = String(position.coords.longitude);
                                    accInput.value = String(position.coords.accuracy);
                                    submittingWithLocation = true;
                                    form.submit();
                                },
                                function (err) {
                                    if (err && err.code === 1) {
                                        showGpsError('Izin lokasi GPS ditolak. Aktifkan izin lokasi di browser lalu coba kembali.');
                                    } else if (err && err.code === 3) {
                                        showGpsError('Permintaan lokasi GPS melewati batas waktu. Pastikan GPS perangkat aktif lalu coba kembali.');
                                    } else {
                                        showGpsError('Lokasi GPS tidak tersedia saat ini. Pastikan GPS perangkat aktif dan coba kembali.');
                                    }
                                },
                                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                            );
                        });
                    })();
                </script>
            @endif
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="ujmk-card">
            <h2>Sesi Aktif di Kelas Anda</h2>
            @forelse ($sesiAktifList as $sesi)
                @php
                    $sudah = in_array((int) $sesi->id, $sudahPresensiIds, true);
                    $terdaftarSetelah = in_array((int) $sesi->id, $terdaftarSetelahMulaiIds, true);
                @endphp
                <div class="ujmk-rec">
                    <div>
                        <strong>{{ $sesi->jadwal?->kelasMataKuliah?->mataKuliah?->nama }}</strong><br>
                        <small class="ujmk-sub">
                            {{ $sesi->jadwal?->kelasMataKuliah?->dosen?->nama_lengkap }} · {{ $sesi->jadwal?->kelasMataKuliah?->kelas?->nama }} · Pertemuan {{ $sesi->pertemuan_ke }}<br>
                            Berakhir pukul {{ $sesi->waktu_tutup?->format('H:i') }} ({{ config('app.timezone') }})
                        </small>
                    </div>
                    @if ($sudah)
                        <span class="ujmk-st H">Sudah Hadir</span>
                    @elseif ($terdaftarSetelah)
                        <span class="ujmk-status-pill nonaktif">Terdaftar setelah sesi dimulai</span>
                    @else
                        <span class="ujmk-status-pill aktif">Menunggu Kode</span>
                    @endif
                </div>
            @empty
                <p class="ujmk-sub mb-0">Saat ini tidak ada sesi presensi yang sedang dibuka pada kelas yang Anda ikuti.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
