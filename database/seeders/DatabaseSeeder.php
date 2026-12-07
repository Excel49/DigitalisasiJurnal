<?php

namespace Database\Seeders;

use App\Models\Journal;
use App\Models\JournalActivity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private static function buildSeedSignature(string $label, string $pathData): string
    {
        $svg = implode('', [
            '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="180" viewBox="0 0 400 180">',
            '<rect width="400" height="180" fill="#ffffff"/>',
            sprintf('<path d="%s" fill="none" stroke="#0f172a" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>', $pathData),
            sprintf('<text x="200" y="162" text-anchor="middle" font-family="sans-serif" font-size="11" fill="#64748b">%s</text>', htmlspecialchars($label, ENT_QUOTES, 'UTF-8')),
            '</svg>',
        ]);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function buildSeedActivityPhoto(string $title, string $subtitle, string $accentColor): string
    {
        $svg = implode('', [
            '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="320" viewBox="0 0 480 320">',
            sprintf('<rect width="480" height="320" fill="%s"/>', $accentColor),
            '<rect x="24" y="24" width="432" height="272" rx="14" fill="#ffffff" fill-opacity="0.93"/>',
            '<circle cx="240" cy="122" r="36" fill="#dbeafe"/>',
            '<rect x="218" y="106" width="44" height="32" rx="6" fill="#1d4ed8"/>',
            '<circle cx="240" cy="122" r="9" fill="#ffffff"/>',
            sprintf('<text x="240" y="196" text-anchor="middle" font-family="sans-serif" font-weight="bold" font-size="16" fill="#0f172a">%s</text>', htmlspecialchars($title, ENT_QUOTES, 'UTF-8')),
            sprintf('<text x="240" y="224" text-anchor="middle" font-family="sans-serif" font-size="13" fill="#475569">%s</text>', htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8')),
            '</svg>',
        ]);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function run(): void
    {
        $u03 = User::updateOrCreate(
            ['nomor_induk' => '19850101'],
            [
                'kode_user' => 'U03',
                'nama' => 'Hendra Wijaya, S.Kom.',
                'email' => 'hendra.wijaya@smk-pi.sch.id',
                'no_telepon' => '081220001985',
                'password' => 'guru123',
                'role' => User::ROLE_GURU,
                'kelas' => 'Pembimbing PKL',
                'perusahaan' => 'SMK Prakarya Internasional Bandung',
            ]
        );

        $u01 = User::updateOrCreate(
            ['nomor_induk' => '24251001'],
            [
                'kode_user' => 'U01',
                'nama' => 'Rizky Pratama Putra',
                'email' => 'rizky.pratama@siswa.smk-pi.sch.id',
                'no_telepon' => '081321001001',
                'password' => 'siswa123',
                'role' => User::ROLE_SISWA,
                'guru_pembimbing_id' => $u03->id,
                'kelas' => 'XI TKJ 1',
                'perusahaan' => 'PT Sarana Pactindo Bandung',
            ]
        );

        $u02 = User::updateOrCreate(
            ['nomor_induk' => '24251002'],
            [
                'kode_user' => 'U02',
                'nama' => 'Siti Nabila Putri',
                'email' => 'siti.nabila@siswa.smk-pi.sch.id',
                'no_telepon' => '081321001002',
                'password' => 'siswa456',
                'role' => User::ROLE_SISWA,
                'guru_pembimbing_id' => $u03->id,
                'kelas' => 'XI RPL 1',
                'perusahaan' => 'PT Telkom Akses Bandung',
            ]
        );

        User::updateOrCreate(
            ['nomor_induk' => 'ADM001'],
            [
                'kode_user' => 'U04',
                'nama' => 'Admin Jurnal SMK PI',
                'email' => 'hubin@smk-pi.sch.id',
                'no_telepon' => '0225208637',
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
                'kelas' => 'Administrator Sistem',
                'perusahaan' => 'SMK Prakarya Internasional Bandung',
            ]
        );

        if (Journal::query()->count() > 0) {
            return;
        }

        $sigPemdis1 = self::buildSeedSignature(
            'TTD Digital — Budi Santoso',
            'M48 118 C72 52, 98 48, 108 108 C118 140, 146 64, 174 88 C196 108, 224 62, 256 96 C282 122, 314 78, 344 92'
        );

        $sigPemdis2 = self::buildSeedSignature(
            'TTD Digital — Dedi Kurniawan',
            'M56 104 C84 44, 122 132, 152 72 C178 46, 206 126, 238 82 C264 56, 304 114, 342 84'
        );

        // 1. Jurnal U01 berstatus Disetujui_Final (contoh 2 kegiatan dalam 1 hari, masing-masing berfoto)
        $j1 = Journal::create([
            'user_id' => $u01->id,
            'nomor_induk' => $u01->nomor_induk,
            'nama_siswa' => $u01->nama,
            'kelas' => $u01->kelas,
            'perusahaan' => $u01->perusahaan,
            'tanggal' => '2026-12-01',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kategori' => 'Pemeliharaan Perangkat (+1 kategori)',
            'uraian' => "1. [08:00–12:00] Melakukan pengecekan rutin perangkat switch jaringan lantai 2 dan crimping ulang 6 kabel UTP Cat6.\n2. [13:00–16:00] Menyusun dokumentasi topologi port patch panel ruang operasional.",
            'kendala' => 'Kegiatan #1: Satu port pada patch panel nomor 14 mengalami interferensi dan dipindahkan ke port cadangan.',
            'status' => Journal::STATUS_DISETUJUI_FINAL,
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => $sigPemdis1,
            'signed_at' => Carbon::parse('2026-12-01 16:10:00'),
            'guru_note' => 'Dokumentasi pekerjaan dan foto kegiatan sangat jelas dan rapi.',
            'guru_approved_by' => $u03->nama,
            'guru_approved_at' => Carbon::parse('2026-12-01 18:20:00'),
            'version' => 1,
            'is_deleted' => false,
        ]);

        JournalActivity::create([
            'journal_id' => $j1->id,
            'journal_version' => 1,
            'urutan' => 1,
            'kategori' => 'Pemeliharaan Perangkat',
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'uraian' => 'Melakukan pengecekan rutin perangkat switch jaringan lantai 2 dan crimping ulang 6 kabel UTP Cat6.',
            'kendala' => 'Satu port pada patch panel nomor 14 mengalami interferensi dan dipindahkan ke port cadangan.',
            'photo_path' => self::buildSeedActivityPhoto('Dokumentasi Kegiatan #1', 'Crimping UTP & Pengecekan Switch', '#1e3a8a'),
        ]);

        JournalActivity::create([
            'journal_id' => $j1->id,
            'journal_version' => 1,
            'urutan' => 2,
            'kategori' => 'Administrasi & Dokumentasi',
            'jam_mulai' => '13:00',
            'jam_selesai' => '16:00',
            'uraian' => 'Menyusun dokumentasi topologi port patch panel ruang operasional.',
            'kendala' => null,
            'photo_path' => self::buildSeedActivityPhoto('Dokumentasi Kegiatan #2', 'Labeling & Dokumentasi Patch Panel', '#0f766e'),
        ]);

        // 2. Jurnal U01 berstatus Menunggu_Guru
        $j2 = Journal::create([
            'user_id' => $u01->id,
            'nomor_induk' => $u01->nomor_induk,
            'nama_siswa' => $u01->nama,
            'kelas' => $u01->kelas,
            'perusahaan' => $u01->perusahaan,
            'tanggal' => '2026-12-02',
            'jam_mulai' => '08:30',
            'jam_selesai' => '15:30',
            'kategori' => 'Praktik Industri / PKL',
            'uraian' => 'Membantu instalasi sistem operasi Linux Server pada unit staging dan mencatat inventaris alamat IP statis perangkat kantor.',
            'kendala' => null,
            'status' => Journal::STATUS_MENUNGGU_GURU,
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => $sigPemdis1,
            'signed_at' => Carbon::parse('2026-12-02 15:40:00'),
            'guru_note' => null,
            'guru_approved_by' => null,
            'guru_approved_at' => null,
            'version' => 1,
            'is_deleted' => false,
        ]);

        JournalActivity::create([
            'journal_id' => $j2->id,
            'journal_version' => 1,
            'urutan' => 1,
            'kategori' => 'Praktik Industri / PKL',
            'jam_mulai' => '08:30',
            'jam_selesai' => '15:30',
            'uraian' => 'Membantu instalasi sistem operasi Linux Server pada unit staging dan mencatat inventaris alamat IP statis perangkat kantor.',
            'kendala' => null,
            'photo_path' => self::buildSeedActivityPhoto('Dokumentasi Kegiatan #1', 'Instalasi Linux Server Unit Staging', '#1d4ed8'),
        ]);

        // 3. Jurnal U02 berstatus Revisi_Guru
        $j3 = Journal::create([
            'user_id' => $u02->id,
            'nomor_induk' => $u02->nomor_induk,
            'nama_siswa' => $u02->nama,
            'kelas' => $u02->kelas,
            'perusahaan' => $u02->perusahaan,
            'tanggal' => '2026-12-02',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kategori' => 'Pengembangan Sistem',
            'uraian' => 'Melakukan konfigurasi database lokal untuk modul pelaporan gangguan jaringan.',
            'kendala' => 'Sempat terjadi konflik port pada layanan database lokal.',
            'status' => Journal::STATUS_REVISI_GURU,
            'pemdis_name' => 'Dedi Kurniawan',
            'signature_data' => $sigPemdis2,
            'signed_at' => Carbon::parse('2026-12-02 16:05:00'),
            'guru_note' => 'Mohon perjelas langkah konfigurasi yang dilakukan',
            'guru_approved_by' => null,
            'guru_approved_at' => null,
            'version' => 1,
            'is_deleted' => false,
        ]);

        JournalActivity::create([
            'journal_id' => $j3->id,
            'journal_version' => 1,
            'urutan' => 1,
            'kategori' => 'Pengembangan Sistem',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'uraian' => 'Melakukan konfigurasi database lokal untuk modul pelaporan gangguan jaringan.',
            'kendala' => 'Sempat terjadi konflik port pada layanan database lokal.',
            'photo_path' => self::buildSeedActivityPhoto('Dokumentasi Kegiatan #1', 'Konfigurasi Database Lokal', '#7c2d12'),
        ]);
    }
}
