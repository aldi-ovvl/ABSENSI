<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="program_studi_id" class="ujmk-lbl">Program Studi <span class="text-danger">*</span></label>
        <select id="program_studi_id" name="program_studi_id" class="ujmk-select @error('program_studi_id') is-invalid @enderror" required>
            <option value="">-- Pilih Program Studi --</option>
            @foreach ($programStudiList as $prodi)
                <option value="{{ $prodi->id }}" @selected((string) old('program_studi_id', $kelas->program_studi_id) === (string) $prodi->id)>
                    {{ $prodi->kode }} — {{ $prodi->nama }} {{ $prodi->is_active ? '' : '(Nonaktif)' }}
                </option>
            @endforeach
        </select>
        @error('program_studi_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="kode" class="ujmk-lbl">Kode Kelas <span class="text-danger">*</span></label>
        <input id="kode" type="text" name="kode" value="{{ old('kode', $kelas->kode) }}" class="ujmk-input @error('kode') is-invalid @enderror" maxlength="30" placeholder="TI-24-A" required>
        @error('kode')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="nama" class="ujmk-lbl">Nama Kelas <span class="text-danger">*</span></label>
        <input id="nama" type="text" name="nama" value="{{ old('nama', $kelas->nama) }}" class="ujmk-input @error('nama') is-invalid @enderror" maxlength="80" placeholder="TI 24" required>
        @error('nama')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="angkatan" class="ujmk-lbl">Angkatan <span class="text-danger">*</span></label>
        <input id="angkatan" type="number" name="angkatan" value="{{ old('angkatan', $kelas->angkatan) }}" class="ujmk-input @error('angkatan') is-invalid @enderror" min="2000" max="2100" required>
        @error('angkatan')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="semester_aktif" class="ujmk-lbl">Semester Aktif <span class="text-danger">*</span></label>
        <input id="semester_aktif" type="number" name="semester_aktif" value="{{ old('semester_aktif', $kelas->semester_aktif) }}" class="ujmk-input @error('semester_aktif') is-invalid @enderror" min="1" max="14" required>
        @error('semester_aktif')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="tahun_ajaran" class="ujmk-lbl">Tahun Ajaran <span class="text-danger">*</span></label>
        <input id="tahun_ajaran" type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', $kelas->tahun_ajaran) }}" class="ujmk-input @error('tahun_ajaran') is-invalid @enderror" maxlength="20" placeholder="2026/2027" required>
        @error('tahun_ajaran')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $kelas->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Kelas berstatus aktif</label>
        </div>
    </div>
</div>
