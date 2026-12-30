@extends('layouts.app')

@section('title', 'Data Mahasiswa')

@section('content')
<div class="ujmk-toolbar">
    <div class="ujmk-rhead">
        <div class="ujmk-rico">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0"></path>
            </svg>
        </div>
        <div>
            <h1>Data Mahasiswa</h1>
            <p class="ujmk-sub">Kelola identitas mahasiswa, program studi, kelas, dan status aktif.</p>
        </div>
    </div>
    <a href="{{ route('admin.mahasiswa.create') }}" class="ujmk-btn ujmk-btn-primary">+ Tambah Mahasiswa</a>
</div>

<div class="ujmk-card">
    <form method="GET" action="{{ route('admin.mahasiswa.index') }}" class="ujmk-filter-grid">
        <div>
            <label for="q" class="ujmk-lbl">Cari Nama / NIM / Email</label>
            <input id="q" type="text" name="q" value="{{ $search }}" class="ujmk-input" placeholder="Contoh: 24TI087">
        </div>
        <div>
            <label for="program_studi_id" class="ujmk-lbl">Program Studi</label>
            <select id="program_studi_id" name="program_studi_id" class="ujmk-select">
                <option value="">Semua Program Studi</option>
                @foreach ($programStudiList as $prodi)
                    <option value="{{ $prodi->id }}" @selected((string) $prodiId === (string) $prodi->id)>{{ $prodi->kode }} — {{ $prodi->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kelas_id" class="ujmk-lbl">Kelas</label>
            <select id="kelas_id" name="kelas_id" class="ujmk-select">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $kelas)
                    <option value="{{ $kelas->id }}" @selected((string) $kelasId === (string) $kelas->id)>{{ $kelas->nama }} ({{ $kelas->kode }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="ujmk-lbl">Status</label>
            <select id="status" name="status" class="ujmk-select">
                <option value="">Semua Status</option>
                @foreach (['aktif', 'cuti', 'lulus', 'nonaktif'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="ujmk-btn ujmk-btn-primary">Filter</button>
            <a href="{{ route('admin.mahasiswa.index') }}" class="ujmk-btn">Reset</a>
        </div>
    </form>
</div>

<div class="ujmk-card">
    <div class="table-responsive">
        <table class="table ujmk-table mb-0">
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Lengkap</th>
                    <th>Program Studi / Kelas</th>
                    <th>Kontak</th>
                    <th>Akun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mahasiswaList as $mhs)
                    <tr>
                        <td class="fw-bold">{{ $mhs->nim }}</td>
                        <td>
                            <a href="{{ route('admin.mahasiswa.show', $mhs) }}" class="fw-semibold text-decoration-none" style="color:var(--ujmk-maroon);">{{ $mhs->nama_lengkap }}</a>
                            <div class="small text-muted">Angk. {{ $mhs->angkatan }} · Smt {{ $mhs->semester }}</div>
                        </td>
                        <td>
                            <div>{{ $mhs->programStudi?->kode }} — {{ $mhs->programStudi?->nama }}</div>
                            <div class="small text-muted">Kelas: {{ $mhs->kelas?->nama ?: 'Belum ditetapkan' }}</div>
                        </td>
                        <td class="small">
                            <div>{{ $mhs->email ?: '-' }}</div>
                            <div class="text-muted">{{ $mhs->no_hp ?: '-' }}</div>
                        </td>
                        <td class="small">
                            @if ($mhs->user)
                                <a href="{{ route('admin.akun.show', $mhs->user) }}" class="text-decoration-none fw-semibold" style="color:var(--ujmk-ink);">{{ $mhs->user->username }}</a>
                            @else
                                <span class="text-muted">Belum tertaut</span>
                            @endif
                        </td>
                        <td><span class="ujmk-status-pill {{ $mhs->status }}">{{ ucfirst($mhs->status) }}</span></td>
                        <td>
                            <div class="ujmk-actions">
                                <a href="{{ route('admin.mahasiswa.show', $mhs) }}" class="ujmk-btn ujmk-btn-sm">Detail</a>
                                <a href="{{ route('admin.mahasiswa.edit', $mhs) }}" class="ujmk-btn ujmk-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.mahasiswa.toggle-status', $mhs) }}" onsubmit="return confirm('Ubah status aktif mahasiswa ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="ujmk-btn ujmk-btn-sm {{ $mhs->status === 'nonaktif' ? 'ujmk-btn-ok' : 'ujmk-btn-warn' }}">
                                        {{ $mhs->status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data mahasiswa yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $mahasiswaList])
</div>
@endsection
