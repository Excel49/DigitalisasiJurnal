<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole($request->user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nomor_induk' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'nomor_induk.required' => 'Nomor Siswa / NIP / ID Admin wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $cleanId = strtoupper(trim($credentials['nomor_induk']));
        $throttleKey = 'login:' . strtolower($cleanId) . '|' . (string) $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'nomor_induk' => [
                    "Terlalu banyak percobaan login gagal. Silakan coba kembali dalam {$seconds} detik.",
                ],
            ]);
        }

        $user = User::query()
            ->whereRaw('UPPER(nomor_induk) = ?', [$cleanId])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'nomor_induk' => ['Nomor induk atau kata sandi tidak valid.'],
            ]);
        }

        if ($user->is_active === false) {
            throw ValidationException::withMessages([
                'nomor_induk' => ['Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator / Hubin sekolah.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectByRole($user)
            ->with('status_message', 'Selamat datang, ' . $user->nama . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status_message', 'Anda telah keluar dari sistem.');
    }

    public function home(Request $request): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        return $this->redirectByRole($request->user());
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            User::ROLE_SISWA => redirect()->route('siswa.dashboard'),
            User::ROLE_GURU => redirect()->route('guru.dashboard'),
            User::ROLE_ADMIN => redirect()->route('admin.dashboard'),
            default => redirect()->route('login'),
        };
    }
}
