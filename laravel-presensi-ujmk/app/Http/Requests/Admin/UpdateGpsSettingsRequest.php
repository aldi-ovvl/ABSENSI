<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateGpsSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'fitur_gps_aktif' => $this->boolean('fitur_gps_aktif'),
            'gps_campus_latitude' => $this->filled('gps_campus_latitude') ? trim((string) $this->input('gps_campus_latitude')) : null,
            'gps_campus_longitude' => $this->filled('gps_campus_longitude') ? trim((string) $this->input('gps_campus_longitude')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'fitur_gps_aktif' => ['required', 'boolean'],
            'gps_campus_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_campus_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_gps_default_meter' => ['required', 'integer', 'min:1', 'max:50000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('fitur_gps_aktif')) {
                $lat = $this->input('gps_campus_latitude');
                $lon = $this->input('gps_campus_longitude');
                if ($lat === null || $lat === '' || $lon === null || $lon === '') {
                    $validator->errors()->add(
                        'fitur_gps_aktif',
                        'GPS tidak dapat diaktifkan sebelum latitude dan longitude kampus diisi lengkap.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'gps_campus_latitude.numeric' => 'Latitude kampus harus berupa angka desimal.',
            'gps_campus_latitude.between' => 'Latitude kampus harus berada di antara -90 sampai 90.',
            'gps_campus_longitude.numeric' => 'Longitude kampus harus berupa angka desimal.',
            'gps_campus_longitude.between' => 'Longitude kampus harus berada di antara -180 sampai 180.',
            'radius_gps_default_meter.required' => 'Radius lokasi wajib diisi.',
            'radius_gps_default_meter.integer' => 'Radius lokasi harus berupa bilangan bulat meter.',
            'radius_gps_default_meter.min' => 'Radius lokasi harus bernilai positif (minimal 1 meter).',
            'radius_gps_default_meter.max' => 'Radius lokasi maksimal 50000 meter.',
        ];
    }
}
