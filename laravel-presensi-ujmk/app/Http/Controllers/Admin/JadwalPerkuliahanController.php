<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalPerkuliahanRequest;
use App\Models\Dosen;
use App\Models\JadwalPerkuliahan;
use App\Models\Kelas;
use App\Models\KelasMataKuliah;
use App\Models\MataKuliah;
use App\Services\JadwalConflictService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPerkuliahanController extends Controller
{
    public const HARI_LIST = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function index(Request $request): View
    {
        $hari = (string) $request->query('hari', '');
        $dosenId = (string) $request->query('dosen_id', '');
        $kelasId = (string) $request->query('kelas_id', '');
        $mataKuliahId = (string) $request->query('mata_kuliah_id', '');
        $status = (string) $request->query('status', '');

        $jadwalList = JadwalPerkuliahan::query()
            ->with([
                'kelasMataKuliah.kelas.programStudi',
                'kelasMataKuliah.mataKuliah',
                'kelasMataKuliah.dosen',
            ])
            ->withCount('sesiPresensi')
            ->when(in_array($hari, self::HARI_LIST, true), fn ($q) => $q->where('hari', $hari))
            ->when($dosenId !== '', fn ($query) => $query->whereHas('kelasMataKuliah', fn ($q) => $q->where('dosen_id', (int) $dosenId)))
            ->when($kelasId !== '', fn ($query) => $query->whereHas('kelasMataKuliah', fn ($q) => $q->where('kelas_id', (int) $kelasId)))
            ->when($mataKuliahId !== '', fn ($query) => $query->whereHas('kelasMataKuliah', fn ($q) => $q->where('mata_kuliah_id', (int) $mataKuliahId)))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
            ->orderBy('jam_mulai')
            ->paginate(12)
            ->withQueryString();

        return view('admin.jadwal.index', [
            'jadwalList' => $jadwalList,
            'hariList' => self::HARI_LIST,
            'dosenList' => Dosen::query()->orderBy('nama_lengkap')->get(),
            'kelasList' => Kelas::query()->orderBy('nama')->get(),
            'mataKuliahList' => MataKuliah::query()->orderBy('nama')->get(),
            'hari' => $hari,
            'dosenId' => $dosenId,
            'kelasId' => $kelasId,
            'mataKuliahId' => $mataKuliahId,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $jadwal = new JadwalPerkuliahan([
            'kelas_mata_kuliah_id' => $request->query('kelas_mata_kuliah_id') ?: null,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:30',
            'is_active' => true,
        ]);

        return view('admin.jadwal.create', $this->formOptions($jadwal));
    }

    public function store(JadwalPerkuliahanRequest $request, JadwalConflictService $conflicts): RedirectResponse
    {
        $data = $request->validated();
        $data['jam_mulai'] = $conflicts->normalizeTime($data['jam_mulai']);
        $data['jam_selesai'] = $conflicts->normalizeTime($data['jam_selesai']);

        $jadwal = JadwalPerkuliahan::query()->create($data);

        return redirect()
            ->route('admin.jadwal.show', $jadwal)
            ->with('status', 'Jadwal perkuliahan berhasil ditambahkan.');
    }

    public function show(JadwalPerkuliahan $jadwal): View
    {
        $jadwal->load([
            'kelasMataKuliah.kelas.programStudi',
            'kelasMataKuliah.mataKuliah',
            'kelasMataKuliah.dosen',
        ]);
        $totalSesi = $jadwal->sesiPresensi()->count();
        $terkunci = $jadwal->hasSesiPresensi();

        return view('admin.jadwal.show', compact('jadwal', 'totalSesi', 'terkunci'));
    }

    public function edit(JadwalPerkuliahan $jadwal): View
    {
        return view('admin.jadwal.edit', $this->formOptions($jadwal));
    }

    public function update(JadwalPerkuliahanRequest $request, JadwalPerkuliahan $jadwal, JadwalConflictService $conflicts): RedirectResponse
    {
        $data = $request->validated();
        $data['jam_mulai'] = $conflicts->normalizeTime($data['jam_mulai']);
        $data['jam_selesai'] = $conflicts->normalizeTime($data['jam_selesai']);

        if ($jadwal->hasSesiPresensi()) {
            $data['kelas_mata_kuliah_id'] = $jadwal->kelas_mata_kuliah_id;
        }

        $jadwal->update($data);

        return redirect()
            ->route('admin.jadwal.show', $jadwal)
            ->with('status', 'Jadwal perkuliahan berhasil diperbarui.');
    }

    public function toggleStatus(JadwalPerkuliahan $jadwal, JadwalConflictService $conflicts): RedirectResponse
    {
        $nextStatus = ! $jadwal->is_active;

        if ($nextStatus) {
            $found = $conflicts->findConflicts(
                (int) $jadwal->kelas_mata_kuliah_id,
                (string) $jadwal->hari,
                (string) $jadwal->jam_mulai,
                (string) $jadwal->jam_selesai,
                $jadwal->ruangan,
                $jadwal->id
            );

            if ($found !== []) {
                $firstMessage = collect($found)->flatten()->first();

                return back()->with('warning', 'Jadwal tidak dapat diaktifkan kembali karena bentrok: '.$firstMessage);
            }
        }

        $jadwal->update(['is_active' => $nextStatus]);
        $label = $nextStatus ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Jadwal perkuliahan berhasil {$label}.");
    }

    public function destroy(JadwalPerkuliahan $jadwal): RedirectResponse
    {
        if ($jadwal->hasSesiPresensi()) {
            return back()->with('warning', 'Jadwal tidak dapat dihapus karena sudah memiliki riwayat sesi presensi. Silakan nonaktifkan saja.');
        }

        $jadwal->delete();

        return redirect()
            ->route('admin.jadwal.index')
            ->with('status', 'Jadwal perkuliahan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(JadwalPerkuliahan $jadwal): array
    {
        return [
            'jadwal' => $jadwal,
            'terkunci' => $jadwal->exists && $jadwal->hasSesiPresensi(),
            'hariList' => self::HARI_LIST,
            'penugasanList' => KelasMataKuliah::query()
                ->with(['kelas.programStudi', 'mataKuliah', 'dosen'])
                ->orderByDesc('is_active')
                ->orderByDesc('tahun_ajaran')
                ->get(),
        ];
    }
}
