@extends('layouts.app')

@section('title', 'Ajukan Izin / Sakit')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 3h9l4 4v14H6zM12 11v6M9 14h6"></path>
            </svg>
        </div>
        <div>
            <h1>Ajukan Izin / Sakit</h1>
            <p class="ujmk-sub">Pilih sesi perkuliahan yang sedang atau sudah berlangsung dan lampirkan bukti pendukung.</p>
        </div>
    </div>
    <a href="{{ route('mahasiswa.izin.index') }}" class="ujmk-btn">← Kembali</a>
</div>

<div class="ujmk-card">
    @if ($errors->any())
        <div class="ujmk-alert" role="alert">
            Periksa kembali isian formulir pengajuan Anda.
        </div>
    @endif

    @if ($sesiList->isEmpty())
        <p class="ujmk-sub mb-0">
            Saat ini belum ada sesi perkuliahan yang sedang atau sudah berlangsung pada kelas yang Anda ikuti.
        </p>
    @else
        <form method="POST" action="{{ route('mahasiswa.izin.store') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="kelas_mata_kuliah_id" class="ujmk-lbl">Mata Kuliah &amp; Kelas</label>
                    <select id="kelas_mata_kuliah_id" name="kelas_mata_kuliah_id" class="ujmk-select">
                        <option value="">Semua mata kuliah saya</option>
                        @foreach ($kelasList as $kmk)
                            <option value="{{ $kmk->id }}" @selected((string) old('kelas_mata_kuliah_id', $selectedKmkId) === (string) $kmk->id)>
                                {{ $kmk->mataKuliah?->nama }} · {{ $kmk->kelas?->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label for="jenis" class="ujmk-lbl">Jenis Pengajuan <span class="text-danger">*</span></label>
                    <select id="jenis" name="jenis" class="ujmk-select @error('jenis') is-invalid @enderror" required>
                        <option value="">Pilih jenis pengajuan</option>
                        <option value="izin" @selected(old('jenis') === 'izin')>Izin</option>
                        <option value="sakit" @selected(old('jenis') === 'sakit')>Sakit</option>
                    </select>
                    @error('jenis')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label for="sesi_presensi_id" class="ujmk-lbl">Sesi Perkuliahan <span class="text-danger">*</span></label>
                    <select id="sesi_presensi_id" name="sesi_presensi_id" class="ujmk-select @error('sesi_presensi_id') is-invalid @enderror" required>
                        <option value="">Pilih sesi perkuliahan</option>
                        @foreach ($sesiList as $sesi)
                            @php
                                $kmk = $sesi->jadwal?->kelasMataKuliah;
                                $activeStatus = $activeRequestMap[$sesi->id] ?? null;
                                $statusLabel = $activeStatus === 'disetujui' ? 'Disetujui' : ($activeStatus === 'menunggu' ? 'Menunggu' : null);
                            @endphp
                            <option
                                value="{{ $sesi->id }}"
                                data-kmk="{{ $kmk?->id }}"
                                @selected((string) old('sesi_presensi_id', $selectedSesiId) === (string) $sesi->id)
                                @disabled($activeStatus !== null)
                            >
                                {{ $kmk?->mataKuliah?->nama }} · {{ $kmk?->kelas?->nama }} — Pertemuan {{ $sesi->pertemuan_ke }} ({{ $sesi->tanggal?->format('d/m/Y') }}, {{ $sesi->waktu_buka?->format('H:i') }}–{{ $sesi->waktu_tutup?->format('H:i') }})@if ($statusLabel) [Sudah diajukan: {{ $statusLabel }}]@endif
                            </option>
                        @endforeach
                    </select>
                    @error('sesi_presensi_id')<div class="ujmk-err">{{ $message }}</div>@enderror
                    <small class="ujmk-sub">Pengajuan yang berstatus Menunggu atau Disetujui tidak dapat dibuat ulang. Jika sebelumnya Ditolak, Anda dapat mengajukan kembali.</small>
                </div>

                <div class="col-12">
                    <label for="alasan" class="ujmk-lbl">Alasan Pengajuan <span class="text-danger">*</span></label>
                    <textarea id="alasan" name="alasan" class="ujmk-textarea @error('alasan') is-invalid @enderror" maxlength="1000" placeholder="Jelaskan alasan izin atau sakit Anda secara singkat dan jelas." required>{{ old('alasan') }}</textarea>
                    @error('alasan')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <label for="bukti" class="ujmk-lbl">Bukti Pendukung <span class="text-danger">*</span></label>
                    <input id="bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="form-control ujmk-input @error('bukti') is-invalid @enderror" required>
                    @error('bukti')<div class="ujmk-err">{{ $message }}</div>@enderror
                    <small class="ujmk-sub">Format diperbolehkan: JPG, JPEG, PNG, atau PDF. Ukuran maksimal 2 MB. File disimpan secara privat dan hanya dapat dibuka oleh Anda dan dosen pengampu.</small>
                </div>
            </div>

            <div class="ujmk-actions pt-2">
                <button type="submit" class="ujmk-btn ujmk-btn-primary">Kirim Pengajuan</button>
                <a href="{{ route('mahasiswa.izin.index') }}" class="ujmk-btn">Batal</a>
            </div>
        </form>

        <script>
            (function () {
                const kelasSelect = document.getElementById('kelas_mata_kuliah_id');
                const sesiSelect = document.getElementById('sesi_presensi_id');
                if (!kelasSelect || !sesiSelect) return;

                function filterSessions() {
                    const selectedKmk = kelasSelect.value;
                    Array.from(sesiSelect.options).forEach(function (opt) {
                        if (!opt.value) return;
                        const match = !selectedKmk || opt.dataset.kmk === selectedKmk;
                        opt.hidden = !match;
                        if (!match && opt.selected) {
                            sesiSelect.value = '';
                        }
                    });
                }

                kelasSelect.addEventListener('change', filterSessions);
                filterSessions();
            })();
        </script>
    @endif
</div>
@endsection
