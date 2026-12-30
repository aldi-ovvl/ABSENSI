<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="nim" class="ujmk-lbl">NIM <span class="text-danger">*</span></label>
        <input id="nim" type="text" name="nim" value="{{ old('nim', $mahasiswa->nim) }}" class="ujmk-input @error('nim') is-invalid @enderror" maxlength="30" placeholder="24TI099" required>
        @error('nim')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-8">
        <label for="nama_lengkap" class="ujmk-lbl">Nama Lengkap <span class="text-danger">*</span></label>
        <input id="nama_lengkap" type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $mahasiswa->nama_lengkap) }}" class="ujmk-input @error('nama_lengkap') is-invalid @enderror" maxlength="150" required>
        @error('nama_lengkap')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="email" class="ujmk-lbl">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $mahasiswa->email) }}" class="ujmk-input @error('email') is-invalid @enderror" maxlength="150" placeholder="nim@mhs.ujmk.ac.id">
        @error('email')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="no_hp" class="ujmk-lbl">Nomor Telepon</label>
        <input id="no_hp" type="text" name="no_hp" value="{{ old('no_hp', $mahasiswa->no_hp) }}" class="ujmk-input @error('no_hp') is-invalid @enderror" maxlength="25" placeholder="08xxxxxxxxxx">
        @error('no_hp')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="program_studi_id" class="ujmk-lbl">Program Studi <span class="text-danger">*</span></label>
        <select id="program_studi_id" name="program_studi_id" class="ujmk-select @error('program_studi_id') is-invalid @enderror" required>
            <option value="">-- Pilih Program Studi --</option>
            @foreach ($programStudiList as $prodi)
                <option value="{{ $prodi->id }}" @selected((string) old('program_studi_id', $mahasiswa->program_studi_id) === (string) $prodi->id)>
                    {{ $prodi->kode }} — {{ $prodi->nama }}
                </option>
            @endforeach
        </select>
        @error('program_studi_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="kelas_id" class="ujmk-lbl">Kelas</label>
        <select id="kelas_id" name="kelas_id" class="ujmk-select @error('kelas_id') is-invalid @enderror">
            <option value="">-- Tanpa Kelas / Tetapkan Nanti --</option>
            @foreach ($kelasList as $kelas)
                <option value="{{ $kelas->id }}" @selected((string) old('kelas_id', $mahasiswa->kelas_id) === (string) $kelas->id)>
                    {{ $kelas->nama }} ({{ $kelas->programStudi?->kode }} · {{ $kelas->kode }})
                </option>
            @endforeach
        </select>
        @error('kelas_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-4">
        <label for="angkatan" class="ujmk-lbl">Angkatan <span class="text-danger">*</span></label>
        <input id="angkatan" type="number" name="angkatan" value="{{ old('angkatan', $mahasiswa->angkatan) }}" class="ujmk-input @error('angkatan') is-invalid @enderror" min="2000" max="2100" required>
        @error('angkatan')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-4">
        <label for="semester" class="ujmk-lbl">Semester <span class="text-danger">*</span></label>
        <input id="semester" type="number" name="semester" value="{{ old('semester', $mahasiswa->semester) }}" class="ujmk-input @error('semester') is-invalid @enderror" min="1" max="14" required>
        @error('semester')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="status" class="ujmk-lbl">Status Mahasiswa <span class="text-danger">*</span></label>
        <select id="status" name="status" class="ujmk-select @error('status') is-invalid @enderror" required>
            @foreach (['aktif', 'cuti', 'lulus', 'nonaktif'] as $st)
                <option value="{{ $st }}" @selected(old('status', $mahasiswa->status) === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        @error('status')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="user_id" class="ujmk-lbl">Tautkan ke Akun Mahasiswa yang Sudah Ada (opsional)</label>
        <select id="user_id" name="user_id" class="ujmk-select @error('user_id') is-invalid @enderror">
            <option value="">-- Tidak Ditautkan --</option>
            @foreach ($availableUsers as $u)
                <option value="{{ $u->id }}" @selected((string) old('user_id', $mahasiswa->user_id) === (string) $u->id)>
                    {{ $u->username }} — {{ $u->name }}
                </option>
            @endforeach
        </select>
        @error('user_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>

    @if (! $mahasiswa->exists)
        <div class="col-12 pt-2 border-top" style="border-color:#F7E4EA!important;">
            <div class="form-check mb-2">
                <input id="buat_akun" type="checkbox" name="buat_akun" value="1" class="form-check-input" @checked(old('buat_akun')) onchange="document.getElementById('box-akun-mhs').classList.toggle('d-none', !this.checked)">
                <label for="buat_akun" class="form-check-label fw-semibold">Sekaligus buatkan akun login mahasiswa baru (wajib ganti sandi saat login pertama)</label>
            </div>
            <div id="box-akun-mhs" class="row g-3 {{ old('buat_akun') ? '' : 'd-none' }}">
                <div class="col-12 col-md-4">
                    <label for="username" class="ujmk-lbl">Username (kosongkan = NIM)</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" class="ujmk-input @error('username') is-invalid @enderror" maxlength="60">
                    @error('username')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-4">
                    <label for="password" class="ujmk-lbl">Kata Sandi Awal</label>
                    <input id="password" type="password" name="password" class="ujmk-input @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="Min. 8 karakter, huruf &amp; angka">
                    @error('password')<div class="ujmk-err">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-4">
                    <label for="password_confirmation" class="ujmk-lbl">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="ujmk-input" autocomplete="new-password">
                </div>
            </div>
        </div>
    @endif
</div>
