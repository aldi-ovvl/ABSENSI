<?php

namespace App\Http\Requests\Admin;

use App\Services\JadwalConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KelasMataKuliahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tahun_ajaran' => is_string($this->tahun_ajaran) ? trim($this->tahun_ajaran) : $this->tahun_ajaran,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $penugasan = $this->route('penugasan');
        $penugasanId = $penugasan?->id;

        return [
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->whereNull('deleted_at'),
                Rule::unique('kelas_mata_kuliah', 'kelas_id')
                    ->ignore($penugasanId)
                    ->where(fn ($q) => $q
                        ->where('mata_kuliah_id', $this->input('mata_kuliah_id'))
                        ->where('tahun_ajaran', $this->input('tahun_ajaran'))
                        ->where('semester', $this->input('semester'))),
            ],
            'mata_kuliah_id' => ['required', 'integer', Rule::exists('mata_kuliah', 'id')->whereNull('deleted_at')],
            'dosen_id' => ['required', 'integer', Rule::exists('dosen', 'id')->whereNull('deleted_at')],
            'tahun_ajaran' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::in(['ganjil', 'genap', 'pendek'])],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $penugasan = $this->route('penugasan');
                if (! $penugasan) {
                    return;
                }

                if ($penugasan->hasSesiPresensi()) {
                    if ((int) $this->input('dosen_id') !== (int) $penugasan->dosen_id) {
                        $validator->errors()->add('dosen_id', 'Dosen pengampu tidak dapat diubah karena penugasan ini sudah memiliki sesi presensi. Buat penugasan baru jika ingin mengganti dosen.');
                    }
                    if ((int) $this->input('kelas_id') !== (int) $penugasan->kelas_id) {
                        $validator->errors()->add('kelas_id', 'Kelas tidak dapat diubah karena penugasan ini sudah memiliki sesi presensi. Buat penugasan baru jika ingin mengganti kelas.');
                    }
                    if ((int) $this->input('mata_kuliah_id') !== (int) $penugasan->mata_kuliah_id) {
                        $validator->errors()->add('mata_kuliah_id', 'Mata kuliah tidak dapat diubah karena penugasan ini sudah memiliki sesi presensi. Buat penugasan baru jika ingin mengganti mata kuliah.');
                    }
                }

                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_active')) {
                    return;
                }

                $conflicts = app(JadwalConflictService::class)->findAssignmentConflicts(
                    $penugasan,
                    (int) $this->input('dosen_id'),
                    (int) $this->input('kelas_id'),
                    (string) $this->input('tahun_ajaran'),
                    (string) $this->input('semester')
                );

                foreach ($conflicts as $message) {
                    $validator->errors()->add('dosen_id', $message);
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas yang dipilih tidak valid.',
            'kelas_id.unique' => 'Penugasan mata kuliah pada kelas, tahun ajaran, dan semester tersebut sudah terdaftar.',
            'mata_kuliah_id.required' => 'Mata kuliah wajib dipilih.',
            'mata_kuliah_id.exists' => 'Mata kuliah yang dipilih tidak valid.',
            'dosen_id.required' => 'Dosen pengampu wajib dipilih.',
            'dosen_id.exists' => 'Dosen pengampu tidak valid.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus bernilai ganjil, genap, atau pendek.',
        ];
    }
}
