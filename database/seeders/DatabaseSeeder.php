<?php

namespace Database\Seeders;

use App\Models\Journal;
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

    public function run(): void
    {
        $u01 = User::updateOrCreate(
            ['nomor_induk' => '24251001'],
            [
                'kode_user' => 'U01',
                'nama' => 'Rizky Pratama Putra',
                'password' => 'siswa123',
                'role' => User::ROLE_SISWA,
                'kelas' => 'XI TKJ 1',
                'perusahaan' => 'PT Sarana Pactindo Bandung',
            ]
        );

        $u02 = User::updateOrCreate(
            ['nomor_induk' => '24251002'],
            [
                'kode_user' => 'U02',
                'nama' => 'Siti Nabila Putri',
                'password' => 'siswa456',
                'role' => User::ROLE_SISWA,
                'kelas' => 'XI RPL 1',
                'perusahaan' => 'PT Telkom Akses Bandung',
            ]
        );

        $u03 = User::updateOrCreate(
            ['nomor_induk' => '19850101'],
            [
                'kode_user' => 'U03',
                'nama' => 'Hendra Wijaya, S.Kom.',
                'password' => 'guru123',
                'role' => User::ROLE_GURU,
                'kelas' => 'Pembimbing PKL',
                'perusahaan' => 'SMK Prakarya Internasional Bandung',
            ]
        );

        User::updateOrCreate(
            ['nomor_induk' => 'ADM001'],
            [
                'kode_user' => 'U04',
                'nama' => 'Admin Jurnal SMK PI',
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

        // 1. Jurnal U01 berstatus Disetujui_Final
        Journal::create([
            'user_id' => $u01->id,
            'nomor_induk' => $u01->nomor_induk,
            'nama_siswa' => $u01->nama,
            'kelas' => $u01->kelas,
            'perusahaan' => $u01->perusahaan,
            'tanggal' => '2026-12-01',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kategori' => 'Pemeliharaan Perangkat',
            'uraian' => 'Melakukan pengecekan rutin perangkat switch jaringan lantai 2, crimping ulang 6 kabel UTP Cat6, serta pengujian konektivitas LAN di ruang operasional.',
            'kendala' => 'Satu port pada patch panel nomor 14 mengalami interferensi dan dipindahkan ke port cadangan.',
            'status' => Journal::STATUS_DISETUJUI_FINAL,
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => $sigPemdis1,
            'signed_at' => Carbon::parse('2026-12-01 16:10:00'),
            'guru_note' => 'Dokumentasi pekerjaan sangat jelas dan rapi.',
            'guru_approved_by' => $u03->nama,
            'guru_approved_at' => Carbon::parse('2026-12-01 18:20:00'),
            'version' => 1,
            'is_deleted' => false,
        ]);

        // 2. Jurnal U01 berstatus Menunggu_Guru
        Journal::create([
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

        // 3. Jurnal U02 berstatus Revisi_Guru
        Journal::create([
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
    }
}
