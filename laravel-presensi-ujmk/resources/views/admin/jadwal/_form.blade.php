@php $isLocked = $terkunci ?? false; @endphp

@if ($isLocked)
    <div class="ujmk-alert" role="alert">
        Jadwal ini sudah memiliki sesi presensi sehingga <strong>Penugasan Kelas &amp; Mata Kuliah</strong> dikunci untuk menjaga keutuhan riwayat presensi lama. Anda tetap dapat mengubah hari, jam, ruangan, gedung, atau status aktif sesuai aturan bentrok jadwal. Buat jadwal baru jika ingin menggunakan penugasan berbeda.
    </div>
@endif

<div class="row g-3">
    <div class="col-12">
        <label for="kelas_mata_kuliah_id" class="ujmk-lbl">Penugasan Kelas &amp; Mata Kuliah <span class="text-danger">*</span></label>
        @if ($isLocked)
            <input type="hidden" name="kelas_mata_kuliah_id" value="{{ $jadwal->kelas_mata_kuliah_id }}">
        @endif
        <select id="kelas_mata_kuliah_id" @if (! $isLocked) name="kelas_mata_kuliah_id" @endif class="ujmk-select @error('kelas_mata_kuliah_id') is-invalid @enderror" @disabled($isLocked) required>
            <option value="">-- Pilih Kelas &amp; Mata Kuliah --</option>
            @foreach ($penugasanList as $item)
                <option value="{{ $item->id }}" @selected((string) old('kelas_mata_kuliah_id', $jadwal->kelas_mata_kuliah_id) === (string) $item->id)>
                    {{ $item->kelas?->nama }} · {{ $item->mataKuliah?->nama }} — {{ $item->dosen?->nama_lengkap }} ({{ $item->tahun_ajaran }} {{ ucfirst($item->semester) }})
                </option>
            @endforeach
        </select>
        @error('kelas_mata_kuliah_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="hari" class="ujmk-lbl">Hari <span class="text-danger">*</span></label>
        <select id="hari" name="hari" class="ujmk-select @error('hari') is-invalid @enderror" required>
            @foreach ($hariList as $h)
                <option value="{{ $h }}" @selected(old('hari', $jadwal->hari) === $h)>{{ $h }}</option>
            @endforeach
        </select>
        @error('hari')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-4">
        <label for="jam_mulai" class="ujmk-lbl">Jam Mulai <span class="text-danger">*</span></label>
        <input id="jam_mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai', $jadwal->jam_mulai ? substr($jadwal->jam_mulai, 0, 5) : '') }}" class="ujmk-input @error('jam_mulai') is-invalid @enderror" required>
        @error('jam_mulai')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-4">
        <label for="jam_selesai" class="ujmk-lbl">Jam Selesai <span class="text-danger">*</span></label>
        <input id="jam_selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai', $jadwal->jam_selesai ? substr($jadwal->jam_selesai, 0, 5) : '') }}" class="ujmk-input @error('jam_selesai') is-invalid @enderror" required>
        @error('jam_selesai')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="ruangan" class="ujmk-lbl">Ruangan</label>
        <input id="ruangan" type="text" name="ruangan" value="{{ old('ruangan', $jadwal->ruangan) }}" class="ujmk-input @error('ruangan') is-invalid @enderror" maxlength="60" placeholder="Lab R.201">
        @error('ruangan')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="gedung" class="ujmk-lbl">Gedung (opsional)</label>
        <input id="gedung" type="text" name="gedung" value="{{ old('gedung', $jadwal->gedung) }}" class="ujmk-input @error('gedung') is-invalid @enderror" maxlength="80" placeholder="Gedung Fakultas Teknik">
        @error('gedung')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $jadwal->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Jadwal berstatus aktif (diperiksa terhadap bentrok dosen, kelas, dan ruangan)</label>
        </div>
    </div>
    <div class="col-12">
        <p class="small text-muted mb-0">Catatan: Jadwal yang berurutan tepat (contoh: 08:00–10:00 dan 10:00–12:00) diperbolehkan dan tidak dianggap bentrok.</p>
    </div>
</div>
