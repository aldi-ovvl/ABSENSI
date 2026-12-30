<div class="row g-3">
    <div class="col-12">
        <label for="kelas_mata_kuliah_id" class="ujmk-lbl">Kelas &amp; Mata Kuliah <span class="text-danger">*</span></label>
        <select id="kelas_mata_kuliah_id" name="kelas_mata_kuliah_id" class="ujmk-select @error('kelas_mata_kuliah_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kelas &amp; Mata Kuliah --</option>
            @foreach ($penugasanList as $item)
                <option value="{{ $item->id }}" @selected((string) old('kelas_mata_kuliah_id', $peserta->kelas_mata_kuliah_id) === (string) $item->id)>
                    {{ $item->kelas?->nama }} · {{ $item->mataKuliah?->nama }} — {{ $item->dosen?->nama_lengkap }} ({{ $item->tahun_ajaran }} {{ ucfirst($item->semester) }})
                </option>
            @endforeach
        </select>
        @error('kelas_mata_kuliah_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="mahasiswa_id" class="ujmk-lbl">Mahasiswa <span class="text-danger">*</span></label>
        <select id="mahasiswa_id" name="mahasiswa_id" class="ujmk-select @error('mahasiswa_id') is-invalid @enderror" required>
            <option value="">-- Pilih Mahasiswa --</option>
            @foreach ($mahasiswaList as $mhs)
                <option value="{{ $mhs->id }}" @selected((string) old('mahasiswa_id', $peserta->mahasiswa_id) === (string) $mhs->id)>
                    {{ $mhs->nim }} — {{ $mhs->nama_lengkap }} ({{ $mhs->programStudi?->kode }})
                </option>
            @endforeach
        </select>
        @error('mahasiswa_id')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="status" class="ujmk-lbl">Status Kepesertaan <span class="text-danger">*</span></label>
        <select id="status" name="status" class="ujmk-select @error('status') is-invalid @enderror" required>
            <option value="aktif" @selected(old('status', $peserta->status) === 'aktif')>Aktif</option>
            <option value="mengulang" @selected(old('status', $peserta->status) === 'mengulang')>Mengulang</option>
            <option value="keluar" @selected(old('status', $peserta->status) === 'keluar')>Keluar</option>
        </select>
        @error('status')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="tanggal_daftar" class="ujmk-lbl">Tanggal Daftar</label>
        <input id="tanggal_daftar" type="date" name="tanggal_daftar" value="{{ old('tanggal_daftar', optional($peserta->tanggal_daftar)->format('Y-m-d')) }}" class="ujmk-input @error('tanggal_daftar') is-invalid @enderror">
        @error('tanggal_daftar')<div class="ujmk-err">{{ $message }}</div>@enderror
    </div>
</div>
