# Portal Jurnal PKL — SMK Prakarya Internasional Bandung (Laravel Edition)

Aplikasi manajemen dan verifikasi Jurnal Kegiatan Harian Praktik Kerja Lapangan (PKL) berbasis **Laravel**, **MySQL**, **Blade**, **Pure CSS3**, dan **Vanilla JavaScript ES6+** (tanpa CDN eksternal).

## Fitur Utama & Keamanan
- **Portal Login Tunggal** untuk Siswa, Guru Pembimbing, dan Administrator Sistem (tanpa menampilkan kredensial demo di antarmuka publik).
- **Dashboard Siswa (2 Tab):**
  - *Tab 1 — Jurnal Aktif & Input Harian:* Auto-draft ke `sessionStorage`, validasi rentang waktu & panjang uraian, **Layar Pratinjau Terkunci On-the-Spot** dengan tombol **← Kembali (Perbaiki Isian)** tanpa mereset form, serta **Signature Pad Digital Pemdis** (`400 × 180 px`, Pointer Events + `touch-action: none`).
  - *Tab 2 — Riwayat Edit & Arsip Terhapus:* Menampilkan snapshot revisi dan arsip *soft-delete* milik siswa yang bersangkutan.
  - *Cetak Rekap Jurnal:* Halaman siap cetak A4 (`@media print`) lengkap dengan kop sekolah, gambar tanda tangan Pemdis, dan status validasi Guru.
- **Dashboard Validasi Guru Pembimbing:** Fokus pada jurnal aktif seluruh siswa dengan filter status & pencarian, aksi **Setujui Final** dan **Minta Revisi**.
- **Dashboard Audit Administrator (3 Tab):** Pemantauan penuh atas semua jurnal aktif, log riwayat revisi (`journal_revisions`), dan arsip data terhapus (*soft-delete*).
- **Zero Permanent Delete & Immutable Audit Trail:** Model `Journal` dan `JournalRevision` memblokir penghapusan fisik baris database; seluruh perubahan/penghapusan merekam snapshot versi sebelumnya.
- **Anti-IDOR & Proteksi XSS:** Isolasi akses ketat berbasis peran & kepemilikan data di `JournalService` serta middleware `EnsureRole`, dan auto-escaping Blade `{{ ... }}`.

## Cara Menjalankan

1. Pastikan layanan **MySQL (XAMPP)** aktif.
2. Jalankan migrasi dan seeder (sudah dikonfigurasi ke database `smkpi_jurnal_pkl` di `.env`):
   ```bash
   php artisan migrate --seed
   ```
3. Jalankan server pengembangan Laravel:
   ```bash
   php artisan serve
   ```
   Buka http://localhost:8000 di browser.

## Menjalankan Pengujian Otomatis

```bash
php artisan test
```
