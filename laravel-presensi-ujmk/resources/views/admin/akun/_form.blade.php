<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="username" class="ujmk-lbl">Username <span class="text-danger">*</span></label>
        <input id="username" type="text" name="username" value="{{ old('username', $akun->username) }}" class="ujmk-input @error('username') is-invalid @enderror" maxlength="60" required>
        @error('username')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="name" class="ujmk-lbl">Nama Tampilan <span class="text-danger">*</span></label>
        <input id="name" type="text" name="name" value="{{ old('name', $akun->name) }}" class="ujmk-input @error('name') is-invalid @enderror" maxlength="120" required>
        @error('name')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="email" class="ujmk-lbl">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $akun->email) }}" class="ujmk-input @error('email') is-invalid @enderror" maxlength="150">
        @error('email')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="role" class="ujmk-lbl">Role <span class="text-danger">*</span></label>
        <select id="role" name="role" class="ujmk-select @error('role') is-invalid @enderror" required onchange="ujmkSyncProfileFields(this.value)">
            <option value="admin" @selected(old('role', $akun->role) === 'admin')>Admin</option>
            <option value="dosen" @selected(old('role', $akun->role) === 'dosen')>Dosen</option>
            <option value="mahasiswa" @selected(old('role', $akun->role) === 'mahasiswa')>Mahasiswa</option>
        </select>
        @error('role')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8 {{ old('role', $akun->role) === 'dosen' ? '' : 'd-none' }}" id="wrap-dosen-id">
        <label for="dosen_id" class="ujmk-lbl">Tautkan Profil Dosen (opsional)</label>
        <select id="dosen_id" name="dosen_id" class="ujmk-select @error('dosen_id') is-invalid @enderror">
            <option value="">-- Tidak Ditautkan --</option>
            @foreach ($dosenList as $dsn)
                <option value="{{ $dsn->id }}" @selected((string) old('dosen_id', $akun->dosen?->id) === (string) $dsn->id)>
                    {{ $dsn->nidn ?: 'Tanpa NIDN' }} — {{ $dsn->nama_gelar }}
                </option>
            @endforeach
        </select>
        @error('dosen_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8 {{ old('role', $akun->role) === 'mahasiswa' ? '' : 'd-none' }}" id="wrap-mhs-id">
        <label for="mahasiswa_id" class="ujmk-lbl">Tautkan Profil Mahasiswa (opsional)</label>
        <select id="mahasiswa_id" name="mahasiswa_id" class="ujmk-select @error('mahasiswa_id') is-invalid @enderror">
            <option value="">-- Tidak Ditautkan --</option>
            @foreach ($mahasiswaList as $mhs)
                <option value="{{ $mhs->id }}" @selected((string) old('mahasiswa_id', $akun->mahasiswa?->id) === (string) $mhs->id)>
                    {{ $mhs->nim }} — {{ $mhs->nama_lengkap }}
                </option>
            @endforeach
        </select>
        @error('mahasiswa_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>

    @if (! $akun->exists)
        <div class="col-12 col-md-6">
            <label for="password" class="ujmk-lbl">Kata Sandi Awal <span class="text-danger">*</span></label>
            <input id="password" type="password" name="password" class="ujmk-input @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="Min. 8 karakter, kombinasi huruf &amp; angka" required>
            @error('password')<div class="ujmk-err">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="password_confirmation" class="ujmk-lbl">Konfirmasi Kata Sandi Awal <span class="text-danger">*</span></label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="ujmk-input" autocomplete="new-password" required>
        </div>
        <div class="col-12">
            <p class="small text-muted mb-0">Akun baru otomatis ditandai <strong>wajib mengganti kata sandi</strong> saat login pertama. Kata sandi disimpan dalam bentuk hash dan tidak ditampilkan ulang.</p>
        </div>
    @endif

    <div class="col-12">
        <div class="form-check">
            <input id="is_active" type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $akun->is_active))>
            <label for="is_active" class="form-check-label fw-semibold">Akun aktif (dapat masuk ke sistem)</label>
        </div>
        @error('is_active')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
</div>

<script>
function ujmkSyncProfileFields(role) {
    document.getElementById('wrap-dosen-id').classList.toggle('d-none', role !== 'dosen');
    document.getElementById('wrap-mhs-id').classList.toggle('d-none', role !== 'mahasiswa');
}
</script>
