@extends('layouts.app')

@section('title', 'Buka Sesi Presensi Baru')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div>
            <h1>Buka Sesi Presensi</h1>
            <p class="ujmk-sub">Pilih jadwal yang Anda ampu. Sistem akan membuat kode presensi acak aman secara otomatis di server.</p>
        </div>
    </div>
    <a href="{{ route('dosen.sesi.index') }}" class="ujmk-btn">← Kembali</a>
</div>

<div class="ujmk-card">
    @include('admin.partials.errors')

    @if ($jadwalList->isEmpty())
        <p class="ujmk-sub mb-0">Belum ada jadwal perkuliahan aktif yang ditugaskan kepada akun Anda.</p>
    @else
        <form method="POST" action="{{ route('dosen.sesi.store') }}" class="row g-3">
            @csrf
            <div class="col-12">
                <label for="jadwal_perkuliahan_id" class="ujmk-lbl">Jadwal Perkuliahan <span class="text-danger">*</span></label>
                <select id="jadwal_perkuliahan_id" name="jadwal_perkuliahan_id" class="ujmk-select @error('jadwal_perkuliahan_id') is-invalid @enderror" required>
                    <option value="">-- Pilih Jadwal Kelas yang Diampu --</option>
                    @foreach ($jadwalList as $j)
                        <option value="{{ $j->id }}" @selected((string) old('jadwal_perkuliahan_id') === (string) $j->id)>
                            {{ $j->kelasMataKuliah?->mataKuliah?->nama }} · {{ $j->kelasMataKuliah?->kelas?->nama }} — {{ $j->hari }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }} {{ $j->ruangan ? "({$j->ruangan})" : '' }}
                        </option>
                    @endforeach
                </select>
                @error('jadwal_perkuliahan_id')<div class="ujmk-err">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="durasi_menit" class="ujmk-lbl">Masa Berlaku Kode (menit) <span class="text-danger">*</span></label>
                <input id="durasi_menit" type="number" name="durasi_menit" value="{{ old('durasi_menit', 30) }}" min="5" max="240" class="ujmk-input @error('durasi_menit') is-invalid @enderror" required>
                @error('durasi_menit')<div class="ujmk-err">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="pertemuan_ke" class="ujmk-lbl">Pertemuan Ke (opsional)</label>
                <input id="pertemuan_ke" type="number" name="pertemuan_ke" value="{{ old('pertemuan_ke') }}" min="1" max="100" class="ujmk-input @error('pertemuan_ke') is-invalid @enderror" placeholder="Otomatis berurutan">
                @error('pertemuan_ke')<div class="ujmk-err">{{ $message }}</div>@enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="materi" class="ujmk-lbl">Materi / Topik (opsional)</label>
                <input id="materi" type="text" name="materi" value="{{ old('materi') }}" maxlength="255" class="ujmk-input @error('materi') is-invalid @enderror" placeholder="Contoh: Perancangan Basis Data">
                @error('materi')<div class="ujmk-err">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="catatan" class="ujmk-lbl">Catatan Sesi (opsional)</label>
                <textarea id="catatan" name="catatan" maxlength="500" class="ujmk-textarea @error('catatan') is-invalid @enderror" placeholder="Catatan tambahan untuk pertemuan ini">{{ old('catatan') }}</textarea>
                @error('catatan')<div class="ujmk-err">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <p class="small ujmk-sub mb-3">
                    Catatan keamanan: Satu kelas hanya dapat memiliki <strong>satu sesi presensi aktif</strong> pada waktu yang sama. Kode acak dibuat di server tanpa QR Code dan hanya berlaku selama sesi dibuka.
                </p>
                <button type="submit" class="ujmk-btn ujmk-btn-primary">Buka Sesi &amp; Buat Kode</button>
            </div>
        </form>
    @endif
</div>
@endsection
