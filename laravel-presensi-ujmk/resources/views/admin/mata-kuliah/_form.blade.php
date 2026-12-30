<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="program_studi_id" class="ujmk-lbl">Program Studi <span class="text-danger">*</span></label>
        <select id="program_studi_id" name="program_studi_id" class="ujmk-select @error('program_studi_id') is-invalid @enderror" required>
            <option value="">-- Pilih Program Studi --</option>
            @foreach ($programStudiList as $prodi)
                <option value="{{ $prodi->id }}" @selected((string) old('program_studi_id', $mataKuliah->program_studi_id) === (string) $prodi->id)>
                    {{ $prodi->kode }} — {{ $prodi->nama }} {{ $prodi->is_active ? '' : '(Nonaktif)' }}
                </option>
            @endforeach
        </select>
        @error('program_studi_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="kode" class="ujmk-lbl">Kode Mata Kuliah <span class="text-danger">*</span></label>
        <input id="kode" type="text" name="kode" value="{{ old('kode', $mataKuliah->kode) }}" class="ujmk-input @error('kode') is-invalid @enderror" maxlength="25" placeholder="MPPL" required>
        @error('kode')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="sks" class="ujmk-lbl">SKS <span class="text-danger">*</span></label>
        <input id="sks" type="number" name="sks" value="{{ old('sks', $mataKuliah->sks) }}" class="ujmk-input @error('sks') is-invalid @enderror" min="1" max="12" required>
        @error('sks')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8">
        <label for="nama" class="ujmk-lbl">Nama Mata Kuliah <span class="text-danger">*</span></label>
        <input id="nama" type="text" name="nama" value="{{ old('nama', $mataKuliah->nama) }}" class="ujmk-input @error('nama') is-invalid @enderror" maxlength="150" placeholder="Manajemen Proyek Perangkat Lunak" required>
        @error('nama')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="semester_rekomendasi" class="ujmk-lbl">Semester Rekomendasi <span class="text-danger">*</span></label>
        <input id="semester_rekomendasi" type="number" name="semester_rekomendasi" value="{{ old('semester_rekomendasi', $mataKuliah->semester_rekomendasi) }}" class="ujmk-input @error('semester_rekomendasi') is-invalid @enderror" min="1" max="14" required>
        @error('semester_rekomendasi')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="deskripsi" class="ujmk-lbl">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" class="ujmk-textarea @error('deskripsi') is-invalid @enderror" maxlength="1000" placeholder="Ringkasan materi mata kuliah (opsional)">{{ old('deskripsi', $mataKuliah->deskripsi) }}</textarea>
        @error('deskripsi')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $mataKuliah->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Mata kuliah berstatus aktif</label>
        </div>
    </div>
</div>
