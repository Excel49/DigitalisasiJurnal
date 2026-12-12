# DESIGN.md: Portal Jurnal PKL SMK Prakarya Internasional Bandung

## Design Read

Reading this as: **Portal pencatatan jurnal lapangan (PKL) dan presensi geofence-selfie institusional** untuk **siswa SMK di lokasi industri (DUDI), guru pembimbing, dan administrator Hubin**, dalam gaya **buku log lapangan vokasi yang tegas, bersih, dan tahan cahaya luar ruang**, dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.

- **Dial:** `ENERGY 2 / RHYTHM 2 / MOTION 1`

---

## 1. Identitas & Karakter Visual

Portal ini adalah buku kerja resmi sekolah kejuruan yang dipakai siswa di bengkel, pabrik, dan kantor mitra industri, bukan halaman pemasaran SaaS. Karakter visualnya bertumpu pada lambang resmi **SMK Prakarya Internasional (SMK PI) Bandung**: otoritatif pada navigasi utama (Navy gelap), tajam pada satu titik aksen (Emas lambang sekolah), dan tenang pada bidang bacaan agar foto dokumentasi kerja serta tanda tangan Pembimbing Perusahaan menjadi pusat perhatian.

---

## 2. Disiplin Palet Warna (R-01, R-25, R-29)

Palet aktif dibatasi pada **2 warna inti merek + netral permukaan + 1 aksen sengaja**, ditambah warna semantik yang **hanya** muncul ketika menandai status alur kerja nyata.

### Warna Inti & Aksen Tunggal
- **Core 1, Brand Navy (`#030520` / `#0c133b`):** Digunakan khusus pada *sidebar* navigasi utama dan kepala identitas untuk memisahkan kerangka navigasi sekolah dari ruang kerja dokumen.
- **Core 2, Institutional Royal Blue (`#2e4fb4` / `#1d3587`, dark mode `#6ea0ff`):** Digunakan untuk tombol tindakan utama (*primary CTA*), indikator fokus keyboard, dan penanda tautan aktif.
- **Permukaan Netral:**
  - *Light Mode:* Kanvas kerja `#f1f2f0`, permukaan kartu `#ffffff`, permukaan sekunder `#f8f9fa`, teks utama `#0b0f29` (`18.9:1`), teks sekunder `#434b5e` (`7.77:1`), teks bantu `#5a6378` (`5.9:1`), garis kontrol `--border-strong: #757f91` (`3.98:1` >= `3.0:1` WCAG 1.4.11).
  - *Dark Mode:* Kanvas kerja `#0b1021`, permukaan kartu `#131b33`, permukaan sekunder `#1a2442`, teks utama `#f1f5f9` (`15.4:1`), teks sekunder `#cbd5e1` (`10.8:1`), teks bantu `#94a3b8` (`5.8:1`), garis kontrol `--border-strong: #64748b` (`3.3:1` >= `3.0:1` WCAG 1.4.11).
- **Satu Aksen Sengaja, SMK PI Crest Gold (`#ffcb17` di atas Navy `13.19:1`):** Digunakan secara hemat hanya pada penanda halaman aktif di *sidebar* dan lencana antrean penting di atas latar gelap.

### Warna Semantik Status (Khusus Status Nyata, Bukan Dekorasi Kartu)
- **Disetujui Final (Success):** Teks `#166534` di atas `#dcfce7` (`6.76:1`), tombol `#15803d` dengan teks `#ffffff` (`5.02:1`).
- **Menunggu Validasi (Warning):** Teks `#92400e` di atas `#fef3c7` (`6.75:1`), tombol `#b45309` dengan teks `#ffffff` (`5.02:1`).
- **Perlu Revisi / Galat (Danger):** Teks `#b91c1c` di atas `#fee2e2` (`5.64:1`), tombol `#b91c1c` dengan teks `#ffffff` (`6.47:1`).

---

## 3. Tema Terang & Gelap (R-21, R-34)

- **Tema Default (Terang):** Dipilih karena mayoritas siswa mengisi jurnal dan meminta tanda tangan Pembimbing Perusahaan di area bengkel/lapangan terbuka bercahaya terang, serta selaras dengan pratinjau cetak kertas A4.
- **Sakelar Tema Terang/Gelap (`Light / Dark Toggle`):** Tersedia di *topbar* dan halaman *login* (`localStorage: smkpi_theme`) untuk kenyamanan siswa dan guru saat menulis/memeriksa jurnal pada malam hari. Mode cetak (`@media print`) selalu memaksa permukaan kertas putih A4.

---

## 4. Tipografi & Skala Ukuran (R-03, R-06)

- **Typeface:** *System UI Sans-Serif Stack* (`-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif`).
- **Alasan Pemilihan:** Memuat instan `0 ms` tanpa unduhan *webfont* pada koneksi seluler area industri yang tidak stabil serta menjaga keterbacaan angka NIS, jam kerja, dan koordinat GPS.
- **Skala & Aturan Keterbacaan:**
  - Teks isi dan seluruh elemen `<input>`, `<select>`, `<textarea>` berukuran minimal `1rem` (`16px`) guna mencegah *auto-zoom* paksa pada iOS Safari dan menjaga keterbacaan pada perbesaran `200%`.
  - Label kelompok menu menggunakan `letter-spacing: 0.04em` (tanpa perenggangan ekstrem).

---

## 5. Tata Letak, Hierarki Elevasi, & Alasan Satu Kalimat (R-05, R-12, R-14, R-31)

Setiap keputusan visual utama ditetapkan dengan alasan satu kalimat (*one-line reason*):

1. **Mengapa palet Navy, Royal Blue, dan satu aksen Gold?** Warna tersebut diambil langsung dari identitas resmi SMK Prakarya Internasional Bandung sehingga portal dikenali sebagai sistem akademik sekolah, bukan template generik.
2. **Mengapa *System Font Stack* tanpa webfont eksternal?** Agar formulir jurnal terbuka seketika tanpa pergeseran huruf (*FOUT/CLS*) saat siswa mengakses dari area pabrik bersinyal lemah.
3. **Mengapa tata letak *Sidebar + Workspace* dengan *Bottom Nav* di ponsel?** Untuk memberikan akses satu ibu jari ke tugas harian (*Absensi, Input Jurnal, Riwayat*) di ponsel sekaligus ruang tabel audit lebar bagi Guru dan Admin di laptop.
4. **Mengapa bayangan (`box-shadow`) dibatasi hanya pada kartu kontainer utama, *topbar* lengket, *dropdown*, dan *modal*?** Agar bidang metrik dan baris informasi tetap menapak datar di bidang dasar (*ground plane*), sementara elemen yang benar-benar melayang (*dropdown* dan dialog konfirmasi) terangkat jelas (`R-12`).
5. **Mengapa kartu metrik tidak memakai garis warna pelangi yang sama rata, melainkan hanya menyorot kartu yang menuntut tindakan?** Agar mata pengguna langsung tertuju pada antrean yang harus dikerjakan (*Perlu Revisi*, *Menunggu Validasi*, atau *Siswa Tanpa Pembimbing*) tanpa distraksi warna pada angka arsip pasif (`R-01`, `R-14`).
6. **Mengapa garis tepi kiri berwarna hanya muncul pada kartu jurnal berstatus dan bukan pada kartu form biasa?** Karena garis tepi harus membawa informasi status validasi nyata (*Menunggu, Revisi, Disetujui*), bukan hiasan kosmetik (`R-01`).
7. **Mengapa ikon dibatasi pada navigasi, indikator status, dan tombol tindakan utama (tanpa ikon hiasan di judul `<h1>`)?** Agar ikon berfungsi mempercepat pemindaian target klik tanpa menduplikasi judul besar halaman (`R-04`).
8. **Mengapa panah (`←`) hanya dipakai pada tautan navigasi kembali (*back breadcrumb*)?** Karena panah hanya bermakna ketika menunjukkan arah kembali ke layar induk, bukan dekorasi rutin di setiap tombol CTA (`R-08`).
9. **Mengapa `MOTION 1` (hanya transisi status fokus/hover dan *drawer* tanpa animasi berulang)?** Karena aplikasi produktivitas harian harus terasa responsif dan tenang serta mematuhi `prefers-reduced-motion: reduce` (`R-19`, `R-39`).
