<?php

namespace App\Http\Requests\Admin;

use App\Services\JadwalConflictService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JadwalPerkuliahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $service = app(JadwalConflictService::class);
        $normalizeShort = function ($value) use ($service): ?string {
            if (! is_string($value) || trim($value) === '') {
                return null;
            }
            $full = $service->normalizeTime($value);

            return substr($full, 0, 5);
        };

        $this->merge([
            'jam_mulai' => $normalizeShort($this->jam_mulai),
            'jam_selesai' => $normalizeShort($this->jam_selesai),
            'ruangan' => is_string($this->ruangan) ? (trim($this->ruangan) ?: null) : $this->ruangan,
            'gedung' => is_string($this->gedung) ? (trim($this->gedung) ?: null) : $this->gedung,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'kelas_mata_kuliah_id' => ['required', 'integer', Rule::exists('kelas_mata_kuliah', 'id')->whereNull('deleted_at')],
            'hari' => ['required', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruangan' => ['nullable', 'string', 'max:60'],
            'gedung' => ['nullable', 'string', 'max:80'],
            'is_active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $jadwal = $this->route('jadwal');

                if (
                    $jadwal
                    && $jadwal->hasSesiPresensi()
                    && $this->filled('kelas_mata_kuliah_id')
                    && (int) $this->input('kelas_mata_kuliah_id') !== (int) $jadwal->kelas_mata_kuliah_id
                ) {
                    $validator->errors()->add(
                        'kelas_mata_kuliah_id',
                        'Penugasan kelas dan mata kuliah tidak dapat diubah karena jadwal ini sudah memiliki sesi presensi. Buat jadwal baru jika ingin menggunakan penugasan berbeda.'
                    );

                    return;
                }

                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_active')) {
                    return;
                }

                $conflicts = app(JadwalConflictService::class)->findConflicts(
                    (int) $this->input('kelas_mata_kuliah_id'),
                    (string) $this->input('hari'),
                    (string) $this->input('jam_mulai'),
                    (string) $this->input('jam_selesai'),
                    $this->input('ruangan'),
                    $jadwal?->id
                );

                foreach ($conflicts as $field => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_mata_kuliah_id.required' => 'Kelas dan mata kuliah wajib dipilih.',
            'kelas_mata_kuliah_id.exists' => 'Penugasan kelas dan mata kuliah tidak valid.',
            'hari.required' => 'Hari perkuliahan wajib dipilih.',
            'hari.in' => 'Hari perkuliahan tidak valid.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus JJ:MM (contoh 08:00).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus JJ:MM (contoh 10:30).',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
        ];
    }
}
