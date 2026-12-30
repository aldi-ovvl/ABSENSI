<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="kode" class="ujmk-lbl">Kode Program Studi <span class="text-danger">*</span></label>
        <input id="kode" type="text" name="kode" value="{{ old('kode', $programStudi->kode) }}" class="ujmk-input @error('kode') is-invalid @enderror" maxlength="20" placeholder="TI" required>
        @error('kode')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8">
        <label for="nama" class="ujmk-lbl">Nama Program Studi <span class="text-danger">*</span></label>
        <input id="nama" type="text" name="nama" value="{{ old('nama', $programStudi->nama) }}" class="ujmk-input @error('nama') is-invalid @enderror" maxlength="120" placeholder="Teknik Informatika" required>
        @error('nama')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="jenjang" class="ujmk-lbl">Jenjang <span class="text-danger">*</span></label>
        <select id="jenjang" name="jenjang" class="ujmk-select @error('jenjang') is-invalid @enderror" required>
            @foreach (['D3', 'D4', 'S1', 'S2', 'S3'] as $opt)
                <option value="{{ $opt }}" @selected(old('jenjang', $programStudi->jenjang) === $opt)>{{ $opt }}</option>
            @endforeach
        </select>
        @error('jenjang')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="fakultas" class="ujmk-lbl">Fakultas</label>
        <input id="fakultas" type="text" name="fakultas" value="{{ old('fakultas', $programStudi->fakultas) }}" class="ujmk-input @error('fakultas') is-invalid @enderror" maxlength="120" placeholder="Fakultas Teknik">
        @error('fakultas')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="ketua_prodi" class="ujmk-lbl">Ketua Program Studi</label>
        <input id="ketua_prodi" type="text" name="ketua_prodi" value="{{ old('ketua_prodi', $programStudi->ketua_prodi) }}" class="ujmk-input @error('ketua_prodi') is-invalid @enderror" maxlength="120">
        @error('ketua_prodi')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $programStudi->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Program studi berstatus aktif</label>
        </div>
    </div>
</div>
