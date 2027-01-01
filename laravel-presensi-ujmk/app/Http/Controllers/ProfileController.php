<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load([
            'dosen.programStudi',
            'mahasiswa.programStudi',
            'mahasiswa.kelas',
        ]);

        return view('profile.show', [
            'user' => $user,
            'dosen' => $user->dosen,
            'mahasiswa' => $user->mahasiswa,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $oldAvatar = $user->avatar_path;
        $newAvatar = null;

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $realPath = $file->getRealPath();
            $imageInfo = $realPath ? @getimagesize($realPath) : false;

            if ($imageInfo === false || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png'], true)) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['foto' => 'Berkas gambar tidak valid. Gunakan foto JPG atau PNG asli.']);
            }

            $extension = $imageInfo['mime'] === 'image/png' ? 'png' : 'jpg';
            $filename = sprintf('avatars/%d_%s.%s', $user->id, Str::uuid()->toString(), $extension);

            $stored = Storage::disk('public')->putFileAs(
                'avatars',
                $file,
                basename($filename)
            );

            if ($stored === false) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['foto' => 'Gagal menyimpan foto profil. Silakan coba lagi.']);
            }

            $newAvatar = $stored;
        }

        try {
            // Hanya email dan avatar_path yang boleh diubah pengguna; identitas akun tetap terkunci.
            $user->forceFill([
                'email' => trim((string) $validated['email']),
                'avatar_path' => $newAvatar ?? $user->avatar_path,
            ])->save();
        } catch (Throwable $e) {
            if ($newAvatar !== null) {
                Storage::disk('public')->delete($newAvatar);
            }

            throw $e;
        }

        if ($newAvatar !== null && $oldAvatar !== null && $oldAvatar !== $newAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return redirect()
            ->route('profile.show')
            ->with('status', 'Profil akun berhasil diperbarui.');
    }

    public function avatar(Request $request): StreamedResponse
    {
        $user = $request->user();
        $path = $user->avatar_path;

        abort_unless(is_string($path) && $path !== '', 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        $mime = Storage::disk('public')->mimeType($path) ?: 'application/octet-stream';
        if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, basename($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
