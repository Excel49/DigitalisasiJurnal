# UI/UX Requirements Specification: Portal Jurnal PKL SMK Prakarya Internasional Bandung

Dokumen ini mendefinisikan kebutuhan antarmuka pengguna (*User Interface* / UI) dan pengalaman pengguna (*User Experience* / UX) untuk aplikasi web **Portal Jurnal PKL SMK Prakarya Internasional Bandung**. Spesifikasi ini menjadi acuan desain visual, tata letak responsif, alur interaksi, komponen antarmuka, aksesibilitas, serta format cetak dokumen.

---

## 1. Tujuan & Prinsip Utama UI/UX

1. **Mobile-First di Lokasi Industri (DUDI):** Siswa mengisi jurnal langsung dari bengkel, pabrik, atau kantor mitra menggunakan ponsel pintar, sehingga seluruh formulir, unggahan foto kamera/galeri, dan navigasi wajib nyaman dioperasikan dengan satu tangan (*thumb-friendly*).
2. **Zero-Account Friction bagi Pembimbing Perusahaan (Pemdis):** Pembimbing industri tidak dibebani pembuatan akun atau login terpisah. Pengesahan dilakukan langsung di perangkat siswa melalui **Layar Pratinjau Terkunci (*On-the-Spot Locked Preview*)** dan **Kanvas Tanda Tangan Digital Sentuh**.
3. **Ruang Kerja Fokus Peran (*Role-Focused Workspace*):** Antarmuka memisahkan menu dan aksi secara tegas untuk tiga peran pengguna (**Siswa PKL**, **Guru Pembimbing**, dan **Administrator / Divisi Hubin**) tanpa menampilkan tombol atau menu di luar wewenang peran aktif.
4. **Transparansi Audit & Pencegahan Kehilangan Data:** Tidak ada tombol hapus permanen (*Zero Permanent Delete*), jurnal berstatus **Disetujui Final** terkunci secara visual dari pengeditan, dan formulir input siswa menyimpan konsep (*auto-draft*) secara otomatis agar ketikan tidak hilang saat sinyal terputus.
5. **Ringan Tanpa Ketergantungan CDN Eksternal:** Seluruh gaya visual (`public/css/portal.css`), skrip interaksi (`public/js/portal.js`), dan ikon SVG dimuat secara lokal agar halaman terbuka cepat meskipun di jaringan seluler lapangan yang terbatas.

---

## 2. Sistem Desain & Identitas Visual (*Design System*)

### 2.1 Palet Warna Resmi (Identitas SMK Prakarya Internasional Bandung)

| Kategori Token | Variabel CSS | Kode Hex | Penggunaan Utama pada Antarmuka |
| :--- | :--- | :--- | :--- |
| **Brand Navy (Gelap)** | `--brand-navy` / `--brand-navy-mid` | `#030520` / `#0c133b` | Latar gradasi *sidebar* navigasi kiri dan aksen kepala halaman resmi |
| **Brand Gold (Aksen)** | `--accent-gold` | `#ffcb17` | Garis aksen pemisah *brand bar*, penanda menu aktif, dan sorotan identitas sekolah |
| **Brand Lime (Hover)** | `--accent-lime` | `#acb011` | Aksen sekunder identitas navigasi sekolah |
| **Primary Blue** | `--primary` / `--primary-dark` | `#2e4fb4` / `#1d3587` | Tombol aksi utama (*CTA*), tautan aktif, fokus *input*, dan angka statistik utama |
| **Primary Tint** | `--primary-light` / `--primary-border` | `#eef2fc` / `#b8c7f4` | Latar sorotan lembut kartu informasi, tab aktif, dan bingkai fokus |
| **Success (Disetujui)** | `--success` / `--success-bg` | `#15803d` / `#dcfce7` | Badge status **Disetujui Final**, tombol pengesahan tanda tangan, tombol ekspor Excel, & pesan sukses |
| **Warning (Menunggu)** | `--warning` / `--warning-bg` | `#b45309` / `#fef3c7` | Badge status **Menunggu Validasi**, kotak catatan revisi guru, dan lencana antrean validasi |
| **Danger (Revisi / Error)** | `--danger` / `--danger-text` / `--danger-bg` | `#b91c1c` / `#991b1b` / `#fee2e2` | Badge status **Perlu Revisi**, tanda wajib isi (`*`), tombol hapus baris/ekspor PDF, & pesan galat (`>= 6.47:1` WCAG AA) |
| **Info** | `--info` / `--info-text` / `--info-bg` | `#1d4ed8` / `#1e40af` / `#e6f0fd` | Badge kelas/peran siswa dan indikator mode pratinjau Pemdis |
| **Netral & Permukaan** | `--bg` / `--surface` / `--border-strong` | `#f1f2f0` / `#ffffff` / `#757f91` | Kanvas kerja (`#f1f2f0`), kartu (`#ffffff`), dan tepi kontrol non-teks `#757f91` (`4.04:1 >= 3.0:1` WCAG 1.4.11), dilengkapi dukungan penuh **Mode Gelap (`data-theme="dark"`)** |
| **Teks** | `--text` / `--text-muted` / `--text-subtle` | `#0b0f29` / `#434b5e` / `#5a6378` | Hierarki keterbacaan teks judul, isi paragraf, dan keterangan bantu (`>= 5.36:1` WCAG AA) |

### 2.2 Tipografi, Sudut Membulat (*Border Radius*), & Bayangan (*Elevation*)
- **Font Stack:** `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` dengan `line-height: 1.5` dan perataan teks tajam (`-webkit-font-smoothing: antialiased`).
- **Skala Radius:** `--radius-sm: 6px` (badge, input kecil, chip), `--radius: 10px` (tombol, input form, alert), `--radius-lg: 14px` (kartu utama, dialog modal, kartu login).
- **Skala Bayangan:** `--shadow-sm` untuk kartu standar, `--shadow` untuk *dropdown* dan komponen melayang, serta `--shadow-lg` untuk *modal dialog* dan *drawer* mobile.
- **Ikonografi & Avatar:** Menggunakan *inline SVG* bergaris bersih (`stroke-width="2"`, `aria-hidden="true"`). Profil pengguna menampilkan foto lingkaran (`avatar-circle`); jika pengguna belum mengunggah foto, sistem otomatis merender **2 huruf inisial nama** secara kontras.

---

## 3. Arsitektur Tata Letak (*App Shell*) & Navigasi

### 3.1 Tata Letak Tamu (*Guest Layout*)
- Digunakan khusus pada halaman `/login`.
- Menampilkan latar bersih tanpa *sidebar* maupun *topbar*, memusatkan perhatian pada **Kartu Login** berlogo SMK Prakarya Internasional Bandung disertai area notifikasi status/galat di atas kartu.

### 3.2 Tata Letak Pengguna Terautentikasi (*Authenticated App Shell*)
1. **Sidebar Navigasi Kiri (`262px`):**
   - **Desktop (`> 960px`):** Menempel di sisi kiri (*sticky full-height*) dan dapat dilipat (*collapse/expand*) melalui tombol burger; preferensi lipatan disimpan di `localStorage` (`smkpi_sidebar_collapsed`).
   - **Tablet & Mobile (`≤ 960px`):** Berubah menjadi *slide-over drawer* dengan lapisan latar gelap (`#sidebar-backdrop`), dilengkapi tombol tutup `×`, penutupan saat klik di luar area, dan dukungan tombol `Escape`.
   - **Lencana Notifikasi Real-Time (`nav-notif-badge`):**
     - **Siswa (`Riwayat Jurnal`):** Lencana merah jumlah jurnal berstatus *Perlu Revisi*.
     - **Guru (`Validasi Jurnal`):** Lencana kuning jumlah jurnal siswa bimbingan berstatus *Menunggu Validasi*.
     - **Admin (`Kelola Pengguna`):** Lencana kuning jumlah siswa yang *belum ditugaskan Guru Pembimbing*.
2. **Topbar Atas:**
   - Sisi kiri memuat **Tombol Burger** dan konteks lokasi halaman (`SMK Prakarya Internasional Bandung • [Nama Halaman / Breadcrumb]`).
   - Sisi kanan memuat **Trigger Profil Pengguna** (Nama Lengkap, Peran • Kelas, dan Avatar/Inisial) yang membuka *dropdown menu* berisi ringkasan kontak, tautan **Edit Profil & Kata Sandi**, serta tombol **Keluar Sistem**.
3. **Bottom Navigation Bar Khusus Mobile (`≤ 768px`):**
   - Bilah navigasi bawah tetap (*fixed bottom bar*) berisi menu utama sesuai peran aktif tanpa menaruh menu *Profil* di bilah bawah (karena *Profil* diakses melalui tombol kanan atas `#profile-menu-btn`). Untuk **Siswa**, urutan dari kiri ke kanan secara tetap adalah: **1. Dashboard**, **2. Absen**, **3. Input Jurnal**, dan **4. Riwayat** (Guru: *Validasi, Siswa, Rekap*; Admin: *Audit, Pengguna, Rekap*).

---

## 4. Kebutuhan Layar & Alur UX per Peran (*Screen-by-Screen Requirements*)

### 4.1 Halaman Autentikasi (`/login`)
- **Input Tunggal Multi-Peran:** Satu kolom `Nomor Siswa / NIP / ID Admin` (`nomor_induk`) untuk semua peran agar pengguna tidak bingung memilih jenis login.
- **Kontrol Kata Sandi:** Kolom kata sandi wajib dilengkapi tombol teks/toggle **Tampilkan / Sembunyikan** (`aria-pressed`) untuk mencegah salah ketik di papan ketik ponsel.
- **Umpan Balik Keamanan:** Menampilkan pesan peringatan jelas dalam bahasa Indonesia ketika kredensial salah, akun dinonaktifkan admin, atau pengguna terkena batas percobaan login (*Rate Limiting* maks. 5 percobaan gagal per 60 detik).

### 4.2 Modul Siswa PKL
1. **Dashboard Siswa (`/siswa/dashboard`):**
   - Bebas dari deretan *banner* notifikasi dan tanpa daftar *Jurnal Terbaru* agar tampilan ringkas serta langsung berfokus pada tindakan harian.
   - Menampilkan **2 Main Card Utama** yang ringkas dan *to-the-point* (tanpa kotak metadata berulang):
     - **Main Card 1 (`Absen PKL`):** Ikon lokasi, 1 badge status (*Belum Absen / Sudah Masuk / Selesai Absen*), 1 kalimat singkat, dan tombol utama (`Absen Masuk` / `Absen Pulang` / `Lihat Absen`).
     - **Main Card 2 (`Input Jurnal`):** Ikon tulis, 1 badge status (*Belum Diisi / Draft Tersimpan / Sudah Diisi*), 1 kalimat singkat, dan tombol utama `Isi Jurnal Hari Ini` atau `Lanjutkan Draft Hari Ini` (serta `Perbaiki Revisi` jika ada).
   - Di bawah kedua kartu utama terdapat 4 kartu metrik ringkasan capaian jurnal pribadi (*Total Jurnal Aktif, Menunggu Validasi Guru, Disetujui Final, Perlu Revisi*).
2. **Input & Perbaikan Jurnal Harian (Alur 2 Tahap `/siswa/jurnal/input` & `/siswa/jurnal/{id}/edit`):**
   - **Tahap 1: Formulir Rincian Kegiatan (`#step-form-box`):**
     - Pemilih **Tanggal Pelaksanaan PKL** (default hari ini).
     - **Tumpukan Kartu Multi-Kegiatan Dinamis:** Siswa dapat menambah beberapa kegiatan dalam satu hari melalui tombol `+ Tambah Kegiatan Lain` dan menghapus baris tambahan melalui tombol `Hapus Kegiatan` (minimal 1 kegiatan selalu aktif).
     - Setiap kartu kegiatan memuat:
       - Pilihan **8 Kategori Kegiatan Lintas Jurusan** (mendukung jurusan TI, rekayasa/mesin, kelistrikan, maupun administrasi perkantoran).
       - Input **Jam Mulai** dan **Jam Selesai** dalam grid 3 kolom yang otomatis menumpuk rapi di layar ponsel.
       - Area teks **Uraian Kegiatan** wajib isi dengan **penghitung karakter langsung** (`0 / min. 10 karakter`).
       - Area teks **Kendala / Hambatan** (opsional).
       - **Unggah Multi-Foto Dokumentasi Wajib per Kegiatan:** Mendukung pemilihan beberapa foto sekaligus (`JPG/PNG/WEBP`, maks. 5 MB/foto, maks. 10 foto) dengan lencana penghitung (`X foto dipilih`), grid *thumbnail chip* pratinjau instan, dan tombol `×` untuk membatalkan foto tertentu sebelum dikirim.
     - **Penyimpanan Draft Kegiatan di Server (`Simpan Draft Kegiatan` / `STATUS_DRAFT`) & Auto-Draft Lokal:** Siswa dapat menyimpan kegiatan pagi/siang beserta foto ke server melalui tombol `Simpan Draft Kegiatan` (`POST /siswa/journals/draft`) tanpa harus langsung meminta tanda tangan Pemdis. Draft aman meskipun browser ditutup atau berganti perangkat, tidak muncul di antrean Guru Pembimbing, Audit Admin, maupun Cetak A4 sebelum dikirim final, dan otomatis dimuat ulang saat siswa membuka halaman `Input Jurnal` untuk dilanjutkan hingga pengesahan 1x TTD Pemdis di akhir hari.
     - **Mode Revisi Opsi 3 (Tanggal Asli Terkunci & Tanpa Wajib TTD Ulang Pemdis):** Saat jurnal berstatus `Revisi_Guru` dibuka kembali beberapa hari kemudian (`?edit={id}`), kolom **Tanggal Pelaksanaan** dikunci pada tanggal kegiatan asli (`readonly` serta dikunci di sisi server), menampilkan kotak **Catatan Revisi Guru** serta kolom wajib **Alasan Perubahan / Perbaikan**, dan mempertahankan tanda tangan asli Pembimbing Perusahaan secara bawaan sehingga siswa cukup klik 1 tombol **`Kirim Perbaikan ke Guru`** tanpa harus mengejar TTD ulang Pemdis (dengan tombol sekunder opsional `Ganti TTD Pemdis` bila diperlukan).
   - **Tahap 2: Layar Pratinjau Terkunci & Signature Pad Pemdis (`#step-preview-box`):**
     - Saat siswa menekan `Pratinjau & Minta TTD Pemdis`, sistem memvalidasi kelengkapan seluruh kegiatan dan foto terlebih dahulu. Jika valid, formulir disembunyikan dan digantikan tampilan **Dokumen Pratinjau Terkunci** berlabel `Mode Pengesahan Pembimbing Perusahaan`.
     - Menampilkan seluruh biodata siswa, tanggal, daftar kegiatan, serta *thumbnail* foto dokumentasi secara hanya-baca agar Pembimbing Perusahaan dapat memeriksa isian dengan jelas sebelum menandatangani.
     - Menyediakan tombol `← Kembali (Perbaiki Isian)` yang mengembalikan siswa ke Tahap 1 **tanpa menghapus isian teks maupun berkas foto yang sudah dipilih**.
     - Menyediakan kolom **Nama Pembimbing Perusahaan (Pemdis)** dan **Kanvas Tanda Tangan Digital (`400×180 px`)** berbasis *Pointer Events* (`touch-action: none` agar layar tidak ikut bergulir saat ditandatangani jari/stilus), indikator status coretan, tombol `Hapus Coretan`, dan tombol pengesahan hijau berukuran besar `Tanda Tangani & Setujui`.
3. **Riwayat & Detail Jurnal Siswa (`/siswa/jurnal/riwayat` & `/siswa/jurnal/{id}`):**
   - Menyajikan daftar jurnal berpaginasi dengan filter status dan pencarian kata kunci.
   - Setiap baris/kartu menampilkan tanggal, rentang jam, jumlah kegiatan & foto, nama Pemdis, serta badge warna status validasi (**tanpa** menampilkan label nomor versi teknis seperti `v1`/`v2` agar antarmuka tetap bersih).
   - Tombol aksi kontekstual sesuai status:
     - `Menunggu Validasi`: dapat melihat detail atau memindahkan ke arsip (*Soft-Delete* melalui modal konfirmasi wajib alasan).
     - `Perlu Revisi`: menampilkan catatan koreksi guru secara menonjol beserta tombol utama **Perbaiki Jurnal** dan opsi arsip.
     - `Disetujui Final`: terkunci penuh (hanya tombol **Detail** tanpa tombol edit/hapus).
   - Halaman **Detail Jurnal** menampilkan rincian seluruh kegiatan, galeri foto yang dapat diperbesar (*zoom modal*) sekaligus **diunduh ulang**, gambar tanda tangan Pemdis, dan garis waktu riwayat perubahan.
4. **Cetak Rekap A4 Siswa (`/siswa/jurnal/cetak`):**
   - Menampilkan bilah alat atas (`.no-print`) berisi tombol kembali dan tombol `Cetak Lembar Jurnal` (`window.print()`).
   - Menyajikan pratinjau kertas kerja resmi berkop surat & logo SMK Prakarya Internasional Bandung, biodata siswa, tabel seluruh kegiatan lengkap dengan *thumbnail* foto bukti, tanda tangan digital Pemdis, status validasi guru, serta kolom tanda tangan basah akhir periode.

### 4.3 Modul Guru Pembimbing (3 Navigasi Terpadu)
1. **Menu 1: Validasi Jurnal (`/guru/dashboard`):**
   - **5 Kartu Statistik Ringkas:** *Siswa Bimbingan* (berupa kartu tautan klik-langsung menuju daftar siswa), *Total Jurnal Aktif*, *Menunggu Validasi*, *Perlu Revisi*, dan *Disetujui Final*.
   - **Bilah Tab Status Terpadu (*Unified Status Pill Bar*):** Menyatukan filter `Semua`, `Menunggu Validasi`, `Perlu Revisi`, dan `Disetujui Final` beserta angka penghitung di dalam satu kartu kerja utama.
   - **Toolbar Pencarian & Filter Siswa:** Pencarian kata kunci (nama, NIS, uraian) dan *dropdown* pemilihan siswa bimbingan tertentu dengan *auto-submit*.
   - **Kartu Pemeriksaan Jurnal:** Menampilkan kegiatan, galeri foto (*klik untuk perbesar/unduh*), dan tanda tangan Pemdis, dilengkapi tombol aksi **Setujui Final** dan **Minta Revisi** (membuka modal wajib isi catatan revisi bagi siswa).
2. **Menu 2: Siswa Bimbingan & Detail Informasi Siswa (`/guru/siswa` & `/guru/siswa/{student}`):**
   - **Tabel Baris Ringkas (`/guru/siswa`):** Menampilkan daftar siswa bimbingan dalam bentuk baris padat dan mudah dipindai yang hanya memuat: `No`, `ID Siswa / NIS`, `Avatar + Nama Siswa`, `Kelas & Jurusan`, serta tombol `Detail` disertai kolom pencarian cepat.
   - **Halaman Detail Informasi Siswa (`/guru/siswa/{student}`):** Menampilkan kartu profil lengkap siswa (12 atribut biodata, penempatan PKL, nama Pemdis terakhir, kontak, dan rekap statistik jurnal/aktivitas/foto) dengan penanda eksplisit **`Data Hanya Baca (Read-Only)`** (tanpa input edit), tombol ekspor cepat `Unduh PDF Siswa` & `Unduh Excel Siswa`, serta daftar riwayat jurnal harian khusus siswa tersebut.
3. **Menu 3: Rekap Laporan (`/guru/rekap`):**
   - Menyatukan seluruh kebutuhan pengunduhan laporan guru dalam satu halaman yang terbagi atas dua kartu jelas:
     - **Kartu 1 (Rekapitulasi Data Keseluruhan):** Ringkasan total siswa bimbingan & status jurnal disertai dua tombol menonjol `Unduh PDF Keseluruhan` (merah) dan `Unduh Excel Keseluruhan` (hijau).
     - **Kartu 2 (Unduh Data Jurnal Setiap Siswa):** Tabel daftar siswa bimbingan dengan pencarian serta pasangan tombol garis tepi `PDF` dan `Excel` pada setiap baris siswa.

### 4.4 Modul Administrator / Divisi Hubin (3 Navigasi Utama)
1. **Menu 1: Audit Jurnal (`/admin/dashboard`):**
   - Menampilkan statistik kepatuhan seluruh sekolah dan **3 Tab Pengawasan Hanya-Baca (*Read-Only*)**:
     - `Jurnal Aktif`: daftar jurnal seluruh siswa lintas guru pembimbing tanpa tombol ubah status validasi.
     - `Log Revisi`: kartu perbandingan riwayat perubahan (*snapshot sebelum vs sesudah*, pelaku perubahan, waktu, dan alasan revisi).
     - `Jurnal Dihapus`: kartu arsip *soft-delete* beserta waktu dan alasan pengarsipan.
2. **Menu 2: Kelola Pengguna & Penempatan (`/admin/pengguna`, `/tambah`, `/{id}/edit`):**
   - **4 Kartu Statistik Akun:** *Total Akun*, *Siswa PKL*, *Guru Pembimbing*, serta kartu sorotan merah klik-langsung **Siswa Belum Ada Pembimbing**.
   - **Panel Impor Massal CSV Excel:** Kartu unggah berkas `.csv` satu langkah yang berdampingan dengan tombol `Unduh Template CSV` dan `+ Tambah Pengguna` di kepala halaman.
   - **Tabel Manajemen Pengguna:** Dilengkapi pencarian serta filter *Peran* (`Semua`, `Siswa PKL`, `Guru Pembimbing`, `Administrator`, `Siswa Tanpa Pembimbing`) dan *Status* (`Aktif` / `Nonaktif`), penanda badge `Belum Ditugaskan` bagi siswa tanpa guru, serta tombol aksi `Edit` dan `Aktifkan / Nonaktifkan` (proteksi UI menyembunyikan tombol nonaktifkan pada akun admin yang sedang login sendiri).
   - **Formulir Tambah/Edit Pengguna:** Menyesuaikan atribut penempatan perusahaan & pilihan *dropdown* Guru Pembimbing bagi akun berperangai Siswa, serta opsi pembaruan/reset kata sandi.
3. **Menu 3: Rekap Laporan Sekolah (`/admin/rekap`):**
   - Menyediakan panel filter multi-kriteria (Guru Pembimbing, Siswa, Status Validasi, dan Rentang Tanggal) untuk mengunduh laporan tingkat sekolah dalam format **PDF A4 Lanskap** (berlogo sekolah & bertanda tangan digital Pemdis) maupun **Microsoft Excel (`.xlsx`)**.

### 4.5 Halaman Profil Pengguna (`/profil`)
- Tersedia seragam bagi seluruh peran untuk mengelola foto profil (pratinjau bulat + unggah foto baru + opsi hapus foto), alamat email, nomor telepon/WhatsApp, dan pergantian kata sandi.
- **Pembedaan Visual Field Terkunci:** Atribut akademik resmi (seperti Nomor Induk/NIS/NIP, Kelas & Jurusan, serta Guru Pembimbing pada akun Siswa/Guru) ditampilkan dalam gaya *read-only/disabled* dengan keterangan jelas bahwa perubahan data master dikelola oleh Administrator Hubin.

---

## 5. Komponen Interaktif Global & Pola Umpan Balik (*Micro-Interactions*)

1. **Modal Aksi Global (`#app-modal`):**
   - Satu komponen dialog aksesibel (`role="dialog"`, `aria-modal="true"`) yang beradaptasi untuk empat konteks:
     - Konfirmasi **Setujui Final** oleh Guru Pembimbing.
     - Formulir **Minta Revisi** oleh Guru Pembimbing (kolom catatan wajib diisi; validasi klien mencegah pengiriman kosong).
     - Formulir **Arsipkan / Hapus Jurnal** oleh Siswa (kolom alasan pengarsipan wajib diisi).
     - **Lightbox Pratinjau Gambar:** Menampilkan perbesaran foto kegiatan maupun citra tanda tangan digital Pemdis lengkap dengan tombol **`Unduh Foto`**.
   - Mendukung penutupan melalui tombol `×`, tombol `Tutup`, klik area gelap di luar kotak, maupun tombol papan ketik `Escape`.
2. **Keadaan Kosong (*Empty States*):**
   - Setiap tabel dan daftar jurnal wajib menampilkan kotak `.empty-state` yang informatif (bukan area kosong melompong) saat belum ada data atau ketika hasil filter pencarian tidak menemukan kecocokan, disertai tombol `Reset` filter bila pencarian sedang aktif.
3. **Hierarki Pesan Peringatan (*Alert Banners*):**
   - `alert-success` (`role="status"`): umpan balik hijau setelah berhasil menyimpan jurnal, memvalidasi, atau memperbarui data.
   - `alert-warning` (`role="status"`): sorotan kuning untuk catatan revisi dari guru pembimbing.
   - `alert-error` (`role="alert"`): ringkasan validasi merah baik dari sisi klien maupun peladen (*server-side validation*) dengan tetap mempertahankan seluruh isian formulir sebelumnya (`old()`).

---

## 6. Standar Responsivitas, Aksesibilitas (a11y), Cetak, & Keamanan UI

### 6.1 Titik Henti Responsif (*Responsive Breakpoints*)
- **`> 1100px` (Desktop Lebar):** Sidebar penuh `262px`, grid statistik 4–5 kolom, formulir waktu 3 kolom, tabel data horizontal penuh.
- **`≤ 960px` (Tablet / Layar Menengah):** Sidebar beralih menjadi *slide-over drawer* tersembunyi; ruang kerja utama menggunakan lebar penuh `100%`.
- **`≤ 768px` (Mobile / Smartphone):**
  - **Mobile Bottom Navigation Bar** aktif di tepi bawah layar (ruang konten bawah diberi *padding* aman agar tidak tertutup navigasi).
  - Tabel data (`student-rows-table`) bertransformasi menjadi **kartu baris bertumpuk (*stacked card rows*)** yang merender label kolom secara otomatis dari atribut `data-label="..."` sehingga tidak terjadi geser horizontal yang menyulitkan pembacaan di ponsel.
  - Baris tombol aksi dan toolbar pencarian menyesuaikan lebar penuh (*full-width touch targets* tinggi minimal `40–44px`).
- **`≤ 680px` (Mobile Kecil):** Grid metrik menyempit menjadi 1–2 kolom ringkas dan elemen *topbar* menyembunyikan teks sekunder agar tidak bertumpuk.

### 6.2 Gaya Cetak Dokumen (`@media print`)
- Seluruh elemen navigasi dan kontrol interaktif yang diberi kelas `.no-print` (*sidebar, topbar, mobile bottom nav, alert banner, modal, tombol cetak*) wajib disembunyikan penuh (`display: none !important`).
- Lembar `.print-sheet` diatur ke latar putih bersih tanpa bayangan kartu, garis tabel hitam tegas untuk hasil cetak tajam di kertas A4, serta pencegahan pemotongan baris tanda tangan di tengah halaman (`page-break-inside: avoid`).

### 6.3 Standar Aksesibilitas (*Web Accessibility*) & Kompatibilitas HTTPS
- **Semantik & Navigasi Keyboard:** Setiap kontrol formulir terhubung dengan `<label for="...">` atau `aria-label`; tombol burger, toggle sandi, dan dropdown profil memperbarui atribut `aria-expanded` / `aria-pressed` secara dinamis; seluruh aksi utama dapat diakses menggunakan tombol `Tab`, `Enter`, dan `Escape`.
- **Kontras Visual:** Pasangan teks dan warna latar pada badge status, tombol utama, serta teks isi memenuhi rasio kontras keterbacaan standar WCAG AA baik di dalam ruangan maupun di bawah cahaya terang lapangan.
- **Keamanan Pengiriman Formulir (HTTPS Reverse Proxy Safe):** Seluruh atribut `action` formulir dan URL aksi pada `data-url` modal menggunakan jalur relatif atau skema HTTPS yang selaras dengan halaman aktif agar pengguna tidak pernah mengalami peringatan *mixed-content / form submission not secure* pada peramban modern.

---

## 7. Spesifikasi Kasus Kritis: Offline Total, Loading/Upload Error, Zoom Teks, Lupa Sandi, & Kanal Notifikasi

 Bagian ini merinci perbandingan **kondisi sistem saat ini** dengan **kebutuhan spesifikasi UI/UX yang harus dipenuhi** untuk skenario lapangan yang ekstrem.

### 7.1 Kondisi Offline Total (Tanpa Koneksi Internet Sama Sekali)
- **Kondisi Saat Ini:**
  - Aplikasi masih berarsitektur *Server-Rendered Multi-Page Application* (Laravel Blade) tanpa *Service Worker / PWA*.
  - **Membuka form dari awal saat offline total:** **Belum bisa** (peramban membutuhkan koneksi ke server untuk memuat `/siswa/jurnal/input`).
  - **Mengisi form jika halaman sudah terbuka sebelum masuk area tanpa sinyal (mis. ruang produksi/basement pabrik):** **Bisa diisi penuh hingga pratinjau & tanda tangan kanvas Pemdis** karena seluruh logika multi-kegiatan, baca foto (`FileReader`), dan kanvas HTML5 berjalan murni di sisi klien. Namun, *auto-draft* saat ini baru menyimpan teks ke `sessionStorage` (hilang bila tab ditutup dan belum menyimpan *blob* foto/TTD), serta penekanan tombol kirim saat offline akan memicu kegagalan muat halaman peramban.
- **Spesifikasi UI/UX yang Dibutuhkan:**
  1. **Banner Status Jaringan Real-Time (`online` / `offline`):** Menampilkan pita peringatan lengket (*sticky banner*) saat `navigator.onLine === false`: *"Koneksi terputus: Anda tetap dapat mengisi kegiatan, memilih foto, dan meminta TTD Pemdis. Tunggu sinyal kembali sebelum menekan Kirim."*
  2. **Penguncian Tombol Kirim Saat Offline (*Offline Submit Guard*):** Saat offline, tombol `Tanda Tangani & Setujui` dicegah melakukan *native form POST* yang merusak halaman; sebagai gantinya menyimpan seluruh paket (teks + *blob* foto + PNG tanda tangan) ke penyimpanan persisten peramban (**`IndexedDB`**) sebagai **Draft Tertunda Siap Kirim**.
  3. **PWA App-Shell Caching (Target Pengembangan Offline Penuh):** Mendaftarkan *Service Worker* untuk meng-cache *shell* halaman `/siswa/jurnal/input`, `portal.css`, dan `portal.js` sehingga siswa benar-benar dapat membuka dan mengisi formulir jurnal dari kondisi offline total, lalu menyinkronkannya saat kembali online.

### 7.2 Loading State, Skeleton State, & Penanganan Error Unggah Foto
- **Kondisi Saat Ini:**
  - Belum tersedia *button loading/disabled state* saat pengiriman form berlangsung (berisiko *double-submit* pada sinyal lambat) serta belum ada *skeleton placeholder* saat pemuatan gambar beresolusi besar.
  - Validasi foto di sisi klien baru memeriksa jumlah berkas (`1–10 foto`), sedangkan ukuran berkas (`> 5 MB`) atau kegagalan jaringan saat mengunggah baru ditolak oleh server (yang pada *native form submit* memaksa siswa memilih ulang berkas foto).
- **Spesifikasi UI/UX yang Dibutuhkan:**
  1. **Button Loading & Anti-Double-Submit:** Setiap tombol pengiriman (`Masuk`, `Tanda Tangani & Setujui`, `Impor Data CSV`, dan tombol konfirmasi Modal) wajib otomatis masuk ke status `disabled` + `aria-busy="true"` dengan spinner ringkas dan label progres jelas (contoh: *"Mengunggah foto & menyimpan..."*).
  2. **Skeleton & Shimmer State:**
     - Kotak `.photo-chip` menampilkan kerangka *skeleton* beranimasi lembut selagi `FileReader` memproses pratinjau foto kamera berukuran besar.
     - Dialog *Lightbox Zoom* foto/tanda tangan menampilkan *skeleton box* proporsional sebelum citra resolusi penuh selesai diunduh dari `/media/activity-photo/...`.
  3. **Penanganan Error Unggah Berlapis Tanpa Kehilangan File:**
     - **Validasi Instan Pra-Unggah (Client-Side):** Menolak seketika berkas yang melebihi `5 MB`, total kiriman yang berpotensi melampaui batas server, atau format selain `JPG/PNG/WEBP` tepat saat dipilih, disertai pesan spesifik nama berkas yang bermasalah tanpa menghapus foto lain yang sudah valid.
     - **Pengiriman Asinkron (`XHR / Fetch`) dengan Progress Bar:** Mengirim form multi-foto melalui `XMLHttpRequest` berindikator persentase (`0% – 100%`). Apabila terjadi *timeout*, sinyal putus di tengah unggahan, atau `HTTP 413 (Payload Too Large)`, halaman **tidak boleh me-refresh/mengosongkan `<input type="file">`**; tampilkan pesan galat ramah beserta tombol **`Coba Unggah Ulang`**.

### 7.3 Ukuran Teks Minimum & Dukungan Perbesaran (*Zoom / Large Text*)
- **Kondisi Saat Ini:**
  - Tag `<meta name="viewport" content="width=device-width, initial-scale=1.0">` sudah mengizinkan *pinch-to-zoom* bebas (tidak membatasi `maximum-scale` atau `user-scalable=no`) dan sebagian besar tipografi memakai satuan relatif `rem`.
- **Spesifikasi UI/UX yang Dibutuhkan:**
  1. **Skala Ukuran Teks Minimum:**
     - Teks isi utama (*body copy*): minimal **`16px` (`1rem`)**.
     - Seluruh elemen kontrol formulir (`<input>`, `<select>`, `<textarea>`): **wajib minimal `16px` (`1rem`)** di layar mobile guna mencegah peramban iOS Safari melakukan *forced auto-zoom* mengejutkan ketika siswa mengetuk kolom isian.
     - Teks sekunder/keterangan bantu (`.small-text`, `.photo-hint`, `.char-counter`): minimal **`13px–14px` (`0.8125rem–0.875rem`)**.
     - Lencana status/notifikasi mikro (`.badge`, `.nav-notif-badge`): tidak boleh lebih kecil dari **`12px` (`0.75rem`)** dengan `font-weight: 600+`.
  2. **Ketahanan Tata Letak pada Zoom 200% & Font Sistem Besar (WCAG 1.4.4 & 1.4.10):**
     - Seluruh kontainer kartu, tombol, bilah tab status, dan *header* tidak boleh memakai tinggi tetap (`fixed height` kaku) bersama `overflow: hidden` yang memotong teks saat pengguna memperbesar ukuran huruf sistem Android/iOS atau melakukan *browser zoom* hingga **200%**.
     - Komponen baris sejajar (*toolbar*, grup tombol ekspor, *status tabs*) wajib menggunakan `flex-wrap: wrap` sehingga otomatis turun ke baris baru secara rapi tanpa memicu *horizontal scroll* dua arah pada layar lebar `320 CSS px`.

### 7.4 Alur Lupa Kata Sandi (*Forgot Password Flow*)
- **Kondisi Saat Ini:**
  - Di sisi backend dan modul Admin, fitur **Reset Kata Sandi** sudah tersedia penuh di menu `Kelola Pengguna` (`/admin/pengguna/{id}/reset-password`) karena mayoritas akun awal siswa dibuat lewat impor CSV NIS sebelum siswa mendaftarkan email aktif. Namun, pada halaman `/login` **belum ditampilkan tautan atau petunjuk apa pun** ketika pengguna lupa kata sandi.
- **Spesifikasi UI/UX yang Dibutuhkan:**
  1. **Tautan Bantuan di Halaman Login (Wajib):** Menambahkan tautan **`Lupa Kata Sandi?`** tepat di bawah kolom kata sandi atau tombol `Masuk` pada `/login`.
  2. **Dialog Panduan Pemulihan via Admin Hubin (Alur Utama Sekolah):** Mengklik `Lupa Kata Sandi?` membuka modal/panel bantuan ringkas yang menjelaskan langkah jelas:
     - Menyiapkan **Nomor Induk (NIS / NIP)** dan **Nama Lengkap**.
     - Menghubungi **Administrator / Divisi Hubin SMK PI Bandung** (atau Guru Pembimbing untuk diteruskan ke Hubin), dilengkapi tombol pintas **`Hubungi Helpdesk Hubin via WhatsApp`** (jika nomor kontak admin dikonfigurasi sekolah).
     - Pengingat keamanan agar pengguna segera mengganti kata sandi sementara di menu **Profil Saya** setelah berhasil masuk kembali.
  3. **Opsi Pemulihan Mandiri via Email (Pengembangan Lanjutan Opsional):** Bagi pengguna yang telah mengisi dan memverifikasi alamat email aktif di menu Profil, dapat disediakan tab opsional pengiriman tautan reset mandiri melalui email berbatas waktu.

### 7.5 Notifikasi Revisi Jurnal ke Siswa di Luar Lencana Aplikasi (WhatsApp & Email)
- **Kondisi Saat Ini:**
  - Pemberitahuan ketika Guru Pembimbing mengembalikan jurnal (*Perlu Revisi*) masih bersifat **100% *in-app* pasif** (lencana merah di *sidebar* `Riwayat Jurnal`, kartu metrik `Perlu Revisi` di Dashboard Siswa, dan banner kuning pada kartu jurnal). Belum ada notifikasi eksternal ke ponsel/email siswa apabila siswa sedang tidak membuka web portal.
- **Spesifikasi UI/UX yang Dibutuhkan:**
  1. **Jalur Cepat Tanpa Biaya Server (Tombol Pintas WhatsApp Guru `wa.me` Deep Link):**
     - Segera setelah Guru Pembimbing mengirim permintaan revisi (serta tersedia pada kartu jurnal berstatus *Perlu Revisi* dan halaman *Detail Siswa*), tampilkan tombol aksi opsional **`Beritahu Siswa via WhatsApp`** apabila siswa telah mencantumkan `no_telepon` di profilnya.
     - Tombol tersebut membuka WhatsApp Web / Aplikasi WhatsApp Guru dengan teks pesan terformat otomatis: nama siswa, tanggal jurnal PKL, ringkasan catatan revisi guru, dan tautan langsung menuju halaman perbaikan jurnal. Jika nomor telepon siswa belum diisi, tampilkan indikator halus *`No. WhatsApp siswa belum diisi di profil`*.
  2. **Jalur Otomatis Latar Belakang (Notifikasi Email & Pengaturan Preferensi):**
     - Apabila akun siswa memiliki alamat `email` valid, sistem mengirimkan surel pemberitahuan otomatis setiap kali status jurnal berubah menjadi **Perlu Revisi** (memuat kutipan catatan koreksi guru dan tombol tautan langsung ke portal).
     - Pada halaman **Profil Saya (`/profil`)**, tambahkan dorongan UX (*onboarding prompt / helper banner*) bagi siswa yang belum melengkapi Nomor WhatsApp dan Email agar pemberitahuan revisi dari guru pembimbing dapat diterima tepat waktu.

---

## 8. Peningkatan UI/UX, Fitur UAT, & Standar Antislop (Telah Diimplementasikan)

1. **Pop-up Validasi Langsung di Area Tombol `Pratinjau & Minta TTD Pemdis`:**
   - Notifikasi kesalahan/kekurangan isian formulir (`#client-form-error` & `#client-preview-error` berkelas `.inline-action-popup`) ditempatkan **tepat di atas tombol aksi utama** (`Pratinjau & Minta TTD Pemdis` serta `Tanda Tangani & Setujui`) dengan animasi getar halus (*shake*, otomatis berhenti bila `prefers-reduced-motion: reduce`), ikon peringatan kontras, tombol **`Lihat Kolom`** yang menggulir & memberi sorotan merah pada kolom yang belum terisi, serta tombol tutup `×` berukuran target sentuh `44x44 px`.
2. **Format Cetak: Label Eksplisit `Uraian Kegiatan:` & Mode Cetak Satuan (1 Jurnal Terpilih):**
   - Lembar cetak A4 (`/siswa/print`) maupun ekspor PDF kini mencantumkan label teks **`Uraian Kegiatan:`** secara eksplisit sejajar dengan label **`Kendala:`**.
   - Halaman cetak dilengkapi toolbar pilihan **Cetak 1 Jurnal Terbaru**, **Pilih 1 Jurnal Tertentu**, **Filter Rentang Tanggal**, atau **Rekap Semua Jurnal**, ditambah tombol pintas **`Cetak Jurnal Ini`** pada halaman Detail Jurnal sehingga siswa yang baru menginput 1 jurnal dapat mencetak tepat 1 lembar jurnal tersebut (`LEMBAR JURNAL KEGIATAN HARIAN PKL`).
3. **Disiplin Hierarki Visual, Sakelar Tema Terang/Gelap, & Aksesibilitas WCAG AA (`DESIGN.md`):**
   - Mengikuti arah desain resmi di `DESIGN.md` (`ENERGY 2 / RHYTHM 2 / MOTION 1`), kartu statistik menapak datar pada bidang dasar dan hanya memberi sorotan warna fokal (`.is-focal-warning` / `.is-focal-danger`) ketika terdapat antrean tindakan nyata (*Menunggu Validasi*, *Perlu Revisi*, atau *Siswa Belum Ada Pembimbing*).
   - Dilengkapi **Sakelar Mode Terang / Mode Gelap** (`data-theme="dark"`, tersimpan tanpa kedipan FOUC di `localStorage`), ukuran teks input minimal `1rem` (`16px`), tinggi target sentuh minimal `44 px`, `100dvh`, penutupan `Escape` + *focus trap* pada `#app-modal`, dimensi `width`/`height` pada seluruh `<img>` dan `<video>`, serta *loading state* `aria-busy="true"` pada seluruh formulir.
4. **Modul Absensi Kehadiran PKL Berbasis Koordinat Geofence & Selfie Wajah (`/siswa/absensi`):**
   - **Pendaftaran & Penguncian Titik Koordinat Tempat PKL:** Siswa mendaftarkan koordinat `Latitude` dan `Longitude` tempat PKL (melalui tombol deteksi GPS presisi tinggi atau tempel koordinat Google Maps). Setelah disimpan, titik koordinat otomatis **terkunci** untuk mencegah pemindahan titik lokasi secara sepihak (perubahan/pembukaan kunci hanya dapat dilakukan oleh Administrator Hubin pada menu *Kelola Pengguna*).
   - **Verifikasi Geofence Haversine (Masuk & Pulang):** Saat Absen Masuk maupun Absen Pulang, sistem menghitung jarak posisi GPS siswa ke titik koordinat tempat PKL baik secara langsung di layar maupun diverifikasi ulang di server (wajib berada dalam radius area PKL, default `≤ 150 meter`).
   - **Syarat Wajib Selfie Wajah Anti-Titip Absen:** Dilengkapi pratinjau **Kamera Depan Langsung (WebRTC)** dan fallback kamera selfie perangkat (`capture="user"`). Absensi ditolak apabila tidak melampirkan foto selfie wajah yang valid, dan seluruh riwayat jam hadir, jarak GPS, serta foto selfie dapat diaudit oleh Guru Pembimbing pada halaman **Detail Informasi Siswa** dengan proteksi *Anti-IDOR*.


