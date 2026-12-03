/**
 * @jest-environment jsdom
 */

'use strict';

const {
  SecurityUtils,
  StorageRepository,
  AuthService,
  JournalService
} = require('./app.js');

const VALID_PNG_SIG_1 =
  'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
const VALID_PNG_SIG_2 =
  'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mP8z8BQzwAEjDAGACfRA/2N2iL9AAAAAElFTkSuQmCC';

describe('Portal Jurnal PKL — Automated Unit & Security Test Suite', () => {
  let repo;
  let authService;
  let journalService;
  let siswaA;
  let siswaB;
  let guru;
  let admin;

  beforeEach(() => {
    window.localStorage.clear();
    window.sessionStorage.clear();

    repo = new StorageRepository(window.localStorage, 'smkpi_jurnal_pkl_v2');
    authService = new AuthService(repo, window.sessionStorage);
    journalService = new JournalService(repo);

    // Siapkan aktor dari seeder untuk pengujian layanan
    siswaA = authService.login('24251001', 'siswa123');
    authService.logout();
    siswaB = authService.login('24251002', 'siswa456');
    authService.logout();
    guru = authService.login('19850101', 'guru123');
    authService.logout();
    admin = authService.login('ADM001', 'admin123');
    authService.logout();
  });

  /* ------------------------------------------------------------------------
     1. Autentikasi: Login Valid & Penolakan Kredensial Salah
     ------------------------------------------------------------------------ */
  describe('1. Autentikasi (Siswa, Guru, Admin)', () => {
    test('berhasil login untuk Siswa, Guru, dan Admin dengan kredensial valid dan menyimpan sesi di sessionStorage', () => {
      const loggedSiswa = authService.login('24251001', 'siswa123');
      expect(loggedSiswa.id).toBe('U01');
      expect(loggedSiswa.role).toBe('SISWA');
      expect(loggedSiswa.password).toBeUndefined();
      expect(authService.getCurrentUser().id).toBe('U01');

      const loggedGuru = authService.login('19850101', 'guru123');
      expect(loggedGuru.id).toBe('U03');
      expect(loggedGuru.role).toBe('GURU');

      const loggedAdmin = authService.login('ADM001', 'admin123');
      expect(loggedAdmin.id).toBe('U04');
      expect(loggedAdmin.role).toBe('ADMIN');
    });

    test('menolak kredensial salah untuk Siswa, Guru, Admin, dan input kosong', () => {
      expect(() => authService.login('24251001', 'salah123')).toThrow(/tidak valid/i);
      expect(() => authService.login('19850101', 'wrongpass')).toThrow(/tidak valid/i);
      expect(() => authService.login('ADM001', 'bukanadmin')).toThrow(/tidak valid/i);
      expect(() => authService.login('99999999', 'siswa123')).toThrow(/tidak valid/i);
      expect(() => authService.login('', '')).toThrow(/wajib diisi/i);
    });
  });

  /* ------------------------------------------------------------------------
     2. Validasi Input Form Jurnal
     ------------------------------------------------------------------------ */
  describe('2. Validasi Jam & Panjang Uraian Kegiatan', () => {
    test('menolak jam selesai <= jam mulai', () => {
      expect(() =>
        journalService.validateJournalInput({
          tanggal: '2026-12-03',
          jamMulai: '10:00',
          jamSelesai: '10:00',
          kategori: 'Praktik Industri / PKL',
          uraian: 'Melakukan pengecekan server jaringan di ruang produksi',
          kendala: ''
        })
      ).toThrow(/lebih besar/i);

      expect(() =>
        journalService.validateJournalInput({
          tanggal: '2026-12-03',
          jamMulai: '14:00',
          jamSelesai: '09:00',
          kategori: 'Praktik Industri / PKL',
          uraian: 'Melakukan pengecekan server jaringan di ruang produksi',
          kendala: ''
        })
      ).toThrow(/lebih besar/i);
    });

    test('menolak uraian kegiatan kurang dari 10 karakter', () => {
      expect(() =>
        journalService.validateJournalInput({
          tanggal: '2026-12-03',
          jamMulai: '08:00',
          jamSelesai: '16:00',
          kategori: 'Pengembangan Sistem',
          uraian: 'Singkat',
          kendala: ''
        })
      ).toThrow(/minimal.*10 karakter/i);
    });
  });

  /* ------------------------------------------------------------------------
     3. Pengesahan Pemdis (Nama & Signature Data Wajib Valid)
     ------------------------------------------------------------------------ */
  describe('3. Validasi Tanda Tangan & Nama Pemdis', () => {
    test('menolak pembuatan jurnal tanpa signatureData valid atau pemdisName kosong', () => {
      const basePayload = {
        tanggal: '2026-12-03',
        jamMulai: '08:00',
        jamSelesai: '15:00',
        kategori: 'Pemeliharaan Perangkat',
        uraian: 'Membersihkan workstation dan memperbarui antivirus perusahaan',
        kendala: ''
      };

      expect(() =>
        journalService.createJournal(siswaA, {
          ...basePayload,
          pemdisName: 'Budi Santoso',
          signatureData: ''
        })
      ).toThrow(/tanda tangan/i);

      expect(() =>
        journalService.createJournal(siswaA, {
          ...basePayload,
          pemdisName: '   ',
          signatureData: VALID_PNG_SIG_1
        })
      ).toThrow(/pembimbing perusahaan/i);

      expect(() =>
        journalService.createJournal(siswaA, {
          ...basePayload,
          pemdisName: 'Budi Santoso',
          signatureData: 'javascript:alert(1)'
        })
      ).toThrow(/tanda tangan/i);
    });

    test('berhasil membuat jurnal dengan status Menunggu_Guru ketika pemdisName & signatureData valid', () => {
      const created = journalService.createJournal(siswaA, {
        tanggal: '2026-12-03',
        jamMulai: '08:00',
        jamSelesai: '16:00',
        kategori: 'Pemeliharaan Perangkat',
        uraian: 'Melakukan instalasi printer jaringan dan pengujian cetak dokumen',
        kendala: 'Driver perlu diunduh ulang',
        pemdisName: 'Budi Santoso',
        signatureData: VALID_PNG_SIG_1
      });

      expect(created.status).toBe('Menunggu_Guru');
      expect(created.version).toBe(1);
      expect(created.isDeleted).toBe(false);
      expect(created.pemdisName).toBe('Budi Santoso');
      expect(created.signatureData).toBe(VALID_PNG_SIG_1);
    });
  });

  /* ------------------------------------------------------------------------
     4. Penguncian Jurnal Menunggu_Guru & Disetujui_Final
     ------------------------------------------------------------------------ */
  describe('4. Penguncian Edit & Hapus oleh Siswa', () => {
    test('menolak edit dan soft-delete pada jurnal berstatus Menunggu_Guru dan Disetujui_Final', () => {
      // Dari seeder: JRN-1001 (Disetujui_Final) dan JRN-1002 (Menunggu_Guru) milik U01 (siswaA)
      const editPayload = {
        tanggal: '2026-12-02',
        jamMulai: '08:00',
        jamSelesai: '16:00',
        kategori: 'Praktik Industri / PKL',
        uraian: 'Mencoba mengubah isi jurnal yang seharusnya terkunci',
        kendala: '',
        reason: 'Ingin ubah',
        pemdisName: 'Budi Santoso',
        signatureData: VALID_PNG_SIG_2
      };

      expect(() => journalService.editJournal(siswaA, 'JRN-1002', editPayload)).toThrow(/terkunci/i);
      expect(() => journalService.softDeleteJournal(siswaA, 'JRN-1002', 'Hapus paksa')).toThrow(/terkunci/i);

      expect(() => journalService.editJournal(siswaA, 'JRN-1001', editPayload)).toThrow(/terkunci/i);
      expect(() => journalService.softDeleteJournal(siswaA, 'JRN-1001', 'Hapus paksa')).toThrow(/terkunci/i);
    });
  });

  /* ------------------------------------------------------------------------
     5. Alur Revisi Guru -> Edit Siswa -> Snapshot Revisi + Versi 2 + TTD Baru
     ------------------------------------------------------------------------ */
  describe('5. Alur Revisi & Audit Trail Snapshot', () => {
    test('Guru mengubah ke Revisi_Guru -> Siswa mengedit -> snapshot versi 1 + TTD lama tercatat, versi menjadi 2, wajib TTD baru', () => {
      // Buat jurnal baru oleh siswaA
      const original = journalService.createJournal(siswaA, {
        tanggal: '2026-12-03',
        jamMulai: '08:00',
        jamSelesai: '15:00',
        kategori: 'Pengembangan Sistem',
        uraian: 'Membuat tampilan awal form laporan harian',
        kendala: '',
        pemdisName: 'Budi Santoso',
        signatureData: VALID_PNG_SIG_1
      });

      // Guru meminta revisi
      const revised = journalService.requestRevision(
        guru,
        original.id,
        'Tambahkan detail validasi yang dibuat pada form'
      );
      expect(revised.status).toBe('Revisi_Guru');
      expect(revised.guruNote).toBe('Tambahkan detail validasi yang dibuat pada form');

      // Siswa mencoba edit tanpa TTD baru -> ditolak
      expect(() =>
        journalService.editJournal(siswaA, original.id, {
          tanggal: '2026-12-03',
          jamMulai: '08:00',
          jamSelesai: '15:30',
          kategori: 'Pengembangan Sistem',
          uraian: 'Membuat form laporan harian lengkap dengan validasi jam dan panjang karakter',
          kendala: '',
          reason: 'Menambahkan detail validasi sesuai arahan guru',
          pemdisName: 'Budi Santoso',
          signatureData: ''
        })
      ).toThrow(/tanda tangan/i);

      // Siswa mengedit dengan TTD baru yang valid
      const updated = journalService.editJournal(siswaA, original.id, {
        tanggal: '2026-12-03',
        jamMulai: '08:00',
        jamSelesai: '15:30',
        kategori: 'Pengembangan Sistem',
        uraian: 'Membuat form laporan harian lengkap dengan validasi jam dan panjang karakter',
        kendala: '',
        reason: 'Menambahkan detail validasi sesuai arahan guru',
        pemdisName: 'Budi Santoso',
        signatureData: VALID_PNG_SIG_2
      });

      expect(updated.version).toBe(2);
      expect(updated.status).toBe('Menunggu_Guru');
      expect(updated.signatureData).toBe(VALID_PNG_SIG_2);

      // Verifikasi snapshot versi lama tercatat di journal_revisions
      const revisions = journalService.getRevisions(siswaA);
      const rev = revisions.find((r) => r.journalId === original.id);
      expect(rev).toBeDefined();
      expect(rev.actionType).toBe('EDIT');
      expect(rev.versionNumber).toBe(1);
      expect(rev.snapshot.uraian).toBe('Membuat tampilan awal form laporan harian');
      expect(rev.snapshot.signatureData).toBe(VALID_PNG_SIG_1);
      expect(rev.snapshot.pemdisName).toBe('Budi Santoso');
      expect(rev.reason).toBe('Menambahkan detail validasi sesuai arahan guru');
    });
  });

  /* ------------------------------------------------------------------------
     6. Alur Soft-Delete (Zero Permanent Delete)
     ------------------------------------------------------------------------ */
  describe('6. Alur Soft-Delete & Visibilitas Per Peran', () => {
    test('soft-delete menandai isDeleted=true, hilang dari query Guru, namun tampil di Riwayat Siswa pemilik dan Admin', () => {
      // JRN-1003 dari seeder milik U02 (siswaB) berstatus Revisi_Guru
      const deleted = journalService.softDeleteJournal(
        siswaB,
        'JRN-1003',
        'Salah input tanggal kegiatan'
      );

      expect(deleted.isDeleted).toBe(true);
      expect(deleted.deletedReason).toBe('Salah input tanggal kegiatan');
      expect(deleted.deletedAt).toBeTruthy();

      // Data masih ada di storage utama (Zero Permanent Delete)
      const rawJournal = repo.getJournalById('JRN-1003');
      expect(rawJournal).not.toBeNull();
      expect(rawJournal.isDeleted).toBe(true);

      // Tidak muncul di query aktif Guru maupun Siswa
      const guruActive = journalService.getActiveJournals(guru);
      expect(guruActive.some((j) => j.id === 'JRN-1003')).toBe(false);

      const siswaBActive = journalService.getActiveJournals(siswaB);
      expect(siswaBActive.some((j) => j.id === 'JRN-1003')).toBe(false);

      // Muncul di query arsip terhapus & log revisi milik Siswa B dan Admin
      const siswaBDeleted = journalService.getDeletedJournals(siswaB);
      expect(siswaBDeleted.some((j) => j.id === 'JRN-1003')).toBe(true);

      const siswaBRevs = journalService.getRevisions(siswaB);
      expect(
        siswaBRevs.some((r) => r.journalId === 'JRN-1003' && r.actionType === 'SOFT_DELETE')
      ).toBe(true);

      const adminDeleted = journalService.getDeletedJournals(admin);
      expect(adminDeleted.some((j) => j.id === 'JRN-1003')).toBe(true);
    });
  });

  /* ------------------------------------------------------------------------
     7. Isolasi Akses (Anti-IDOR & RBAC Audit)
     ------------------------------------------------------------------------ */
  describe('7. Isolasi Akses (Anti-IDOR & Pembatasan Guru)', () => {
    test('Siswa B tidak dapat melihat riwayat revisi maupun arsip terhapus milik Siswa A', () => {
      // Buat revisi & soft-delete pada jurnal milik Siswa A
      const j = journalService.createJournal(siswaA, {
        tanggal: '2026-12-03',
        jamMulai: '08:00',
        jamSelesai: '14:00',
        kategori: 'Administrasi & Dokumentasi',
        uraian: 'Menyusun arsip dokumentasi perangkat keras departemen IT',
        kendala: '',
        pemdisName: 'Budi Santoso',
        signatureData: VALID_PNG_SIG_1
      });
      journalService.requestRevision(guru, j.id, 'Perlu perbaikan');
      journalService.softDeleteJournal(siswaA, j.id, 'Duplikat entri');

      // Siswa B memanggil query tanpa targetUserId -> tidak boleh mengandung data Siswa A
      const siswaBRevs = journalService.getRevisions(siswaB);
      expect(siswaBRevs.some((r) => r.userId === siswaA.id)).toBe(false);

      const siswaBDeleted = journalService.getDeletedJournals(siswaB);
      expect(siswaBDeleted.some((item) => item.userId === siswaA.id)).toBe(false);

      // Siswa B mencoba mengakses eksplisit targetUserId milik Siswa A -> ditolak (Anti-IDOR)
      expect(() => journalService.getRevisions(siswaB, siswaA.id)).toThrow(/akses ditolak/i);
      expect(() => journalService.getDeletedJournals(siswaB, siswaA.id)).toThrow(/akses ditolak/i);
      expect(() => journalService.getActiveJournals(siswaB, { userId: siswaA.id })).toThrow(
        /akses ditolak/i
      );
    });

    test('Guru tidak dapat memanggil fungsi audit arsip terhapus maupun log riwayat revisi', () => {
      expect(() => journalService.getDeletedJournals(guru)).toThrow(/akses ditolak/i);
      expect(() => journalService.getRevisions(guru)).toThrow(/akses ditolak/i);
    });
  });

  /* ------------------------------------------------------------------------
     8. Sanitasi XSS pada Input Uraian Kegiatan
     ------------------------------------------------------------------------ */
  describe('8. Sanitasi XSS (SecurityUtils.escapeHtml)', () => {
    test('mengamankan payload XSS <script> dan atribut berbahaya sebelum dirender ke DOM', () => {
      const maliciousUraian =
        '<script>window.__xss=1</script><img src=x onerror="alert(1)"> & "uji" \'aman\'';
      const escaped = SecurityUtils.escapeHtml(maliciousUraian);

      expect(escaped).not.toContain('<script>');
      expect(escaped).not.toContain('<img');
      expect(escaped).toContain('&lt;script&gt;');
      expect(escaped).toContain('&quot;uji&quot;');
      expect(escaped).toContain('&#39;aman&#39;');

      // Pastikan ketika dirender ke DOM tidak mengeksekusi script maupun membuat elemen <img>
      const container = document.createElement('div');
      container.innerHTML = `<p>${escaped}</p>`;
      expect(container.querySelector('script')).toBeNull();
      expect(container.querySelector('img')).toBeNull();
      expect(container.textContent).toBe(maliciousUraian);
    });
  });
});
