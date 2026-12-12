<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const DEFAULT_RADIUS_METERS = 150;

    /**
     * Menghitung jarak permukaan bumi antara dua titik koordinat (Haversine formula) dalam satuan meter.
     */
    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadiusMeters = 6371000.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return (int) round($earthRadiusMeters * $c);
    }

    /**
     * Menyimpan titik koordinat lokasi tempat PKL siswa dan menguncinya agar tidak diubah sembarangan.
     *
     * @param array<string, mixed> $payload
     */
    public function saveStudentPklLocation(User $student, array $payload): User
    {
        if (!$student->isSiswa()) {
            abort(403, 'Hanya akun Siswa PKL yang dapat mengatur lokasi tempat PKL.');
        }

        if ($student->isPklLocationLocked()) {
            throw ValidationException::withMessages([
                'koordinat' => 'Titik koordinat tempat PKL Anda sudah terkunci. Hubungi Administrator / Divisi Hubin apabila terdapat perpindahan lokasi PKL.',
            ]);
        }

        [$lat, $lng] = $this->extractCoordinates($payload, 'koordinat');

        $student->update([
            'pkl_latitude' => round($lat, 7),
            'pkl_longitude' => round($lng, 7),
            'pkl_radius_meters' => $student->pkl_radius_meters > 0
                ? $student->pkl_radius_meters
                : self::DEFAULT_RADIUS_METERS,
            'pkl_location_locked_at' => now(),
        ]);

        return $student->refresh();
    }

    /**
     * Mencatat absensi masuk (check_in) atau absensi keluar/pulang (check_out)
     * dengan syarat wajib berada dalam radius area PKL dan melampirkan foto selfie wajah.
     *
     * @param array<string, mixed> $payload
     */
    public function recordAttendance(User $student, string $type, array $payload): Attendance
    {
        if (!$student->isSiswa()) {
            abort(403, 'Hanya akun Siswa PKL yang dapat melakukan absensi PKL.');
        }

        if (!in_array($type, ['check_in', 'check_out'], true)) {
            throw ValidationException::withMessages([
                'absensi' => 'Jenis absensi tidak dikenali.',
            ]);
        }

        if (!$student->hasPklCoordinates()) {
            throw ValidationException::withMessages([
                'lokasi' => 'Anda belum mendaftarkan titik koordinat tempat PKL. Silakan simpan koordinat tempat PKL Anda terlebih dahulu.',
            ]);
        }

        [$currentLat, $currentLng] = $this->extractCoordinates($payload, 'lokasi');

        $allowedRadius = $student->pkl_radius_meters > 0
            ? (int) $student->pkl_radius_meters
            : self::DEFAULT_RADIUS_METERS;

        $distanceMeters = $this->calculateDistanceMeters(
            (float) $student->pkl_latitude,
            (float) $student->pkl_longitude,
            $currentLat,
            $currentLng
        );

        if ($distanceMeters > $allowedRadius) {
            throw ValidationException::withMessages([
                'lokasi' => "Gagal absen: Posisi Anda berada di luar area tempat PKL (jarak saat ini {$distanceMeters} meter, batas maksimal radius {$allowedRadius} meter).",
            ]);
        }

        $todayStr = now()->format('Y-m-d');

        /** @var Attendance|null $existing */
        $existing = Attendance::query()
            ->where('user_id', $student->id)
            ->whereDate('tanggal', $todayStr)
            ->first();

        if ($type === 'check_in' && $existing && $existing->hasCheckedIn()) {
            throw ValidationException::withMessages([
                'absensi' => 'Anda sudah melakukan Absen Masuk pada hari ini (' . $existing->check_in_at->format('H:i') . ' WIB).',
            ]);
        }

        if ($type === 'check_out') {
            if (!$existing || !$existing->hasCheckedIn()) {
                throw ValidationException::withMessages([
                    'absensi' => 'Anda belum melakukan Absen Masuk hari ini. Silakan Absen Masuk terlebih dahulu.',
                ]);
            }
            if ($existing->hasCheckedOut()) {
                throw ValidationException::withMessages([
                    'absensi' => 'Anda sudah melakukan Absen Keluar / Pulang pada hari ini (' . $existing->check_out_at->format('H:i') . ' WIB).',
                ]);
            }
        }

        $selfiePath = $this->validateAndStoreSelfie($student, $todayStr, $type, $payload);

        if ($type === 'check_in') {
            if ($existing) {
                $existing->update([
                    'check_in_at' => now(),
                    'check_in_lat' => round($currentLat, 7),
                    'check_in_lng' => round($currentLng, 7),
                    'check_in_distance_meters' => $distanceMeters,
                    'check_in_selfie_path' => $selfiePath,
                ]);

                return $existing->refresh();
            }

            return Attendance::create([
                'user_id' => $student->id,
                'tanggal' => $todayStr,
                'check_in_at' => now(),
                'check_in_lat' => round($currentLat, 7),
                'check_in_lng' => round($currentLng, 7),
                'check_in_distance_meters' => $distanceMeters,
                'check_in_selfie_path' => $selfiePath,
            ]);
        }

        $existing->update([
            'check_out_at' => now(),
            'check_out_lat' => round($currentLat, 7),
            'check_out_lng' => round($currentLng, 7),
            'check_out_distance_meters' => $distanceMeters,
            'check_out_selfie_path' => $selfiePath,
        ]);

        return $existing->refresh();
    }

    /**
     * Mengekstrak dan memvalidasi pasangan latitude & longitude (mendukung kolom terpisah atau gabungan "lat, lng").
     *
     * @param array<string, mixed> $payload
     * @return array{0: float, 1: float}
     */
    private function extractCoordinates(array $payload, string $errorKey): array
    {
        $rawCombined = trim((string) ($payload['koordinat_gabungan'] ?? ''));
        $rawLat = trim((string) ($payload['latitude'] ?? ''));
        $rawLng = trim((string) ($payload['longitude'] ?? ''));

        if (($rawLat === '' || $rawLng === '') && $rawCombined !== '') {
            $parts = preg_split('/[\s,;]+/', $rawCombined) ?: [];
            if (count($parts) >= 2) {
                $rawLat = $parts[0];
                $rawLng = $parts[1];
            }
        }

        $rawLat = str_replace(',', '.', $rawLat);
        $rawLng = str_replace(',', '.', $rawLng);

        if ($rawLat === '' || $rawLng === '' || !is_numeric($rawLat) || !is_numeric($rawLng)) {
            throw ValidationException::withMessages([
                $errorKey => 'Koordinat lokasi GPS belum terdeteksi atau format tidak valid. Aktifkan izin lokasi GPS pada perangkat Anda.',
            ]);
        }

        $lat = (float) $rawLat;
        $lng = (float) $rawLng;

        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0 || ($lat == 0.0 && $lng == 0.0)) {
            throw ValidationException::withMessages([
                $errorKey => 'Rentang koordinat Latitude (-90 s.d. 90) atau Longitude (-180 s.d. 180) tidak valid.',
            ]);
        }

        return [$lat, $lng];
    }

    /**
     * Memvalidasi foto selfie wajah dari tangkapan kamera depan (base64 data URI) atau file kamera selfie.
     *
     * @param array<string, mixed> $payload
     */
    private function validateAndStoreSelfie(User $student, string $dateStr, string $type, array $payload): string
    {
        $selfieData = trim((string) ($payload['selfie_data'] ?? ''));
        $uploadedFile = $payload['selfie_photo'] ?? null;
        $dir = 'attendance-selfies/' . $student->id;

        if ($selfieData !== '') {
            if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+\/=]+)$/', $selfieData, $m)) {
                throw ValidationException::withMessages([
                    'selfie' => 'Format foto selfie wajah tidak valid. Silakan ambil ulang foto selfie dari kamera.',
                ]);
            }

            $binary = base64_decode($m[2], true);
            if ($binary === false || strlen($binary) < 800) {
                throw ValidationException::withMessages([
                    'selfie' => 'Data foto selfie kosong atau rusak. Silakan ambil foto selfie wajah kembali.',
                ]);
            }

            if (strlen($binary) > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'selfie' => 'Ukuran foto selfie maksimal 5 MB.',
                ]);
            }

            $info = @getimagesizefromstring($binary);
            if ($info === false || ($info[0] ?? 0) < 100 || ($info[1] ?? 0) < 100) {
                throw ValidationException::withMessages([
                    'selfie' => 'Resolusi foto selfie terlalu kecil atau bukan gambar wajah yang valid.',
                ]);
            }

            $ext = match ($info['mime'] ?? '') {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };

            $filename = "{$dateStr}-{$type}-" . Str::uuid()->toString() . ".{$ext}";
            $fullPath = "{$dir}/{$filename}";
            Storage::disk('public')->put($fullPath, $binary);

            return $fullPath;
        }

        if ($uploadedFile instanceof UploadedFile && $uploadedFile->isValid()) {
            $mime = strtolower((string) $uploadedFile->getMimeType());
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw ValidationException::withMessages([
                    'selfie' => 'Foto selfie wajib berformat JPG, PNG, atau WEBP.',
                ]);
            }

            if ($uploadedFile->getSize() > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'selfie' => 'Ukuran foto selfie maksimal 5 MB.',
                ]);
            }

            $binary = (string) file_get_contents($uploadedFile->getRealPath());
            $info = @getimagesizefromstring($binary);
            if ($info === false || ($info[0] ?? 0) < 100 || ($info[1] ?? 0) < 100) {
                throw ValidationException::withMessages([
                    'selfie' => 'Berkas foto selfie tidak valid atau resolusi terlalu kecil.',
                ]);
            }

            $ext = $uploadedFile->extension() ?: 'jpg';
            $filename = "{$dateStr}-{$type}-" . Str::uuid()->toString() . ".{$ext}";

            return $uploadedFile->storeAs($dir, $filename, 'public');
        }

        throw ValidationException::withMessages([
            'selfie' => 'Foto selfie wajah wajib diambil saat absen untuk mencegah titip absen.',
        ]);
    }
}
