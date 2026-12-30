@php $isLocked = $terkunci ?? false; @endphp

@if ($isLocked)
    <div class="ujmk-alert" role="alert">
        Penugasan ini sudah memiliki sesi presensi sehingga <strong>Kelas</strong>, <strong>Mata Kuliah</strong>, dan <strong>Dosen Pengampu</strong> dikunci untuk menjaga keutuhan riwayat presensi lama. Jika perlu mengganti salah satunya, silakan buat penugasan baru.
    </div>
@endif

<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="kelas_id" class="ujmk-lbl">Kelas <span class="text-danger">*</span></label>
        @if ($isLocked)
            <input type="hidden" name="kelas_id" value="{{ $penugasan->kelas_id }}">
        @endif
        <select id="kelas_id" @if (! $isLocked) name="kelas_id" @endif class="ujmk-select @error('kelas_id') is-invalid @enderror" @disabled($isLocked) required>
            <option value="">-- Pilih Kelas --</option>
            @foreach ($kelasList as $kelas)
                <option value="{{ $kelas->id }}" @selected((string) old('kelas_id', $penugasan->kelas_id) === (string) $kelas->id)>
                    {{ $kelas->nama }} ({{ $kelas->programStudi?->kode }} · {{ $kelas->kode }})
                </option>
            @endforeach
        </select>
        @error('kelas_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="mata_kuliah_id" class="ujmk-lbl">Mata Kuliah <span class="text-danger">*</span></label>
        @if ($isLocked)
            <input type="hidden" name="mata_kuliah_id" value="{{ $penugasan->mata_kuliah_id }}">
        @endif
        <select id="mata_kuliah_id" @if (! $isLocked) name="mata_kuliah_id" @endif class="ujmk-select @error('mata_kuliah_id') is-invalid @enderror" @disabled($isLocked) required>
            <option value="">-- Pilih Mata Kuliah --</option>
            @foreach ($mataKuliahList as $mk)
                <option value="{{ $mk->id }}" @selected((string) old('mata_kuliah_id', $penugasan->mata_kuliah_id) === (string) $mk->id)>
                    {{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->programStudi?->kode }})
                </option>
            @endforeach
        </select>
        @error('mata_kuliah_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="dosen_id" class="ujmk-lbl">Dosen Pengampu <span class="text-danger">*</span></label>
        @if ($isLocked)
            <input type="hidden" name="dosen_id" value="{{ $penugasan->dosen_id }}">
        @endif
        <select id="dosen_id" @if (! $isLocked) name="dosen_id" @endif class="ujmk-select @error('dosen_id') is-invalid @enderror" @disabled($isLocked) required>
            <option value="">-- Pilih Dosen --</option>
            @foreach ($dosenList as $dsn)
                <option value="{{ $dsn->id }}" @selected((string) old('dosen_id', $penugasan->dosen_id) === (string) $dsn->id)>
                    {{ $dsn->nama_gelar }} {{ $dsn->nidn ? "({$dsn->nidn})" : '' }}
                </option>
            @endforeach
        </select>
        @error('dosen_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="tahun_ajaran" class="ujmk-lbl">Tahun Ajaran <span class="text-danger">*</span></label>
        <input id="tahun_ajaran" type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', $penugasan->tahun_ajaran) }}" class="ujmk-input @error('tahun_ajaran') is-invalid @enderror" maxlength="20" placeholder="2026/2027" required>
        @error('tahun_ajaran')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="semester" class="ujmk-lbl">Semester <span class="text-danger">*</span></label>
        <select id="semester" name="semester" class="ujmk-select @error('semester') is-invalid @enderror" required>
            @foreach (['ganjil', 'genap', 'pendek'] as $smt)
                <option value="{{ $smt }}" @selected(old('semester', $penugasan->semester) === $smt)>{{ ucfirst($smt) }}</option>
            @endforeach
        </select>
        @error('semester')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $penugasan->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Penugasan berstatus aktif</label>
        </div>
    </div>
</div>
