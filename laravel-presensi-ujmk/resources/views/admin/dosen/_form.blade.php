<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="nidn" class="ujmk-lbl">NIDN</label>
        <input id="nidn" type="text" name="nidn" value="{{ old('nidn', $dosen->nidn) }}" class="ujmk-input @error('nidn') is-invalid @enderror" maxlength="30" placeholder="0801018501">
        @error('nidn')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="nip" class="ujmk-lbl">NIP (opsional)</label>
        <input id="nip" type="text" name="nip" value="{{ old('nip', $dosen->nip) }}" class="ujmk-input @error('nip') is-invalid @enderror" maxlength="30">
        @error('nip')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="status" class="ujmk-lbl">Status Dosen <span class="text-danger">*</span></label>
        <select id="status" name="status" class="ujmk-select @error('status') is-invalid @enderror" required>
            @foreach (['aktif', 'cuti', 'nonaktif'] as $st)
                <option value="{{ $st }}" @selected(old('status', $dosen->status) === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        @error('status')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="gelar_depan" class="ujmk-lbl">Gelar Depan</label>
        <input id="gelar_depan" type="text" name="gelar_depan" value="{{ old('gelar_depan', $dosen->gelar_depan) }}" class="ujmk-input @error('gelar_depan') is-invalid @enderror" maxlength="30" placeholder="Dr.">
        @error('gelar_depan')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="nama_lengkap" class="ujmk-lbl">Nama Lengkap <span class="text-danger">*</span></label>
        <input id="nama_lengkap" type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $dosen->nama_lengkap) }}" class="ujmk-input @error('nama_lengkap') is-invalid @enderror" maxlength="150" required>
        @error('nama_lengkap')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-3">
        <label for="gelar_belakang" class="ujmk-lbl">Gelar Belakang</label>
        <input id="gelar_belakang" type="text" name="gelar_belakang" value="{{ old('gelar_belakang', $dosen->gelar_belakang) }}" class="ujmk-input @error('gelar_belakang') is-invalid @enderror" maxlength="50" placeholder="M.Kom.">
        @error('gelar_belakang')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="email" class="ujmk-lbl">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $dosen->email) }}" class="ujmk-input @error('email') is-invalid @enderror" maxlength="150" placeholder="dosen@ujmk.ac.id">
        @error('email')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="no_hp" class="ujmk-lbl">Nomor Telepon</label>
        <input id="no_hp" type="text" name="no_hp" value="{{ old('no_hp', $dosen->no_hp) }}" class="ujmk-input @error('no_hp') is-invalid @enderror" maxlength="25">
        @error('no_hp')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-4">
        <label for="program_studi_id" class="ujmk-lbl">Program Studi Homebase</label>
        <select id="program_studi_id" name="program_studi_id" class="ujmk-select @error('program_studi_id') is-invalid @enderror">
            <option value="">-- Tidak Ditentukan --</option>
            @foreach ($programStudiList as $prodi)
                <option value="{{ $prodi->id }}" @selected((string) old('program_studi_id', $dosen->program_studi_id) === (string) $prodi->id)>
                    {{ $prodi->kode }} — {{ $prodi->nama }}
                </option>
            @endforeach
        </select>
        @error('program_studi_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="user_id" class="ujmk-lbl">Tautkan ke Akun Dosen yang Sudah Ada (opsional)</label>
        <select id="user_id" name="user_id" class="ujmk-select @error('user_id') is-invalid @enderror">
            <option value="">-- Tidak Ditautkan --</option>
            @foreach ($availableUsers as $u)
                <option value="{{ $u->id }}" @selected((string) old('user_id', $dosen->user_id) === (string) $u->id)>
                    {{ $u->username }} — {{ $u->name }}
                </option>
            @endforeach
        </select>
        @error('user_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>

    @if (! $dosen->exists)
        <div class="col-12 pt-2 border-top" style="border-color:#F7E4EA!important;">
            <div class="form-check mb-2">
                <input id="buat_akun" type="checkbox" name="buat_akun" value="1" class="form-check-input" @checked(old('buat_akun')) onchange="document.getElementById('box-akun-dsn').classList.toggle('d-none', !this.checked)">
                <label for="buat_akun" class="form-check-label fw-semibold">Sekaligus buatkan akun login dosen baru (wajib ganti sandi saat login pertama)</label>
            </div>
            <div id="box-akun-dsn" class="row g-3 {{ old('buat_akun') ? '' : 'd-none' }}">
                <div class="col-12 col-md-4">
                    <label for="username" class="ujmk-lbl">Username (kosongkan = NIDN)</label>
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
