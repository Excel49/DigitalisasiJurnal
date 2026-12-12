<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', 'ALL');
        $statusFilter = (string) $request->query('status', 'ALL');
        $search = trim((string) $request->query('search', ''));

        $query = User::query()->with('guruPembimbing');

        if (in_array($roleFilter, [User::ROLE_SISWA, User::ROLE_GURU, User::ROLE_ADMIN], true)) {
            $query->where('role', $roleFilter);
        } elseif ($roleFilter === 'UNASSIGNED') {
            $query->where('role', User::ROLE_SISWA)->whereNull('guru_pembimbing_id');
        }

        if ($statusFilter === 'ACTIVE') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'INACTIVE') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('nama', 'like', $like)
                    ->orWhere('nomor_induk', 'like', $like)
                    ->orWhere('kode_user', 'like', $like)
                    ->orWhere('kelas', 'like', $like)
                    ->orWhere('perusahaan', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'ADMIN' THEN 1 WHEN 'GURU' THEN 2 ELSE 3 END")
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        $countsByRole = User::query()
            ->selectRaw('role, COUNT(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        $unassignedSiswa = User::query()
            ->where('role', User::ROLE_SISWA)
            ->whereNull('guru_pembimbing_id')
            ->count();

        $stats = [
            'total' => (int) $countsByRole->sum(),
            'siswa' => (int) ($countsByRole[User::ROLE_SISWA] ?? 0),
            'guru' => (int) ($countsByRole[User::ROLE_GURU] ?? 0),
            'unassigned' => $unassignedSiswa,
        ];

        return view('admin.users', [
            'users' => $users,
            'stats' => $stats,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $guruList = User::query()
            ->where('role', User::ROLE_GURU)
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        return view('admin.user-form', [
            'managedUser' => null,
            'guruList' => $guruList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_induk' => ['required', 'string', 'max:50', 'unique:users,nomor_induk'],
            'nama' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_SISWA, User::ROLE_GURU, User::ROLE_ADMIN])],
            'kelas' => ['required', 'string', 'max:100'],
            'perusahaan' => ['nullable', 'string', 'max:255'],
            'guru_pembimbing_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', User::ROLE_GURU),
            ],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'pkl_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pkl_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pkl_radius_meters' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nomor_induk.required' => 'NIS / NIP / ID Pengguna wajib diisi.',
            'nomor_induk.unique' => 'NIS / NIP / ID Pengguna tersebut sudah terdaftar.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'kelas.required' => 'Kelas & Jurusan / Jabatan wajib diisi.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'guru_pembimbing_id.exists' => 'Guru Pembimbing yang dipilih tidak valid.',
        ]);

        $role = $validated['role'];
        $guruId = $role === User::ROLE_SISWA ? ($validated['guru_pembimbing_id'] ?? null) : null;
        $pklLat = ($role === User::ROLE_SISWA && isset($validated['pkl_latitude']) && $validated['pkl_latitude'] !== '')
            ? round((float) $validated['pkl_latitude'], 7)
            : null;
        $pklLng = ($role === User::ROLE_SISWA && isset($validated['pkl_longitude']) && $validated['pkl_longitude'] !== '')
            ? round((float) $validated['pkl_longitude'], 7)
            : null;
        $pklRadius = (int) ($validated['pkl_radius_meters'] ?? 150) ?: 150;

        User::create([
            'kode_user' => $this->generateNextKodeUser(),
            'nomor_induk' => trim($validated['nomor_induk']),
            'nama' => trim($validated['nama']),
            'role' => $role,
            'is_active' => $request->boolean('is_active', true),
            'guru_pembimbing_id' => $guruId ? (int) $guruId : null,
            'kelas' => trim($validated['kelas']),
            'perusahaan' => trim((string) ($validated['perusahaan'] ?? '')) ?: null,
            'pkl_latitude' => $pklLat,
            'pkl_longitude' => $pklLng,
            'pkl_radius_meters' => $pklRadius,
            'pkl_location_locked_at' => ($pklLat !== null && $pklLng !== null) ? now() : null,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'no_telepon' => trim((string) ($validated['no_telepon'] ?? '')) ?: null,
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status_message', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $managedUser): View
    {
        $guruList = User::query()
            ->where('role', User::ROLE_GURU)
            ->orderBy('nama')
            ->get();

        return view('admin.user-form', [
            'managedUser' => $managedUser,
            'guruList' => $guruList,
        ]);
    }

    public function update(Request $request, User $managedUser): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_induk' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'nomor_induk')->ignore($managedUser->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_SISWA, User::ROLE_GURU, User::ROLE_ADMIN])],
            'kelas' => ['required', 'string', 'max:100'],
            'perusahaan' => ['nullable', 'string', 'max:255'],
            'guru_pembimbing_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', User::ROLE_GURU),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($managedUser->id),
            ],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'pkl_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pkl_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pkl_radius_meters' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'unlock_pkl_location' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nomor_induk.required' => 'NIS / NIP / ID Pengguna wajib diisi.',
            'nomor_induk.unique' => 'NIS / NIP / ID Pengguna tersebut sudah terdaftar.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'kelas.required' => 'Kelas & Jurusan / Jabatan wajib diisi.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'guru_pembimbing_id.exists' => 'Guru Pembimbing yang dipilih tidak valid.',
        ]);

        $actor = $request->user();
        $isSelf = $actor && $actor->id === $managedUser->id;
        $newActive = $isSelf ? true : $request->boolean('is_active', false);
        $newRole = $isSelf ? User::ROLE_ADMIN : $validated['role'];
        $guruId = $newRole === User::ROLE_SISWA ? ($validated['guru_pembimbing_id'] ?? null) : null;

        $pklLat = ($newRole === User::ROLE_SISWA && isset($validated['pkl_latitude']) && $validated['pkl_latitude'] !== '')
            ? round((float) $validated['pkl_latitude'], 7)
            : null;
        $pklLng = ($newRole === User::ROLE_SISWA && isset($validated['pkl_longitude']) && $validated['pkl_longitude'] !== '')
            ? round((float) $validated['pkl_longitude'], 7)
            : null;
        $pklRadius = (int) ($validated['pkl_radius_meters'] ?? ($managedUser->pkl_radius_meters ?: 150)) ?: 150;

        $lockedAt = $managedUser->pkl_location_locked_at;
        if ($request->boolean('unlock_pkl_location') || $pklLat === null || $pklLng === null) {
            $lockedAt = null;
        } elseif ($lockedAt === null && $pklLat !== null && $pklLng !== null) {
            $lockedAt = now();
        }

        $managedUser->update([
            'nomor_induk' => trim($validated['nomor_induk']),
            'nama' => trim($validated['nama']),
            'role' => $newRole,
            'is_active' => $newActive,
            'guru_pembimbing_id' => $guruId ? (int) $guruId : null,
            'kelas' => trim($validated['kelas']),
            'perusahaan' => trim((string) ($validated['perusahaan'] ?? '')) ?: null,
            'pkl_latitude' => $pklLat,
            'pkl_longitude' => $pklLng,
            'pkl_radius_meters' => $pklRadius,
            'pkl_location_locked_at' => $lockedAt,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'no_telepon' => trim((string) ($validated['no_telepon'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status_message', "Data pengguna {$managedUser->nama} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $managedUser): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $managedUser->update([
            'password' => $validated['new_password'],
        ]);

        return redirect()
            ->route('admin.users.edit', $managedUser)
            ->with('status_message', "Kata sandi untuk {$managedUser->nama} berhasil direset.");
    }

    public function toggleStatus(Request $request, User $managedUser): RedirectResponse
    {
        if ($request->user()->id === $managedUser->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error_message', 'Anda tidak dapat menonaktifkan akun Administrator Anda sendiri.');
        }

        $nextState = !$managedUser->is_active;
        $managedUser->update(['is_active' => $nextState]);

        $label = $nextState ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.users.index', $request->only(['role', 'status', 'search']))
            ->with('status_message', "Akun {$managedUser->nama} berhasil {$label}.");
    }

    public function downloadTemplateCsv(): Response
    {
        $csv = implode("\r\n", [
            'nomor_induk;nama;role;kelas;perusahaan;nip_guru_pembimbing;email;no_telepon;password',
            '19860210;Dra. Siti Rahmawati;GURU;Pembimbing PKL;SMK Prakarya Internasional Bandung;;siti.rahma@smk-pi.sch.id;081220001986;guru123',
            '24251010;Ahmad Fauzan;SISWA;XI TKJ 2;PT Telkom Indonesia Bandung;19850101;ahmad.fauzan@siswa.smk-pi.sch.id;081322001010;siswa123',
            '24251011;Nadia Lestari;SISWA;XI RPL 2;PT Neuronworks Indonesia;19860210;nadia.lestari@siswa.smk-pi.sch.id;081322001011;siswa123',
        ]) . "\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-impor-pengguna-jurnal-pkl.csv"',
        ]);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih berkas CSV terlebih dahulu.',
            'csv_file.mimes' => 'Format berkas harus berupa CSV (.csv).',
            'csv_file.max' => 'Ukuran berkas CSV maksimal 2 MB.',
        ]);

        $rawContent = (string) file_get_contents($request->file('csv_file')->getRealPath());
        // Strip UTF-8 BOM if present
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split('/\r\n|\n|\r/', trim($rawContent)) ?: [];

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'csv_file' => ['Berkas CSV kosong atau tidak memiliki baris data setelah header.'],
            ]);
        }

        $headerLine = array_shift($lines);
        $delimiter = substr_count((string) $headerLine, ';') >= substr_count((string) $headerLine, ',') ? ';' : ',';
        $headers = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            str_getcsv((string) $headerLine, $delimiter)
        );

        foreach (['nomor_induk', 'nama', 'role', 'kelas'] as $requiredCol) {
            if (!in_array($requiredCol, $headers, true)) {
                throw ValidationException::withMessages([
                    'csv_file' => ["Kolom wajib '{$requiredCol}' tidak ditemukan pada header CSV."],
                ]);
            }
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($lines, $delimiter, $headers, &$createdCount, &$updatedCount): void {
            // Pass 1: Process GURU & ADMIN rows first so newly imported teachers can be referenced by students in the same file
            $parsedRows = [];
            foreach ($lines as $idx => $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cols = str_getcsv($line, $delimiter);
                $assoc = [];
                foreach ($headers as $cIdx => $colName) {
                    $assoc[$colName] = trim((string) ($cols[$cIdx] ?? ''));
                }
                $assoc['_line'] = $idx + 2;
                $parsedRows[] = $assoc;
            }

            usort($parsedRows, function (array $a, array $b): int {
                $pA = strtoupper($a['role'] ?? '') === User::ROLE_SISWA ? 2 : 1;
                $pB = strtoupper($b['role'] ?? '') === User::ROLE_SISWA ? 2 : 1;

                return $pA <=> $pB;
            });

            foreach ($parsedRows as $row) {
                $nomorInduk = $row['nomor_induk'] ?? '';
                $nama = $row['nama'] ?? '';
                $role = strtoupper($row['role'] ?? User::ROLE_SISWA);
                $kelas = $row['kelas'] ?? '';

                if ($nomorInduk === '' || $nama === '' || $kelas === '') {
                    continue;
                }
                if (!in_array($role, [User::ROLE_SISWA, User::ROLE_GURU, User::ROLE_ADMIN], true)) {
                    $role = User::ROLE_SISWA;
                }

                $guruId = null;
                $nipGuru = $row['nip_guru_pembimbing'] ?? '';
                if ($role === User::ROLE_SISWA && $nipGuru !== '') {
                    $guru = User::query()
                        ->where('role', User::ROLE_GURU)
                        ->where('nomor_induk', $nipGuru)
                        ->first();
                    $guruId = $guru?->id;
                }

                $existing = User::query()->where('nomor_induk', $nomorInduk)->first();
                $emailVal = ($row['email'] ?? '') !== '' ? $row['email'] : null;
                if ($emailVal !== null) {
                    $emailTaken = User::query()
                        ->where('email', $emailVal)
                        ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                        ->exists();
                    if ($emailTaken) {
                        $emailVal = null;
                    }
                }

                $payload = [
                    'nama' => $nama,
                    'role' => $role,
                    'is_active' => true,
                    'kelas' => $kelas,
                    'perusahaan' => ($row['perusahaan'] ?? '') !== '' ? $row['perusahaan'] : null,
                    'no_telepon' => ($row['no_telepon'] ?? '') !== '' ? $row['no_telepon'] : null,
                ];

                if ($emailVal !== null) {
                    $payload['email'] = $emailVal;
                }
                if ($role === User::ROLE_SISWA && $guruId !== null) {
                    $payload['guru_pembimbing_id'] = $guruId;
                }

                $rawPass = $row['password'] ?? '';

                if ($existing) {
                    if ($rawPass !== '' && strlen($rawPass) >= 6) {
                        $payload['password'] = $rawPass;
                    }
                    $existing->update($payload);
                    $updatedCount++;
                } else {
                    $payload['kode_user'] = $this->generateNextKodeUser();
                    $payload['nomor_induk'] = $nomorInduk;
                    $payload['password'] = ($rawPass !== '' && strlen($rawPass) >= 6) ? $rawPass : $nomorInduk;
                    User::create($payload);
                    $createdCount++;
                }
            }
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status_message', "Impor CSV selesai: {$createdCount} akun baru ditambahkan, {$updatedCount} akun diperbarui.");
    }

    private function generateNextKodeUser(): string
    {
        $codes = User::query()->pluck('kode_user');
        $maxNum = 0;

        foreach ($codes as $code) {
            if (preg_match('/^U(\d+)$/i', (string) $code, $m) === 1) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $next = $maxNum + 1;

        return 'U' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }
}
