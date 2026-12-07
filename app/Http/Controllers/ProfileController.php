<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'no_telepon' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]{8,25}$/',
            ],
            'profile_photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'remove_photo' => [
                'nullable',
                'boolean',
            ],
        ], [
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, atau tanda kurung (8–25 karakter).',
            'profile_photo.image' => 'File foto profil harus berupa gambar.',
            'profile_photo.mimes' => 'Format foto profil harus JPG, PNG, atau WEBP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 5 MB.',
        ]);

        if ($request->boolean('remove_photo') && $user->profile_photo_path) {
            if (!str_starts_with($user->profile_photo_path, 'data:image/') && Storage::disk('public')->exists($user->profile_photo_path)) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = null;
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path && !str_starts_with($user->profile_photo_path, 'data:image/') && Storage::disk('public')->exists($user->profile_photo_path)) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $emailClean = trim((string) ($validated['email'] ?? ''));
        $phoneClean = trim((string) ($validated['no_telepon'] ?? ''));

        $user->email = $emailClean !== '' ? $emailClean : null;
        $user->no_telepon = $phoneClean !== '' ? $phoneClean : null;
        $user->save();

        return redirect()->route('profile.edit')
            ->with('status_message', 'Data profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        return redirect()->route('profile.edit')
            ->with('status_message', 'Kata sandi berhasil diperbarui.');
    }
}
