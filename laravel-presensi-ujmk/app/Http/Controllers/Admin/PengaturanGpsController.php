<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGpsSettingsRequest;
use App\Services\GpsAttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanGpsController extends Controller
{
    public function edit(GpsAttendanceService $gps): View
    {
        return view('admin.pengaturan.gps', [
            'settings' => $gps->getSettings(),
        ]);
    }

    public function update(UpdateGpsSettingsRequest $request, GpsAttendanceService $gps): RedirectResponse
    {
        $gps->updateSettings($request->validated(), $request->user());

        return redirect()
            ->route('admin.pengaturan.gps.edit')
            ->with('status', 'Pengaturan GPS presensi berhasil disimpan.');
    }
}
