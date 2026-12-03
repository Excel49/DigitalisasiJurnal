'use strict';

/**
 * Portal Jurnal PKL — SMK Prakarya Internasional Bandung
 * Arsitektur Modular Berbasis Prinsip SOLID (Pure Vanilla JS ES6+)
 */

/* ==========================================================================
   1. SecurityUtils — Sanitasi XSS & Validasi Data Aman
   ========================================================================== */
class SecurityUtils {
  /**
   * Mengonversi karakter HTML berbahaya menjadi entitas aman untuk mencegah XSS.
   * @param {*} value
   * @returns {string}
   */
  static escapeHtml(value) {
    if (value === null || value === undefined) {
      return '';
    }
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;')
      .replace(/`/g, '&#96;');
  }

  /**
   * Menormalkan input teks bebas.
   * @param {*} value
   * @returns {string}
   */
  static normalizeText(value) {
    if (value === null || value === undefined) {
      return '';
    }
    return String(value).trim();
  }

  /**
   * Memvalidasi bahwa data tanda tangan adalah Data URL gambar Base64 yang aman dan tidak kosong.
   * @param {*} dataUrl
   * @returns {boolean}
   */
  static isValidSignatureData(dataUrl) {
    if (typeof dataUrl !== 'string') {
      return false;
    }
    const trimmed = dataUrl.trim();
    const isPng = /^data:image\/png;base64,[A-Za-z0-9+/=]{30,}$/.test(trimmed);
    const isSvg = /^data:image\/svg\+xml;base64,[A-Za-z0-9+/=]{30,}$/.test(trimmed);
    return isPng || isSvg;
  }
}

/* ==========================================================================
   2. StorageRepository — Persistensi localStorage & Seeder Awal (Diam-diam)
   ========================================================================== */
class StorageRepository {
  /**
   * @param {Storage} [storage]
   * @param {string} [storageKey]
   */
  constructor(storage = null, storageKey = 'smkpi_jurnal_pkl_v2') {
    this.storage = storage || (typeof window !== 'undefined' ? window.localStorage : null);
    this.storageKey = storageKey;
    this._ensureSeeded();
  }

  /**
   * Membuat gambar TTD SVG Base64 ringan untuk data seeder awal.
   * @param {string} label
   * @param {string} pathData
   * @returns {string}
   */
  static _createSeedSignature(label, pathData) {
    const svg = [
      '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="180" viewBox="0 0 400 180">',
      '<rect width="400" height="180" fill="#ffffff"/>',
      `<path d="${pathData}" fill="none" stroke="#0f172a" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>`,
      `<text x="200" y="162" text-anchor="middle" font-family="sans-serif" font-size="11" fill="#64748b">${label}</text>`,
      '</svg>'
    ].join('');

    if (typeof btoa === 'function') {
      return `data:image/svg+xml;base64,${btoa(unescape(encodeURIComponent(svg)))}`;
    }
    return `data:image/svg+xml;base64,${Buffer.from(svg, 'utf8').toString('base64')}`;
  }

  _buildInitialSeed() {
    const sigPemdis1 = StorageRepository._createSeedSignature(
      'TTD Digital — Budi Santoso',
      'M48 118 C72 52, 98 48, 108 108 C118 140, 146 64, 174 88 C196 108, 224 62, 256 96 C282 122, 314 78, 344 92'
    );
    const sigPemdis2 = StorageRepository._createSeedSignature(
      'TTD Digital — Dedi Kurniawan',
      'M56 104 C84 44, 122 132, 152 72 C178 46, 206 126, 238 82 C264 56, 304 114, 342 84'
    );

    return {
      users: [
        {
          id: 'U01',
          nomorInduk: '24251001',
          password: 'siswa123',
          nama: 'Rizky Pratama Putra',
          role: 'SISWA',
          kelas: 'XI TKJ 1',
          perusahaan: 'PT Sarana Pactindo Bandung'
        },
        {
          id: 'U02',
          nomorInduk: '24251002',
          password: 'siswa456',
          nama: 'Siti Nabila Putri',
          role: 'SISWA',
          kelas: 'XI RPL 1',
          perusahaan: 'PT Telkom Akses Bandung'
        },
        {
          id: 'U03',
          nomorInduk: '19850101',
          password: 'guru123',
          nama: 'Hendra Wijaya, S.Kom.',
          role: 'GURU',
          kelas: 'Pembimbing PKL',
          perusahaan: 'SMK Prakarya Internasional Bandung'
        },
        {
          id: 'U04',
          nomorInduk: 'ADM001',
          password: 'admin123',
          nama: 'Admin Jurnal SMK PI',
          role: 'ADMIN',
          kelas: 'Administrator Sistem',
          perusahaan: 'SMK Prakarya Internasional Bandung'
        }
      ],
      journals: [
        {
          id: 'JRN-1001',
          userId: 'U01',
          nomorInduk: '24251001',
          namaSiswa: 'Rizky Pratama Putra',
          kelas: 'XI TKJ 1',
          perusahaan: 'PT Sarana Pactindo Bandung',
          tanggal: '2026-12-01',
          jamMulai: '08:00',
          jamSelesai: '16:00',
          kategori: 'Pemeliharaan Perangkat',
          uraian: 'Melakukan pengecekan rutin perangkat switch jaringan lantai 2, crimping ulang 6 kabel UTP Cat6, serta pengujian konektivitas LAN di ruang operasional.',
          kendala: 'Satu port pada patch panel nomor 14 mengalami interferensi dan dipindahkan ke port cadangan.',
          status: 'Disetujui_Final',
          pemdisName: 'Budi Santoso',
          signatureData: sigPemdis1,
          signedAt: '2026-12-01T16:10:00.000Z',
          guruNote: 'Dokumentasi pekerjaan sangat jelas dan rapi.',
          guruApprovedBy: 'Hendra Wijaya, S.Kom.',
          guruApprovedAt: '2026-12-01T18:20:00.000Z',
          version: 1,
          isDeleted: false,
          deletedAt: null,
          deletedReason: null,
          createdAt: '2026-12-01T16:10:00.000Z',
          updatedAt: '2026-12-01T18:20:00.000Z'
        },
        {
          id: 'JRN-1002',
          userId: 'U01',
          nomorInduk: '24251001',
          namaSiswa: 'Rizky Pratama Putra',
          kelas: 'XI TKJ 1',
          perusahaan: 'PT Sarana Pactindo Bandung',
          tanggal: '2026-12-02',
          jamMulai: '08:30',
          jamSelesai: '15:30',
          kategori: 'Praktik Industri / PKL',
          uraian: 'Membantu instalasi sistem operasi Linux Server pada unit staging dan mencatat inventaris alamat IP statis perangkat kantor.',
          kendala: '',
          status: 'Menunggu_Guru',
          pemdisName: 'Budi Santoso',
          signatureData: sigPemdis1,
          signedAt: '2026-12-02T15:40:00.000Z',
          guruNote: '',
          guruApprovedBy: null,
          guruApprovedAt: null,
          version: 1,
          isDeleted: false,
          deletedAt: null,
          deletedReason: null,
          createdAt: '2026-12-02T15:40:00.000Z',
          updatedAt: '2026-12-02T15:40:00.000Z'
        },
        {
          id: 'JRN-1003',
          userId: 'U02',
          nomorInduk: '24251002',
          namaSiswa: 'Siti Nabila Putri',
          kelas: 'XI RPL 1',
          perusahaan: 'PT Telkom Akses Bandung',
          tanggal: '2026-12-02',
          jamMulai: '08:00',
          jamSelesai: '16:00',
          kategori: 'Pengembangan Sistem',
          uraian: 'Melakukan konfigurasi database lokal untuk modul pelaporan gangguan jaringan.',
          kendala: 'Sempat terjadi konflik port pada layanan database lokal.',
          status: 'Revisi_Guru',
          pemdisName: 'Dedi Kurniawan',
          signatureData: sigPemdis2,
          signedAt: '2026-12-02T16:05:00.000Z',
          guruNote: 'Mohon perjelas langkah konfigurasi yang dilakukan',
          guruApprovedBy: null,
          guruApprovedAt: null,
          version: 1,
          isDeleted: false,
          deletedAt: null,
          deletedReason: null,
          createdAt: '2026-12-02T16:05:00.000Z',
          updatedAt: '2026-12-02T19:00:00.000Z'
        }
      ],
      journal_revisions: []
    };
  }

  _clone(data) {
    return JSON.parse(JSON.stringify(data));
  }

  _ensureSeeded() {
    if (!this.storage) {
      return;
    }
    const raw = this.storage.getItem(this.storageKey);
    if (!raw) {
      this.saveState(this._buildInitialSeed());
      return;
    }
    try {
      const parsed = JSON.parse(raw);
      if (
        !parsed ||
        !Array.isArray(parsed.users) ||
        !Array.isArray(parsed.journals) ||
        !Array.isArray(parsed.journal_revisions)
      ) {
        this.saveState(this._buildInitialSeed());
      }
    } catch (_err) {
      this.saveState(this._buildInitialSeed());
    }
  }

  getState() {
    const raw = this.storage.getItem(this.storageKey);
    if (!raw) {
      const seed = this._buildInitialSeed();
      this.saveState(seed);
      return this._clone(seed);
    }
    return JSON.parse(raw);
  }

  saveState(state) {
    this.storage.setItem(this.storageKey, JSON.stringify(state));
  }

  getUsers() {
    return this._clone(this.getState().users);
  }

  findUserByNomorInduk(nomorInduk) {
    const target = SecurityUtils.normalizeText(nomorInduk).toUpperCase();
    const user = this.getState().users.find(
      (u) => String(u.nomorInduk).toUpperCase() === target
    );
    return user ? this._clone(user) : null;
  }

  findUserById(userId) {
    const user = this.getState().users.find((u) => u.id === userId);
    return user ? this._clone(user) : null;
  }

  getAllJournals() {
    return this._clone(this.getState().journals);
  }

  getJournalById(journalId) {
    const journal = this.getState().journals.find((j) => j.id === journalId);
    return journal ? this._clone(journal) : null;
  }

  insertJournal(journal) {
    const state = this.getState();
    state.journals.unshift(this._clone(journal));
    this.saveState(state);
    return this._clone(journal);
  }

  updateJournal(updatedJournal) {
    const state = this.getState();
    const idx = state.journals.findIndex((j) => j.id === updatedJournal.id);
    if (idx === -1) {
      throw new Error('Data jurnal tidak ditemukan.');
    }
    state.journals[idx] = this._clone(updatedJournal);
    this.saveState(state);
    return this._clone(updatedJournal);
  }

  getAllRevisions() {
    return this._clone(this.getState().journal_revisions);
  }

  insertRevision(revision) {
    const state = this.getState();
    state.journal_revisions.unshift(this._clone(revision));
    this.saveState(state);
    return this._clone(revision);
  }
}

/* ==========================================================================
   3. AuthService — Autentikasi & Manajemen Sesi (sessionStorage)
   ========================================================================== */
class AuthService {
  /**
   * @param {StorageRepository} storageRepo
   * @param {Storage} [sessionStore]
   */
  constructor(storageRepo, sessionStore = null) {
    this.storageRepo = storageRepo;
    this.sessionStore = sessionStore || (typeof window !== 'undefined' ? window.sessionStorage : null);
    this.sessionKey = 'smkpi_jurnal_session_v2';
  }

  /**
   * @param {string} nomorInduk
   * @param {string} password
   * @returns {Object} Public user object tanpa password
   */
  login(nomorInduk, password) {
    const cleanId = SecurityUtils.normalizeText(nomorInduk);
    const cleanPass = String(password || '');

    if (!cleanId || !cleanPass) {
      throw new Error('Nomor Siswa / NIP / ID Admin dan Kata Sandi wajib diisi.');
    }

    const user = this.storageRepo.findUserByNomorInduk(cleanId);
    if (!user || user.password !== cleanPass) {
      throw new Error('Nomor induk atau kata sandi tidak valid.');
    }

    const safeUser = {
      id: user.id,
      nomorInduk: user.nomorInduk,
      nama: user.nama,
      role: user.role,
      kelas: user.kelas,
      perusahaan: user.perusahaan
    };

    if (this.sessionStore) {
      this.sessionStore.setItem(this.sessionKey, JSON.stringify(safeUser));
    }
    return safeUser;
  }

  logout() {
    if (this.sessionStore) {
      this.sessionStore.removeItem(this.sessionKey);
    }
  }

  getCurrentUser() {
    if (!this.sessionStore) {
      return null;
    }
    const raw = this.sessionStore.getItem(this.sessionKey);
    if (!raw) {
      return null;
    }
    try {
      const parsed = JSON.parse(raw);
      const exists = this.storageRepo.findUserById(parsed.id);
      if (!exists) {
        this.logout();
        return null;
      }
      return {
        id: exists.id,
        nomorInduk: exists.nomorInduk,
        nama: exists.nama,
        role: exists.role,
        kelas: exists.kelas,
        perusahaan: exists.perusahaan
      };
    } catch (_err) {
      this.logout();
      return null;
    }
  }

  saveDraft(userId, draftData) {
    if (!this.sessionStore || !userId) return;
    this.sessionStore.setItem(`smkpi_draft_${userId}`, JSON.stringify(draftData));
  }

  loadDraft(userId) {
    if (!this.sessionStore || !userId) return null;
    const raw = this.sessionStore.getItem(`smkpi_draft_${userId}`);
    if (!raw) return null;
    try {
      return JSON.parse(raw);
    } catch (_err) {
      return null;
    }
  }

  clearDraft(userId) {
    if (!this.sessionStore || !userId) return;
    this.sessionStore.removeItem(`smkpi_draft_${userId}`);
  }
}

/* ==========================================================================
   4. JournalService — Logika Bisnis Jurnal, Audit Trail, & RBAC Anti-IDOR
   ========================================================================== */
class JournalService {
  /**
   * @param {StorageRepository} storageRepo
   */
  constructor(storageRepo) {
    this.storageRepo = storageRepo;
    this.allowedCategories = [
      'Praktik Industri / PKL',
      'Pemeliharaan Perangkat',
      'Pengembangan Sistem',
      'Administrasi & Dokumentasi'
    ];
  }

  _requireActor(actor) {
    if (!actor || !actor.id || !actor.role) {
      throw new Error('Sesi pengguna tidak valid. Silakan masuk kembali.');
    }
  }

  _timeToMinutes(timeStr) {
    const match = /^(\d{2}):(\d{2})$/.exec(String(timeStr || '').trim());
    if (!match) {
      return null;
    }
    const hours = Number(match[1]);
    const minutes = Number(match[2]);
    if (hours < 0 || hours > 23 || minutes < 0 || minutes > 59) {
      return null;
    }
    return hours * 60 + minutes;
  }

  _generateId(prefix) {
    const rand = Math.floor(1000 + Math.random() * 9000);
    return `${prefix}-${Date.now()}-${rand}`;
  }

  /**
   * Validasi isian form jurnal harian sebelum pratinjau / penyimpanan.
   * @param {Object} input
   */
  validateJournalInput(input) {
    const tanggal = SecurityUtils.normalizeText(input.tanggal);
    const jamMulai = SecurityUtils.normalizeText(input.jamMulai);
    const jamSelesai = SecurityUtils.normalizeText(input.jamSelesai);
    const kategori = SecurityUtils.normalizeText(input.kategori);
    const uraian = SecurityUtils.normalizeText(input.uraian);
    const kendala = SecurityUtils.normalizeText(input.kendala);

    if (!tanggal) {
      throw new Error('Tanggal kegiatan wajib diisi.');
    }
    if (!this.allowedCategories.includes(kategori)) {
      throw new Error('Kategori kegiatan tidak valid.');
    }

    const startMin = this._timeToMinutes(jamMulai);
    const endMin = this._timeToMinutes(jamSelesai);
    if (startMin === null || endMin === null) {
      throw new Error('Format jam mulai dan jam selesai tidak valid.');
    }
    if (endMin <= startMin) {
      throw new Error('Jam selesai harus lebih besar dari jam mulai.');
    }

    if (uraian.length < 10) {
      throw new Error('Uraian kegiatan minimal terdiri dari 10 karakter.');
    }

    return {
      tanggal,
      jamMulai,
      jamSelesai,
      kategori,
      uraian,
      kendala
    };
  }

  _validatePemdisApproval(pemdisName, signatureData) {
    const cleanPemdis = SecurityUtils.normalizeText(pemdisName);
    if (cleanPemdis.length < 2) {
      throw new Error('Nama Pembimbing Perusahaan (Pemdis) wajib diisi.');
    }
    if (!SecurityUtils.isValidSignatureData(signatureData)) {
      throw new Error('Tanda tangan digital Pemdis wajib diisi sebelum menyetujui.');
    }
    return {
      pemdisName: cleanPemdis,
      signatureData: signatureData.trim()
    };
  }

  /**
   * Membuat jurnal baru yang telah ditandatangani oleh Pemdis.
   * @param {Object} actor
   * @param {Object} payload
   */
  createJournal(actor, payload) {
    this._requireActor(actor);
    if (actor.role !== 'SISWA') {
      throw new Error('Hanya siswa yang dapat membuat jurnal kegiatan harian.');
    }

    const validInput = this.validateJournalInput(payload);
    const validApproval = this._validatePemdisApproval(payload.pemdisName, payload.signatureData);
    const now = new Date().toISOString();

    const journal = {
      id: this._generateId('JRN'),
      userId: actor.id,
      nomorInduk: actor.nomorInduk,
      namaSiswa: actor.nama,
      kelas: actor.kelas,
      perusahaan: actor.perusahaan,
      tanggal: validInput.tanggal,
      jamMulai: validInput.jamMulai,
      jamSelesai: validInput.jamSelesai,
      kategori: validInput.kategori,
      uraian: validInput.uraian,
      kendala: validInput.kendala,
      status: 'Menunggu_Guru',
      pemdisName: validApproval.pemdisName,
      signatureData: validApproval.signatureData,
      signedAt: now,
      guruNote: '',
      guruApprovedBy: null,
      guruApprovedAt: null,
      version: 1,
      isDeleted: false,
      deletedAt: null,
      deletedReason: null,
      createdAt: now,
      updatedAt: now
    };

    return this.storageRepo.insertJournal(journal);
  }

  /**
   * Mengedit jurnal berstatus Revisi_Guru, merekam snapshot lama ke journal_revisions,
   * menaikkan versi, dan menyimpan tanda tangan Pemdis baru.
   * @param {Object} actor
   * @param {string} journalId
   * @param {Object} payload
   */
  editJournal(actor, journalId, payload) {
    this._requireActor(actor);
    if (actor.role !== 'SISWA') {
      throw new Error('Hanya siswa pemilik jurnal yang dapat mengedit jurnal.');
    }

    const existing = this.storageRepo.getJournalById(journalId);
    if (!existing || existing.isDeleted) {
      throw new Error('Jurnal tidak ditemukan atau sudah dihapus.');
    }
    if (existing.userId !== actor.id) {
      throw new Error('Akses ditolak: Anda tidak berhak mengubah jurnal milik siswa lain.');
    }
    if (existing.status !== 'Revisi_Guru') {
      throw new Error('Jurnal terkunci. Hanya jurnal berstatus Revisi Guru yang dapat diedit.');
    }

    const validInput = this.validateJournalInput(payload);
    const cleanReason = SecurityUtils.normalizeText(payload.reason);
    if (!cleanReason) {
      throw new Error('Alasan perbaikan wajib diisi saat mengedit jurnal.');
    }
    const validApproval = this._validatePemdisApproval(payload.pemdisName, payload.signatureData);
    const now = new Date().toISOString();

    // Rekam snapshot penuh versi sebelumnya (termasuk TTD Pemdis lama)
    const revisionRecord = {
      revisionId: this._generateId('REV'),
      journalId: existing.id,
      userId: existing.userId,
      namaSiswa: existing.namaSiswa,
      nomorInduk: existing.nomorInduk,
      versionNumber: existing.version,
      actionType: 'EDIT',
      snapshot: {
        tanggal: existing.tanggal,
        jamMulai: existing.jamMulai,
        jamSelesai: existing.jamSelesai,
        kategori: existing.kategori,
        uraian: existing.uraian,
        kendala: existing.kendala,
        pemdisName: existing.pemdisName,
        signatureData: existing.signatureData,
        status: existing.status
      },
      reason: cleanReason,
      changedAt: now
    };
    this.storageRepo.insertRevision(revisionRecord);

    // Perbarui jurnal dengan versi baru & TTD ulang Pemdis
    const updated = {
      ...existing,
      tanggal: validInput.tanggal,
      jamMulai: validInput.jamMulai,
      jamSelesai: validInput.jamSelesai,
      kategori: validInput.kategori,
      uraian: validInput.uraian,
      kendala: validInput.kendala,
      status: 'Menunggu_Guru',
      pemdisName: validApproval.pemdisName,
      signatureData: validApproval.signatureData,
      signedAt: now,
      guruNote: '',
      guruApprovedBy: null,
      guruApprovedAt: null,
      version: existing.version + 1,
      updatedAt: now
    };

    return this.storageRepo.updateJournal(updated);
  }

  /**
   * Soft-delete jurnal berstatus Revisi_Guru (Zero Permanent Delete).
   * @param {Object} actor
   * @param {string} journalId
   * @param {string} reason
   */
  softDeleteJournal(actor, journalId, reason) {
    this._requireActor(actor);
    if (actor.role !== 'SISWA') {
      throw new Error('Hanya siswa pemilik jurnal yang dapat menghapus jurnal.');
    }

    const existing = this.storageRepo.getJournalById(journalId);
    if (!existing || existing.isDeleted) {
      throw new Error('Jurnal tidak ditemukan atau sudah dihapus.');
    }
    if (existing.userId !== actor.id) {
      throw new Error('Akses ditolak: Anda tidak berhak menghapus jurnal milik siswa lain.');
    }
    if (existing.status !== 'Revisi_Guru') {
      throw new Error('Jurnal terkunci. Hanya jurnal berstatus Revisi Guru yang dapat dihapus.');
    }

    const cleanReason = SecurityUtils.normalizeText(reason);
    if (!cleanReason) {
      throw new Error('Alasan penghapusan wajib diisi.');
    }

    const now = new Date().toISOString();

    const revisionRecord = {
      revisionId: this._generateId('REV'),
      journalId: existing.id,
      userId: existing.userId,
      namaSiswa: existing.namaSiswa,
      nomorInduk: existing.nomorInduk,
      versionNumber: existing.version,
      actionType: 'SOFT_DELETE',
      snapshot: {
        tanggal: existing.tanggal,
        jamMulai: existing.jamMulai,
        jamSelesai: existing.jamSelesai,
        kategori: existing.kategori,
        uraian: existing.uraian,
        kendala: existing.kendala,
        pemdisName: existing.pemdisName,
        signatureData: existing.signatureData,
        status: existing.status
      },
      reason: cleanReason,
      changedAt: now
    };
    this.storageRepo.insertRevision(revisionRecord);

    const updated = {
      ...existing,
      isDeleted: true,
      deletedAt: now,
      deletedReason: cleanReason,
      updatedAt: now
    };

    return this.storageRepo.updateJournal(updated);
  }

  /**
   * Persetujuan final oleh Guru Pembimbing.
   * @param {Object} actor
   * @param {string} journalId
   * @param {string} [guruNote]
   */
  approveJournal(actor, journalId, guruNote = '') {
    this._requireActor(actor);
    if (actor.role !== 'GURU') {
      throw new Error('Hanya Guru Pembimbing yang dapat menyetujui jurnal.');
    }

    const existing = this.storageRepo.getJournalById(journalId);
    if (!existing || existing.isDeleted) {
      throw new Error('Jurnal aktif tidak ditemukan.');
    }
    if (existing.status !== 'Menunggu_Guru') {
      throw new Error('Hanya jurnal berstatus Menunggu Guru yang dapat disetujui.');
    }

    const now = new Date().toISOString();
    const updated = {
      ...existing,
      status: 'Disetujui_Final',
      guruNote: SecurityUtils.normalizeText(guruNote),
      guruApprovedBy: actor.nama,
      guruApprovedAt: now,
      updatedAt: now
    };

    return this.storageRepo.updateJournal(updated);
  }

  /**
   * Permintaan revisi oleh Guru Pembimbing.
   * @param {Object} actor
   * @param {string} journalId
   * @param {string} guruNote
   */
  requestRevision(actor, journalId, guruNote) {
    this._requireActor(actor);
    if (actor.role !== 'GURU') {
      throw new Error('Hanya Guru Pembimbing yang dapat meminta revisi jurnal.');
    }

    const existing = this.storageRepo.getJournalById(journalId);
    if (!existing || existing.isDeleted) {
      throw new Error('Jurnal aktif tidak ditemukan.');
    }
    if (existing.status !== 'Menunggu_Guru') {
      throw new Error('Hanya jurnal berstatus Menunggu Guru yang dapat diminta revisi.');
    }

    const cleanNote = SecurityUtils.normalizeText(guruNote);
    if (!cleanNote) {
      throw new Error('Alasan / catatan revisi wajib diisi oleh Guru Pembimbing.');
    }

    const now = new Date().toISOString();
    const updated = {
      ...existing,
      status: 'Revisi_Guru',
      guruNote: cleanNote,
      guruApprovedBy: null,
      guruApprovedAt: null,
      updatedAt: now
    };

    return this.storageRepo.updateJournal(updated);
  }

  /**
   * Mengambil daftar jurnal aktif sesuai peran & filter.
   * @param {Object} actor
   * @param {Object} [filters]
   */
  getActiveJournals(actor, filters = {}) {
    this._requireActor(actor);
    let list = this.storageRepo.getAllJournals().filter((j) => !j.isDeleted);

    if (actor.role === 'SISWA') {
      if (filters.userId && filters.userId !== actor.id) {
        throw new Error('Akses ditolak: Siswa tidak dapat mengakses jurnal milik siswa lain.');
      }
      list = list.filter((j) => j.userId === actor.id);
    } else if (filters.userId && filters.userId !== 'ALL') {
      list = list.filter((j) => j.userId === filters.userId);
    }

    if (filters.status && filters.status !== 'ALL') {
      list = list.filter((j) => j.status === filters.status);
    }

    if (filters.search) {
      const q = SecurityUtils.normalizeText(filters.search).toLowerCase();
      if (q) {
        list = list.filter(
          (j) =>
            j.namaSiswa.toLowerCase().includes(q) ||
            j.nomorInduk.toLowerCase().includes(q) ||
            j.uraian.toLowerCase().includes(q) ||
            j.kategori.toLowerCase().includes(q) ||
            j.perusahaan.toLowerCase().includes(q)
        );
      }
    }

    return list.sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
  }

  /**
   * Mengambil log riwayat revisi dengan proteksi RBAC & Anti-IDOR.
   * @param {Object} actor
   * @param {string|null} [targetUserId]
   */
  getRevisions(actor, targetUserId = null) {
    this._requireActor(actor);

    if (actor.role === 'GURU') {
      throw new Error('Akses ditolak: Guru tidak memiliki izin mengakses log riwayat revisi.');
    }

    const allRevisions = this.storageRepo.getAllRevisions();

    if (actor.role === 'SISWA') {
      if (targetUserId && targetUserId !== actor.id) {
        throw new Error('Akses ditolak: Siswa tidak dapat melihat riwayat revisi milik siswa lain.');
      }
      return allRevisions
        .filter((r) => r.userId === actor.id)
        .sort((a, b) => new Date(b.changedAt) - new Date(a.changedAt));
    }

    // ADMIN
    let result = allRevisions;
    if (targetUserId && targetUserId !== 'ALL') {
      result = result.filter((r) => r.userId === targetUserId);
    }
    return result.sort((a, b) => new Date(b.changedAt) - new Date(a.changedAt));
  }

  /**
   * Mengambil arsip jurnal terhapus (soft-delete) dengan proteksi RBAC & Anti-IDOR.
   * @param {Object} actor
   * @param {string|null} [targetUserId]
   */
  getDeletedJournals(actor, targetUserId = null) {
    this._requireActor(actor);

    if (actor.role === 'GURU') {
      throw new Error('Akses ditolak: Guru tidak memiliki izin mengakses arsip jurnal terhapus.');
    }

    const allDeleted = this.storageRepo.getAllJournals().filter((j) => j.isDeleted === true);

    if (actor.role === 'SISWA') {
      if (targetUserId && targetUserId !== actor.id) {
        throw new Error('Akses ditolak: Siswa tidak dapat melihat arsip terhapus milik siswa lain.');
      }
      return allDeleted
        .filter((j) => j.userId === actor.id)
        .sort((a, b) => new Date(b.deletedAt) - new Date(a.deletedAt));
    }

    // ADMIN
    let result = allDeleted;
    if (targetUserId && targetUserId !== 'ALL') {
      result = result.filter((j) => j.userId === targetUserId);
    }
    return result.sort((a, b) => new Date(b.deletedAt) - new Date(a.deletedAt));
  }
}

/* ==========================================================================
   5. SignaturePadController — Kanvas TTD Digital (Pointer Events, 400x180)
   ========================================================================== */
class SignaturePadController {
  /**
   * @param {HTMLCanvasElement} canvas
   * @param {Function} [onChange]
   */
  constructor(canvas, onChange = null) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');
    this.onChange = onChange;

    // Kunci resolusi internal 400 x 180 px agar Base64 PNG ringan (< 15 KB)
    this.canvas.width = 400;
    this.canvas.height = 180;

    this.isDrawing = false;
    this.activePointerId = null;
    this.strokeCount = 0;

    this._configureContext();
    this._bindEvents();
  }

  _configureContext() {
    this.ctx.fillStyle = '#ffffff';
    this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
    this.ctx.strokeStyle = '#0f172a';
    this.ctx.lineWidth = 2.4;
    this.ctx.lineCap = 'round';
    this.ctx.lineJoin = 'round';
  }

  _getCanvasPoint(event) {
    const rect = this.canvas.getBoundingClientRect();
    const scaleX = rect.width ? this.canvas.width / rect.width : 1;
    const scaleY = rect.height ? this.canvas.height / rect.height : 1;
    return {
      x: (event.clientX - rect.left) * scaleX,
      y: (event.clientY - rect.top) * scaleY
    };
  }

  _bindEvents() {
    this.canvas.addEventListener('pointerdown', (e) => {
      e.preventDefault();
      if (this.isDrawing) return;
      this.isDrawing = true;
      this.activePointerId = e.pointerId;
      if (typeof this.canvas.setPointerCapture === 'function') {
        try {
          this.canvas.setPointerCapture(e.pointerId);
        } catch (_err) {
          // Abaikan jika browser/environment tidak mendukung capture sintetis
        }
      }
      const pt = this._getCanvasPoint(e);
      this.ctx.beginPath();
      this.ctx.moveTo(pt.x, pt.y);
    });

    this.canvas.addEventListener('pointermove', (e) => {
      if (!this.isDrawing || e.pointerId !== this.activePointerId) return;
      e.preventDefault();
      const pt = this._getCanvasPoint(e);
      this.ctx.lineTo(pt.x, pt.y);
      this.ctx.stroke();
      this.strokeCount += 1;
      if (this.onChange) {
        this.onChange(this.hasSignature());
      }
    });

    const endStroke = (e) => {
      if (!this.isDrawing || e.pointerId !== this.activePointerId) return;
      this.isDrawing = false;
      this.activePointerId = null;
      this.ctx.closePath();
      if (typeof this.canvas.releasePointerCapture === 'function') {
        try {
          this.canvas.releasePointerCapture(e.pointerId);
        } catch (_err) {
          // Abaikan
        }
      }
    };

    this.canvas.addEventListener('pointerup', endStroke);
    this.canvas.addEventListener('pointercancel', endStroke);
  }

  clear() {
    this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    this._configureContext();
    this.strokeCount = 0;
    this.isDrawing = false;
    this.activePointerId = null;
    if (this.onChange) {
      this.onChange(false);
    }
  }

  hasSignature() {
    return this.strokeCount > 0;
  }

  toDataURL() {
    if (!this.hasSignature()) {
      throw new Error('Kanvas tanda tangan masih kosong. Mohon bubuhkan tanda tangan terlebih dahulu.');
    }
    return this.canvas.toDataURL('image/png');
  }
}

/* ==========================================================================
   6. AppController — Orkestrasi UI, Event DOM, & Cetak
   ========================================================================== */
class AppController {
  /**
   * @param {StorageRepository} storageRepo
   * @param {AuthService} authService
   * @param {JournalService} journalService
   */
  constructor(storageRepo, authService, journalService) {
    this.storageRepo = storageRepo;
    this.authService = authService;
    this.journalService = journalService;

    this.currentUser = null;
    this.pendingFormData = null;
    this.editingJournalId = null;
    this.signaturePad = null;
    this.modalConfirmHandler = null;
  }

  init() {
    this._cacheElements();
    this.signaturePad = new SignaturePadController(this.el.signatureCanvas, (hasInk) => {
      this._updateSignatureStatus(hasInk);
    });
    this._bindEvents();
    this._restoreSession();
  }

  _cacheElements() {
    const byId = (id) => document.getElementById(id);
    this.el = {
      header: byId('app-header'),
      headerUserName: byId('header-user-name'),
      headerUserRole: byId('header-user-role'),
      btnLogout: byId('btn-logout'),

      viewLogin: byId('view-login'),
      loginForm: byId('login-form'),
      loginId: byId('login-id'),
      loginPassword: byId('login-password'),
      togglePassword: byId('toggle-password'),
      loginError: byId('login-error'),

      viewSiswa: byId('view-siswa'),
      siswaIdentityLine: byId('siswa-identity-line'),
      btnPrintSiswa: byId('btn-print-siswa'),
      siswaFormContainer: byId('siswa-form-container'),
      siswaPreviewContainer: byId('siswa-preview-container'),
      formSectionTitle: byId('form-section-title'),
      draftIndicator: byId('draft-indicator'),
      editModeBanner: byId('edit-mode-banner'),
      editModeGuruNote: byId('edit-mode-guru-note'),
      formError: byId('form-error'),
      journalForm: byId('journal-form'),
      fieldEditJournalId: byId('field-edit-journal-id'),
      fieldTanggal: byId('field-tanggal'),
      fieldKategori: byId('field-kategori'),
      fieldJamMulai: byId('field-jam-mulai'),
      fieldJamSelesai: byId('field-jam-selesai'),
      fieldUraian: byId('field-uraian'),
      uraianCharCount: byId('uraian-char-count'),
      fieldKendala: byId('field-kendala'),
      editReasonGroup: byId('edit-reason-group'),
      fieldEditReason: byId('field-edit-reason'),
      btnCancelEdit: byId('btn-cancel-edit'),

      btnBackToForm: byId('btn-back-to-form'),
      prevNama: byId('prev-nama'),
      prevIdentitas: byId('prev-identitas'),
      prevPerusahaan: byId('prev-perusahaan'),
      prevWaktu: byId('prev-waktu'),
      prevKategori: byId('prev-kategori'),
      prevUraian: byId('prev-uraian'),
      prevKendala: byId('prev-kendala'),
      prevEditReasonRow: byId('prev-edit-reason-row'),
      prevEditReason: byId('prev-edit-reason'),
      previewError: byId('preview-error'),
      fieldPemdisName: byId('field-pemdis-name'),
      signatureCanvas: byId('signature-canvas'),
      signatureStatus: byId('signature-status'),
      btnClearSignature: byId('btn-clear-signature'),
      btnSubmitSigned: byId('btn-submit-signed'),

      siswaFilterStatus: byId('siswa-filter-status'),
      siswaJournalList: byId('siswa-journal-list'),
      siswaRevisionsList: byId('siswa-revisions-list'),
      siswaDeletedList: byId('siswa-deleted-list'),

      viewGuru: byId('view-guru'),
      guruStats: byId('guru-stats'),
      guruSearch: byId('guru-search'),
      guruFilterStatus: byId('guru-filter-status'),
      guruJournalList: byId('guru-journal-list'),

      viewAdmin: byId('view-admin'),
      adminStats: byId('admin-stats'),
      adminFilterSiswa: byId('admin-filter-siswa'),
      adminFilterStatus: byId('admin-filter-status'),
      adminAktifList: byId('admin-aktif-list'),
      adminRevisiFilterSiswa: byId('admin-revisi-filter-siswa'),
      adminRevisiList: byId('admin-revisi-list'),
      adminDeletedFilterSiswa: byId('admin-deleted-filter-siswa'),
      adminDeletedList: byId('admin-deleted-list'),

      modal: byId('app-modal'),
      modalTitle: byId('modal-title'),
      modalBody: byId('modal-body'),
      modalError: byId('modal-error'),
      modalCloseX: byId('modal-close-x'),
      modalCancel: byId('modal-cancel'),
      modalConfirm: byId('modal-confirm'),
      toastContainer: byId('toast-container'),

      printStudentMeta: byId('print-student-meta'),
      printTableBody: byId('print-table-body'),
      printFooterSign: byId('print-footer-sign')
    };
  }

  _bindEvents() {
    // Login & Logout
    this.el.loginForm.addEventListener('submit', (e) => {
      e.preventDefault();
      this._handleLogin();
    });

    this.el.togglePassword.addEventListener('click', () => {
      const isHidden = this.el.loginPassword.type === 'password';
      this.el.loginPassword.type = isHidden ? 'text' : 'password';
      this.el.togglePassword.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
      this.el.togglePassword.setAttribute('aria-pressed', String(isHidden));
    });

    this.el.btnLogout.addEventListener('click', () => this._handleLogout());

    // Tabs (Siswa & Admin)
    document.querySelectorAll('.tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => this._switchTab(btn));
    });

    // Auto-Draft & Form Input Siswa
    const draftFields = [
      this.el.fieldTanggal,
      this.el.fieldKategori,
      this.el.fieldJamMulai,
      this.el.fieldJamSelesai,
      this.el.fieldUraian,
      this.el.fieldKendala,
      this.el.fieldEditReason
    ];
    draftFields.forEach((field) => {
      field.addEventListener('input', () => {
        this._updateCharCounter();
        this._saveCurrentDraft();
      });
    });

    this.el.journalForm.addEventListener('submit', (e) => {
      e.preventDefault();
      this._handleGoToPreview();
    });

    this.el.btnCancelEdit.addEventListener('click', () => this._cancelEditMode());
    this.el.btnBackToForm.addEventListener('click', () => this._backToForm());
    this.el.btnClearSignature.addEventListener('click', () => this.signaturePad.clear());
    this.el.btnSubmitSigned.addEventListener('click', () => this._handleSubmitSigned());
    this.el.btnPrintSiswa.addEventListener('click', () => this._handlePrintSiswa());

    // Filter Siswa
    this.el.siswaFilterStatus.addEventListener('change', () => this._renderSiswaLists());

    // Filter Guru
    this.el.guruSearch.addEventListener('input', () => this._renderGuruDashboard());
    this.el.guruFilterStatus.addEventListener('change', () => this._renderGuruDashboard());

    // Filter Admin
    this.el.adminFilterSiswa.addEventListener('change', () => this._renderAdminAktif());
    this.el.adminFilterStatus.addEventListener('change', () => this._renderAdminAktif());
    this.el.adminRevisiFilterSiswa.addEventListener('change', () => this._renderAdminRevisi());
    this.el.adminDeletedFilterSiswa.addEventListener('change', () => this._renderAdminDeleted());

    // Event Delegation untuk tombol aksi pada daftar jurnal & zoom TTD
    document.addEventListener('click', (e) => {
      const target = e.target.closest('[data-action]');
      if (!target) return;
      const action = target.dataset.action;
      const journalId = target.dataset.id;

      if (action === 'siswa-edit') {
        this._startEditMode(journalId);
      } else if (action === 'siswa-delete') {
        this._openSoftDeleteModal(journalId);
      } else if (action === 'guru-approve') {
        this._openApproveModal(journalId);
      } else if (action === 'guru-revise') {
        this._openRevisionModal(journalId);
      } else if (action === 'zoom-sig') {
        this._openSignatureZoomModal(target.dataset.src, target.dataset.pemdis);
      }
    });

    // Modal
    this.el.modalCloseX.addEventListener('click', () => this._closeModal());
    this.el.modalCancel.addEventListener('click', () => this._closeModal());
    this.el.modalConfirm.addEventListener('click', () => {
      if (this.modalConfirmHandler) {
        this.modalConfirmHandler();
      }
    });
    this.el.modal.addEventListener('click', (e) => {
      if (e.target === this.el.modal) {
        this._closeModal();
      }
    });
  }

  /* -------------------- Sesi & Navigasi -------------------- */
  _restoreSession() {
    const user = this.authService.getCurrentUser();
    if (user) {
      this.currentUser = user;
      this._renderAuthenticatedView();
    } else {
      this._showView('login');
    }
  }

  _handleLogin() {
    this._hideError(this.el.loginError);
    try {
      const user = this.authService.login(this.el.loginId.value, this.el.loginPassword.value);
      this.currentUser = user;
      this.el.loginForm.reset();
      this.el.loginPassword.type = 'password';
      this.el.togglePassword.textContent = 'Tampilkan';
      this._renderAuthenticatedView();
      this._showToast(`Selamat datang, ${user.nama}.`, 'success');
    } catch (err) {
      this._showError(this.el.loginError, err.message);
    }
  }

  _handleLogout() {
    this.authService.logout();
    this.currentUser = null;
    this.pendingFormData = null;
    this.editingJournalId = null;
    this._showView('login');
    this._showToast('Anda telah keluar dari sistem.');
  }

  _showView(viewName) {
    this.el.viewLogin.classList.add('hidden');
    this.el.viewSiswa.classList.add('hidden');
    this.el.viewGuru.classList.add('hidden');
    this.el.viewAdmin.classList.add('hidden');

    if (viewName === 'login') {
      this.el.header.classList.add('hidden');
      this.el.viewLogin.classList.remove('hidden');
      this.el.loginId.focus();
      return;
    }

    this.el.header.classList.remove('hidden');
    if (viewName === 'SISWA') this.el.viewSiswa.classList.remove('hidden');
    if (viewName === 'GURU') this.el.viewGuru.classList.remove('hidden');
    if (viewName === 'ADMIN') this.el.viewAdmin.classList.remove('hidden');
  }

  _renderAuthenticatedView() {
    const u = this.currentUser;
    this.el.headerUserName.textContent = u.nama;
    this.el.headerUserRole.textContent = `${u.role} • ${u.kelas}`;

    this._showView(u.role);

    if (u.role === 'SISWA') {
      this._initSiswaDashboard();
    } else if (u.role === 'GURU') {
      this._renderGuruDashboard();
    } else if (u.role === 'ADMIN') {
      this._initAdminDashboard();
    }
  }

  _switchTab(clickedBtn) {
    const group = clickedBtn.dataset.tabGroup;
    const targetId = clickedBtn.dataset.tabTarget;

    document.querySelectorAll(`.tab-btn[data-tab-group="${group}"]`).forEach((btn) => {
      const isActive = btn === clickedBtn;
      btn.classList.toggle('active', isActive);
      btn.setAttribute('aria-selected', String(isActive));
      const panel = document.getElementById(btn.dataset.tabTarget);
      if (panel) {
        panel.classList.toggle('active', isActive);
        panel.classList.toggle('hidden', !isActive);
      }
    });

    if (targetId === 'panel-siswa-riwayat') {
      this._renderSiswaHistoryAndDeleted();
    } else if (targetId === 'panel-admin-revisi') {
      this._renderAdminRevisi();
    } else if (targetId === 'panel-admin-deleted') {
      this._renderAdminDeleted();
    }
  }

  /* -------------------- Dashboard Siswa -------------------- */
  _initSiswaDashboard() {
    const u = this.currentUser;
    this.el.siswaIdentityLine.textContent = `${u.nama} (${u.nomorInduk}) • ${u.kelas} • ${u.perusahaan}`;

    // Pastikan tampilan awal adalah form, bukan layar pratinjau terkunci
    this.el.siswaPreviewContainer.classList.add('hidden');
    this.el.siswaFormContainer.classList.remove('hidden');
    this._hideError(this.el.formError);
    this._hideError(this.el.previewError);

    this._restoreDraftOrDefault();
    this._renderSiswaLists();
    this._renderSiswaHistoryAndDeleted();
  }

  _getTodayDateString() {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  _restoreDraftOrDefault() {
    const draft = this.authService.loadDraft(this.currentUser.id);
    if (draft && !draft.editingJournalId) {
      this.editingJournalId = null;
      this.el.fieldEditJournalId.value = '';
      this.el.fieldTanggal.value = draft.tanggal || this._getTodayDateString();
      this.el.fieldKategori.value = draft.kategori || 'Praktik Industri / PKL';
      this.el.fieldJamMulai.value = draft.jamMulai || '08:00';
      this.el.fieldJamSelesai.value = draft.jamSelesai || '16:00';
      this.el.fieldUraian.value = draft.uraian || '';
      this.el.fieldKendala.value = draft.kendala || '';
      this.el.draftIndicator.classList.remove('hidden');
    } else {
      this._resetFormFields();
    }
    this._updateEditModeUI(null);
    this._updateCharCounter();
  }

  _resetFormFields() {
    this.editingJournalId = null;
    this.pendingFormData = null;
    this.el.fieldEditJournalId.value = '';
    this.el.fieldTanggal.value = this._getTodayDateString();
    this.el.fieldKategori.value = 'Praktik Industri / PKL';
    this.el.fieldJamMulai.value = '08:00';
    this.el.fieldJamSelesai.value = '16:00';
    this.el.fieldUraian.value = '';
    this.el.fieldKendala.value = '';
    this.el.fieldEditReason.value = '';
    this.el.draftIndicator.classList.add('hidden');
    this._updateEditModeUI(null);
    this._updateCharCounter();
  }

  _saveCurrentDraft() {
    if (!this.currentUser || this.currentUser.role !== 'SISWA') return;
    if (this.editingJournalId) return; // Jangan timpa draft harian saat mode edit revisi

    const draft = {
      tanggal: this.el.fieldTanggal.value,
      kategori: this.el.fieldKategori.value,
      jamMulai: this.el.fieldJamMulai.value,
      jamSelesai: this.el.fieldJamSelesai.value,
      uraian: this.el.fieldUraian.value,
      kendala: this.el.fieldKendala.value
    };
    this.authService.saveDraft(this.currentUser.id, draft);
    this.el.draftIndicator.classList.remove('hidden');
  }

  _updateCharCounter() {
    const len = this.el.fieldUraian.value.trim().length;
    this.el.uraianCharCount.textContent = `${len} / min. 10 karakter`;
    this.el.uraianCharCount.classList.toggle('valid', len >= 10);
  }

  _updateEditModeUI(journal) {
    if (journal) {
      this.el.formSectionTitle.textContent = `Perbaikan Jurnal Revisi (Versi ${journal.version} → ${journal.version + 1})`;
      this.el.editModeBanner.classList.remove('hidden');
      this.el.editModeGuruNote.textContent = journal.guruNote || '-';
      this.el.editReasonGroup.classList.remove('hidden');
      this.el.btnCancelEdit.classList.remove('hidden');
      this.el.draftIndicator.classList.add('hidden');
    } else {
      this.el.formSectionTitle.textContent = 'Input Jurnal Kegiatan Harian';
      this.el.editModeBanner.classList.add('hidden');
      this.el.editModeGuruNote.textContent = '';
      this.el.editReasonGroup.classList.add('hidden');
      this.el.btnCancelEdit.classList.add('hidden');
    }
  }

  _startEditMode(journalId) {
    const journal = this.storageRepo.getJournalById(journalId);
    if (!journal || journal.userId !== this.currentUser.id || journal.status !== 'Revisi_Guru') {
      this._showToast('Jurnal tidak dapat diedit.', 'error');
      return;
    }

    // Pastikan kembali ke Tab 1 & Form
    const tab1 = document.querySelector('.tab-btn[data-tab-target="panel-siswa-aktif"]');
    if (tab1) this._switchTab(tab1);

    this.editingJournalId = journal.id;
    this.el.fieldEditJournalId.value = journal.id;
    this.el.fieldTanggal.value = journal.tanggal;
    this.el.fieldKategori.value = journal.kategori;
    this.el.fieldJamMulai.value = journal.jamMulai;
    this.el.fieldJamSelesai.value = journal.jamSelesai;
    this.el.fieldUraian.value = journal.uraian;
    this.el.fieldKendala.value = journal.kendala || '';
    this.el.fieldEditReason.value = '';

    this._hideError(this.el.formError);
    this.el.siswaPreviewContainer.classList.add('hidden');
    this.el.siswaFormContainer.classList.remove('hidden');
    this._updateEditModeUI(journal);
    this._updateCharCounter();
    this.el.siswaFormContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  _cancelEditMode() {
    this._resetFormFields();
    this._restoreDraftOrDefault();
    this._hideError(this.el.formError);
  }

  _handleGoToPreview() {
    this._hideError(this.el.formError);
    const rawData = {
      tanggal: this.el.fieldTanggal.value,
      kategori: this.el.fieldKategori.value,
      jamMulai: this.el.fieldJamMulai.value,
      jamSelesai: this.el.fieldJamSelesai.value,
      uraian: this.el.fieldUraian.value,
      kendala: this.el.fieldKendala.value,
      reason: this.el.fieldEditReason.value
    };

    try {
      const validated = this.journalService.validateJournalInput(rawData);
      if (this.editingJournalId && !SecurityUtils.normalizeText(rawData.reason)) {
        throw new Error('Alasan perubahan / perbaikan wajib diisi.');
      }

      this.pendingFormData = {
        ...validated,
        reason: SecurityUtils.normalizeText(rawData.reason)
      };

      // Isi tampilan Pratinjau Terkunci menggunakan textContent (aman dari XSS)
      const u = this.currentUser;
      this.el.prevNama.textContent = u.nama;
      this.el.prevIdentitas.textContent = `${u.nomorInduk} / ${u.kelas}`;
      this.el.prevPerusahaan.textContent = u.perusahaan;
      this.el.prevWaktu.textContent = `${this._formatDate(validated.tanggal)} • ${validated.jamMulai} – ${validated.jamSelesai}`;
      this.el.prevKategori.textContent = validated.kategori;
      this.el.prevUraian.textContent = validated.uraian;
      this.el.prevKendala.textContent = validated.kendala || 'Tidak ada kendala.';

      if (this.editingJournalId) {
        this.el.prevEditReasonRow.classList.remove('hidden');
        this.el.prevEditReason.textContent = this.pendingFormData.reason;
      } else {
        this.el.prevEditReasonRow.classList.add('hidden');
      }

      // Reset area TTD Pemdis agar selalu ditandatangani segar untuk isi terbaru
      this._hideError(this.el.previewError);
      this.el.fieldPemdisName.value = '';
      this.signaturePad.clear();

      this.el.siswaFormContainer.classList.add('hidden');
      this.el.siswaPreviewContainer.classList.remove('hidden');
      this.el.siswaPreviewContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (err) {
      this._showError(this.el.formError, err.message);
    }
  }

  _backToForm() {
    // Kembali ke form dengan SELURUH isian sebelumnya tetap utuh di input DOM
    this.el.siswaPreviewContainer.classList.add('hidden');
    this.el.siswaFormContainer.classList.remove('hidden');
    this._hideError(this.el.previewError);
  }

  _updateSignatureStatus(hasInk) {
    if (hasInk) {
      this.el.signatureStatus.textContent = 'Tanda tangan terdeteksi — siap disahkan';
      this.el.signatureStatus.classList.add('has-ink');
    } else {
      this.el.signatureStatus.textContent = 'Silakan bubuhkan tanda tangan di dalam kotak';
      this.el.signatureStatus.classList.remove('has-ink');
    }
  }

  _handleSubmitSigned() {
    this._hideError(this.el.previewError);
    if (!this.pendingFormData) {
      this._showError(this.el.previewError, 'Data jurnal tidak ditemukan. Silakan kembali ke form.');
      return;
    }

    try {
      const pemdisName = this.el.fieldPemdisName.value;
      const signatureData = this.signaturePad.toDataURL();

      if (this.editingJournalId) {
        this.journalService.editJournal(this.currentUser, this.editingJournalId, {
          ...this.pendingFormData,
          pemdisName,
          signatureData
        });
        this._showToast('Perbaikan jurnal berhasil disahkan Pemdis dan dikirim ulang ke Guru.', 'success');
      } else {
        this.journalService.createJournal(this.currentUser, {
          ...this.pendingFormData,
          pemdisName,
          signatureData
        });
        this.authService.clearDraft(this.currentUser.id);
        this._showToast('Jurnal berhasil ditandatangani Pemdis dan dikirim ke Guru Pembimbing.', 'success');
      }

      this._resetFormFields();
      this.signaturePad.clear();
      this.el.siswaPreviewContainer.classList.add('hidden');
      this.el.siswaFormContainer.classList.remove('hidden');
      this._renderSiswaLists();
      this._renderSiswaHistoryAndDeleted();
    } catch (err) {
      this._showError(this.el.previewError, err.message);
    }
  }

  _renderSiswaLists() {
    const status = this.el.siswaFilterStatus.value;
    const journals = this.journalService.getActiveJournals(this.currentUser, { status });

    if (journals.length === 0) {
      this.el.siswaJournalList.innerHTML = '<div class="empty-state">Belum ada jurnal aktif pada filter ini.</div>';
      return;
    }

    this.el.siswaJournalList.innerHTML = journals
      .map((j) => this._renderJournalCardHtml(j, 'SISWA'))
      .join('');
  }

  _renderSiswaHistoryAndDeleted() {
    const revisions = this.journalService.getRevisions(this.currentUser);
    const deleted = this.journalService.getDeletedJournals(this.currentUser);

    if (revisions.length === 0) {
      this.el.siswaRevisionsList.innerHTML = '<div class="empty-state">Belum ada riwayat perubahan (edit) jurnal.</div>';
    } else {
      this.el.siswaRevisionsList.innerHTML = revisions
        .map((r) => this._renderRevisionCardHtml(r))
        .join('');
    }

    if (deleted.length === 0) {
      this.el.siswaDeletedList.innerHTML = '<div class="empty-state">Tidak ada arsip jurnal terhapus.</div>';
    } else {
      this.el.siswaDeletedList.innerHTML = deleted
        .map((j) => this._renderDeletedCardHtml(j))
        .join('');
    }
  }

  _openSoftDeleteModal(journalId) {
    this._openModal({
      title: 'Hapus Jurnal (Soft-Delete)',
      confirmText: 'Arsipkan & Hapus',
      confirmClass: 'btn-danger',
      bodyHtml: `
        <p>Jurnal yang dihapus akan dipindahkan ke <strong>Arsip Terhapus</strong> dan terekam di log audit sistem (tidak dihapus permanen).</p>
        <div class="form-group">
          <label for="modal-delete-reason">Alasan Penghapusan <span class="req">*</span></label>
          <textarea id="modal-delete-reason" rows="3" placeholder="Tuliskan alasan penghapusan jurnal..."></textarea>
        </div>
      `,
      onConfirm: () => {
        const reasonEl = document.getElementById('modal-delete-reason');
        try {
          this.journalService.softDeleteJournal(this.currentUser, journalId, reasonEl.value);
          if (this.editingJournalId === journalId) {
            this._resetFormFields();
          }
          this._closeModal();
          this._renderSiswaLists();
          this._renderSiswaHistoryAndDeleted();
          this._showToast('Jurnal dipindahkan ke arsip terhapus.', 'success');
        } catch (err) {
          this._showError(this.el.modalError, err.message);
        }
      }
    });
  }

  _handlePrintSiswa() {
    const u = this.currentUser;
    const journals = this.journalService.getActiveJournals(u);

    this.el.printStudentMeta.innerHTML = `
      <div><strong>Nama Siswa:</strong> ${SecurityUtils.escapeHtml(u.nama)}</div>
      <div><strong>Nomor Induk:</strong> ${SecurityUtils.escapeHtml(u.nomorInduk)}</div>
      <div><strong>Kelas:</strong> ${SecurityUtils.escapeHtml(u.kelas)}</div>
      <div><strong>Perusahaan PKL:</strong> ${SecurityUtils.escapeHtml(u.perusahaan)}</div>
    `;

    if (journals.length === 0) {
      this.el.printTableBody.innerHTML =
        '<tr><td colspan="6" style="text-align:center;">Belum ada data jurnal aktif.</td></tr>';
    } else {
      this.el.printTableBody.innerHTML = journals
        .map((j, idx) => {
          const kendalaHtml = j.kendala
            ? `<div style="margin-top:4px;"><em>Kendala:</em> ${SecurityUtils.escapeHtml(j.kendala)}</div>`
            : '';
          const statusLabel = this._getStatusLabel(j.status);
          const guruInfo =
            j.status === 'Disetujui_Final'
              ? `<div><strong>${SecurityUtils.escapeHtml(statusLabel)}</strong></div><div>${SecurityUtils.escapeHtml(j.guruApprovedBy || '')}</div><div>${this._formatDateTime(j.guruApprovedAt)}</div>`
              : `<div><strong>${SecurityUtils.escapeHtml(statusLabel)}</strong></div>${j.guruNote ? `<div>Catatan: ${SecurityUtils.escapeHtml(j.guruNote)}</div>` : ''}`;

          return `
            <tr>
              <td style="text-align:center;">${idx + 1}</td>
              <td>
                <div><strong>${SecurityUtils.escapeHtml(this._formatDate(j.tanggal))}</strong></div>
                <div>${SecurityUtils.escapeHtml(j.jamMulai)} – ${SecurityUtils.escapeHtml(j.jamSelesai)}</div>
              </td>
              <td>${SecurityUtils.escapeHtml(j.kategori)}</td>
              <td>
                <div>${SecurityUtils.escapeHtml(j.uraian)}</div>
                ${kendalaHtml}
              </td>
              <td class="print-sig-cell">
                <img class="print-sig-img" src="${SecurityUtils.escapeHtml(j.signatureData)}" alt="TTD Pemdis">
                <div><strong>${SecurityUtils.escapeHtml(j.pemdisName)}</strong></div>
                <div style="font-size:7.5pt;">${this._formatDateTime(j.signedAt)}</div>
              </td>
              <td>${guruInfo}</td>
            </tr>
          `;
        })
        .join('');
    }

    this.el.printFooterSign.innerHTML = `
      <div class="print-sign-col">
        <div>Mengetahui,<br>Pembimbing Perusahaan (Pemdis)</div>
        <div class="print-sign-space"></div>
        <div>( ___________________________ )</div>
      </div>
      <div class="print-sign-col">
        <div>Bandung, ${this._formatDate(this._getTodayDateString())}<br>Guru Pembimbing PKL</div>
        <div class="print-sign-space"></div>
        <div>( ___________________________ )</div>
      </div>
    `;

    window.print();
  }

  /* -------------------- Dashboard Guru -------------------- */
  _renderGuruDashboard() {
    const allActive = this.journalService.getActiveJournals(this.currentUser);
    const waiting = allActive.filter((j) => j.status === 'Menunggu_Guru').length;
    const approved = allActive.filter((j) => j.status === 'Disetujui_Final').length;
    const revision = allActive.filter((j) => j.status === 'Revisi_Guru').length;

    this.el.guruStats.innerHTML = `
      <div class="stat-card">
        <div class="stat-label">Total Jurnal Aktif</div>
        <div class="stat-value text-primary">${allActive.length}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Menunggu Validasi</div>
        <div class="stat-value text-warning">${waiting}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Disetujui Final</div>
        <div class="stat-value text-success">${approved}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Perlu Revisi</div>
        <div class="stat-value text-danger">${revision}</div>
      </div>
    `;

    const filtered = this.journalService.getActiveJournals(this.currentUser, {
      status: this.el.guruFilterStatus.value,
      search: this.el.guruSearch.value
    });

    if (filtered.length === 0) {
      this.el.guruJournalList.innerHTML = '<div class="empty-state">Tidak ada jurnal aktif yang cocok dengan filter.</div>';
      return;
    }

    this.el.guruJournalList.innerHTML = filtered
      .map((j) => this._renderJournalCardHtml(j, 'GURU'))
      .join('');
  }

  _openApproveModal(journalId) {
    this._openModal({
      title: 'Setujui Final Jurnal PKL',
      confirmText: 'Setujui Final',
      confirmClass: 'btn-success',
      bodyHtml: `
        <p>Jurnal akan disahkan dengan status <strong>Disetujui Final</strong> dan terkunci permanen bagi siswa.</p>
        <div class="form-group">
          <label for="modal-approve-note">Catatan Guru Pembimbing (Opsional)</label>
          <textarea id="modal-approve-note" rows="3" placeholder="Tambahkan catatan apresiasi atau masukan jika perlu..."></textarea>
        </div>
      `,
      onConfirm: () => {
        const noteEl = document.getElementById('modal-approve-note');
        try {
          this.journalService.approveJournal(this.currentUser, journalId, noteEl.value);
          this._closeModal();
          this._renderGuruDashboard();
          this._showToast('Jurnal berhasil disetujui final.', 'success');
        } catch (err) {
          this._showError(this.el.modalError, err.message);
        }
      }
    });
  }

  _openRevisionModal(journalId) {
    this._openModal({
      title: 'Minta Revisi Jurnal',
      confirmText: 'Kirim Permintaan Revisi',
      confirmClass: 'btn-warning',
      bodyHtml: `
        <p>Siswa akan diminta memperbaiki jurnal ini dan mendapatkan <strong>tanda tangan ulang Pemdis</strong>.</p>
        <div class="form-group">
          <label for="modal-revision-note">Catatan / Alasan Revisi <span class="req">*</span></label>
          <textarea id="modal-revision-note" rows="3" placeholder="Jelaskan bagian yang perlu diperbaiki siswa..."></textarea>
        </div>
      `,
      onConfirm: () => {
        const noteEl = document.getElementById('modal-revision-note');
        try {
          this.journalService.requestRevision(this.currentUser, journalId, noteEl.value);
          this._closeModal();
          this._renderGuruDashboard();
          this._showToast('Permintaan revisi telah dikirim ke siswa.', 'success');
        } catch (err) {
          this._showError(this.el.modalError, err.message);
        }
      }
    });
  }

  /* -------------------- Dashboard Audit Admin -------------------- */
  _initAdminDashboard() {
    const siswaUsers = this.storageRepo.getUsers().filter((u) => u.role === 'SISWA');
    const optionsHtml = [
      '<option value="ALL">Semua Siswa</option>',
      ...siswaUsers.map(
        (s) =>
          `<option value="${SecurityUtils.escapeHtml(s.id)}">${SecurityUtils.escapeHtml(s.nama)} (${SecurityUtils.escapeHtml(s.nomorInduk)})</option>`
      )
    ].join('');

    this.el.adminFilterSiswa.innerHTML = optionsHtml;
    this.el.adminRevisiFilterSiswa.innerHTML = optionsHtml;
    this.el.adminDeletedFilterSiswa.innerHTML = optionsHtml;

    this._renderAdminStats();
    this._renderAdminAktif();
    this._renderAdminRevisi();
    this._renderAdminDeleted();
  }

  _renderAdminStats() {
    const active = this.journalService.getActiveJournals(this.currentUser);
    const revisions = this.journalService.getRevisions(this.currentUser);
    const deleted = this.journalService.getDeletedJournals(this.currentUser);

    this.el.adminStats.innerHTML = `
      <div class="stat-card">
        <div class="stat-label">Jurnal Aktif</div>
        <div class="stat-value text-primary">${active.length}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Log Audit Revisi</div>
        <div class="stat-value text-warning">${revisions.length}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Arsip Terhapus (Soft-Delete)</div>
        <div class="stat-value text-danger">${deleted.length}</div>
      </div>
    `;
  }

  _renderAdminAktif() {
    const list = this.journalService.getActiveJournals(this.currentUser, {
      userId: this.el.adminFilterSiswa.value,
      status: this.el.adminFilterStatus.value
    });

    if (list.length === 0) {
      this.el.adminAktifList.innerHTML = '<div class="empty-state">Tidak ada jurnal aktif pada filter ini.</div>';
      return;
    }

    this.el.adminAktifList.innerHTML = list
      .map((j) => this._renderJournalCardHtml(j, 'ADMIN'))
      .join('');
  }

  _renderAdminRevisi() {
    const list = this.journalService.getRevisions(this.currentUser, this.el.adminRevisiFilterSiswa.value);

    if (list.length === 0) {
      this.el.adminRevisiList.innerHTML = '<div class="empty-state">Belum ada log perubahan revisi yang tercatat.</div>';
      return;
    }

    this.el.adminRevisiList.innerHTML = list
      .map((r) => this._renderRevisionCardHtml(r))
      .join('');
  }

  _renderAdminDeleted() {
    const list = this.journalService.getDeletedJournals(this.currentUser, this.el.adminDeletedFilterSiswa.value);

    if (list.length === 0) {
      this.el.adminDeletedList.innerHTML = '<div class="empty-state">Tidak ada arsip jurnal terhapus.</div>';
      return;
    }

    this.el.adminDeletedList.innerHTML = list
      .map((j) => this._renderDeletedCardHtml(j))
      .join('');
  }

  /* -------------------- Template Kartu HTML (XSS-Safe) -------------------- */
  _getStatusBadgeClass(status) {
    if (status === 'Disetujui_Final') return 'badge-approved';
    if (status === 'Revisi_Guru') return 'badge-revision';
    return 'badge-waiting';
  }

  _getStatusItemClass(status) {
    if (status === 'Disetujui_Final') return 'is-approved';
    if (status === 'Revisi_Guru') return 'is-revision';
    return 'is-waiting';
  }

  _getStatusLabel(status) {
    if (status === 'Disetujui_Final') return 'Disetujui Final';
    if (status === 'Revisi_Guru') return 'Revisi Guru';
    return 'Menunggu Guru';
  }

  _renderJournalCardHtml(j, viewerRole) {
    const safeId = SecurityUtils.escapeHtml(j.id);
    const showStudentHeader = viewerRole !== 'SISWA';
    const headerTitle = showStudentHeader
      ? `${SecurityUtils.escapeHtml(j.namaSiswa)} (${SecurityUtils.escapeHtml(j.nomorInduk)}) — ${SecurityUtils.escapeHtml(j.kelas)}`
      : `${SecurityUtils.escapeHtml(this._formatDate(j.tanggal))} • ${SecurityUtils.escapeHtml(j.jamMulai)} – ${SecurityUtils.escapeHtml(j.jamSelesai)}`;

    const headerSub = showStudentHeader
      ? `${SecurityUtils.escapeHtml(this._formatDate(j.tanggal))} • ${SecurityUtils.escapeHtml(j.jamMulai)} – ${SecurityUtils.escapeHtml(j.jamSelesai)} • ${SecurityUtils.escapeHtml(j.perusahaan)}`
      : `${SecurityUtils.escapeHtml(j.kategori)} • ${SecurityUtils.escapeHtml(j.perusahaan)}`;

    let guruNoteHtml = '';
    if (j.status === 'Revisi_Guru' && j.guruNote) {
      guruNoteHtml = `
        <div class="guru-note-box revision">
          <strong>Catatan Revisi Guru:</strong> ${SecurityUtils.escapeHtml(j.guruNote)}
        </div>
      `;
    } else if (j.status === 'Disetujui_Final') {
      guruNoteHtml = `
        <div class="guru-note-box approved">
          <strong>Disetujui Final oleh:</strong> ${SecurityUtils.escapeHtml(j.guruApprovedBy || '-')} (${this._formatDateTime(j.guruApprovedAt)})
          ${j.guruNote ? `<div>Catatan: ${SecurityUtils.escapeHtml(j.guruNote)}</div>` : ''}
        </div>
      `;
    }

    let footerHtml = '';
    if (viewerRole === 'SISWA') {
      if (j.status === 'Revisi_Guru') {
        footerHtml = `
          <div class="journal-footer">
            <span class="lock-info">Terbuka untuk perbaikan sesuai catatan guru.</span>
            <div class="item-actions">
              <button type="button" class="btn btn-primary btn-sm" data-action="siswa-edit" data-id="${safeId}">Edit &amp; TTD Ulang</button>
              <button type="button" class="btn btn-danger btn-sm" data-action="siswa-delete" data-id="${safeId}">Hapus</button>
            </div>
          </div>
        `;
      } else {
        footerHtml = `
          <div class="journal-footer">
            <span class="lock-info">Terkunci — tidak dapat diedit atau dihapus karena berstatus ${SecurityUtils.escapeHtml(this._getStatusLabel(j.status))}.</span>
          </div>
        `;
      }
    } else if (viewerRole === 'GURU' && j.status === 'Menunggu_Guru') {
      footerHtml = `
        <div class="journal-footer">
          <span class="lock-info">Menunggu keputusan validasi Guru Pembimbing.</span>
          <div class="item-actions">
            <button type="button" class="btn btn-warning btn-sm" data-action="guru-revise" data-id="${safeId}">Minta Revisi</button>
            <button type="button" class="btn btn-success btn-sm" data-action="guru-approve" data-id="${safeId}">Setujui Final</button>
          </div>
        </div>
      `;
    }

    return `
      <article class="journal-item ${this._getStatusItemClass(j.status)}">
        <div class="journal-top">
          <div>
            <div class="journal-meta-title">${headerTitle}</div>
            <div class="journal-meta-sub">${headerSub}</div>
          </div>
          <div class="journal-badges">
            <span class="badge badge-info">${SecurityUtils.escapeHtml(j.kategori)}</span>
            <span class="badge badge-muted">v${Number(j.version)}</span>
            <span class="badge ${this._getStatusBadgeClass(j.status)}">${SecurityUtils.escapeHtml(this._getStatusLabel(j.status))}</span>
          </div>
        </div>

        <div class="journal-body">
          <div class="journal-content">
            <span class="journal-label">Uraian Kegiatan</span>
            <p class="preserve-lines">${SecurityUtils.escapeHtml(j.uraian)}</p>
            ${
              j.kendala
                ? `<span class="journal-label">Kendala</span><p class="preserve-lines">${SecurityUtils.escapeHtml(j.kendala)}</p>`
                : ''
            }
            ${guruNoteHtml}
          </div>

          <div class="sig-box">
            <img
              class="sig-thumb"
              src="${SecurityUtils.escapeHtml(j.signatureData)}"
              alt="TTD Pemdis ${SecurityUtils.escapeHtml(j.pemdisName)}"
              data-action="zoom-sig"
              data-src="${SecurityUtils.escapeHtml(j.signatureData)}"
              data-pemdis="${SecurityUtils.escapeHtml(j.pemdisName)}"
            >
            <div class="sig-caption">${SecurityUtils.escapeHtml(j.pemdisName)}</div>
            <div class="sig-time">TTD: ${this._formatDateTime(j.signedAt)}</div>
          </div>
        </div>
        ${footerHtml}
      </article>
    `;
  }

  _renderRevisionCardHtml(r) {
    const snap = r.snapshot || {};
    const actionBadge =
      r.actionType === 'SOFT_DELETE'
        ? '<span class="badge badge-revision">SOFT DELETE</span>'
        : '<span class="badge badge-waiting">EDIT VERSI LAMA</span>';

    return `
      <article class="journal-item">
        <div class="journal-top">
          <div>
            <div class="journal-meta-title">
              ${SecurityUtils.escapeHtml(r.namaSiswa)} (${SecurityUtils.escapeHtml(r.nomorInduk)}) — Jurnal #${SecurityUtils.escapeHtml(r.journalId)}
            </div>
            <div class="journal-meta-sub">
              Snapshot Versi ${Number(r.versionNumber)} • Direkam pada ${this._formatDateTime(r.changedAt)}
            </div>
          </div>
          <div class="journal-badges">
            ${actionBadge}
            <span class="badge badge-muted">Status Lama: ${SecurityUtils.escapeHtml(this._getStatusLabel(snap.status))}</span>
          </div>
        </div>

        <div class="journal-body">
          <div class="journal-content">
            <p><strong>Alasan:</strong> ${SecurityUtils.escapeHtml(r.reason)}</p>
            <p><strong>Tanggal &amp; Waktu:</strong> ${SecurityUtils.escapeHtml(this._formatDate(snap.tanggal))} (${SecurityUtils.escapeHtml(snap.jamMulai)} – ${SecurityUtils.escapeHtml(snap.jamSelesai)}) • ${SecurityUtils.escapeHtml(snap.kategori)}</p>
            <span class="journal-label">Uraian Sebelum Diubah</span>
            <p class="preserve-lines">${SecurityUtils.escapeHtml(snap.uraian)}</p>
            ${
              snap.kendala
                ? `<span class="journal-label">Kendala Sebelum Diubah</span><p class="preserve-lines">${SecurityUtils.escapeHtml(snap.kendala)}</p>`
                : ''
            }
          </div>
          ${
            snap.signatureData
              ? `
            <div class="sig-box">
              <img
                class="sig-thumb"
                src="${SecurityUtils.escapeHtml(snap.signatureData)}"
                alt="TTD Pemdis Lama"
                data-action="zoom-sig"
                data-src="${SecurityUtils.escapeHtml(snap.signatureData)}"
                data-pemdis="${SecurityUtils.escapeHtml(snap.pemdisName || '-')}"
              >
              <div class="sig-caption">Pemdis Lama: ${SecurityUtils.escapeHtml(snap.pemdisName || '-')}</div>
            </div>
          `
              : ''
          }
        </div>
      </article>
    `;
  }

  _renderDeletedCardHtml(j) {
    return `
      <article class="journal-item is-deleted">
        <div class="journal-top">
          <div>
            <div class="journal-meta-title">
              ${SecurityUtils.escapeHtml(j.namaSiswa)} (${SecurityUtils.escapeHtml(j.nomorInduk)}) — ${SecurityUtils.escapeHtml(this._formatDate(j.tanggal))}
            </div>
            <div class="journal-meta-sub">
              Dihapus pada ${this._formatDateTime(j.deletedAt)} • Versi terakhir v${Number(j.version)}
            </div>
          </div>
          <div class="journal-badges">
            <span class="badge badge-revision">DIHAPUS (SOFT-DELETE)</span>
          </div>
        </div>

        <div class="journal-body">
          <div class="journal-content">
            <div class="guru-note-box revision" style="margin-top:0; margin-bottom:0.65rem;">
              <strong>Alasan Penghapusan:</strong> ${SecurityUtils.escapeHtml(j.deletedReason || '-')}
            </div>
            <span class="journal-label">Uraian Kegiatan</span>
            <p class="preserve-lines">${SecurityUtils.escapeHtml(j.uraian)}</p>
            ${
              j.kendala
                ? `<span class="journal-label">Kendala</span><p class="preserve-lines">${SecurityUtils.escapeHtml(j.kendala)}</p>`
                : ''
            }
          </div>
          <div class="sig-box">
            <img
              class="sig-thumb"
              src="${SecurityUtils.escapeHtml(j.signatureData)}"
              alt="TTD Pemdis"
              data-action="zoom-sig"
              data-src="${SecurityUtils.escapeHtml(j.signatureData)}"
              data-pemdis="${SecurityUtils.escapeHtml(j.pemdisName)}"
            >
            <div class="sig-caption">${SecurityUtils.escapeHtml(j.pemdisName)}</div>
            <div class="sig-time">TTD: ${this._formatDateTime(j.signedAt)}</div>
          </div>
        </div>
      </article>
    `;
  }

  /* -------------------- Modal, Toast, & Format Helper -------------------- */
  _openModal({ title, bodyHtml, confirmText, confirmClass = 'btn-primary', onConfirm, hideConfirm = false }) {
    this.el.modalTitle.textContent = title;
    this.el.modalBody.innerHTML = bodyHtml;
    this._hideError(this.el.modalError);

    this.el.modalConfirm.className = `btn ${confirmClass}`;
    this.el.modalConfirm.textContent = confirmText || 'Simpan';
    this.el.modalConfirm.classList.toggle('hidden', hideConfirm);
    this.modalConfirmHandler = onConfirm || null;

    this.el.modal.classList.remove('hidden');
  }

  _closeModal() {
    this.el.modal.classList.add('hidden');
    this.modalConfirmHandler = null;
    this._hideError(this.el.modalError);
  }

  _openSignatureZoomModal(src, pemdisName) {
    this._openModal({
      title: `Tanda Tangan Pemdis — ${pemdisName || ''}`,
      bodyHtml: `<img class="modal-sig-preview" src="${SecurityUtils.escapeHtml(src)}" alt="Pratinjau Tanda Tangan Pemdis">`,
      hideConfirm: true
    });
  }

  _showError(el, message) {
    el.textContent = message;
    el.classList.remove('hidden');
  }

  _hideError(el) {
    el.textContent = '';
    el.classList.add('hidden');
  }

  _showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast ${type === 'success' ? 'toast-success' : type === 'error' ? 'toast-error' : ''}`;
    toast.textContent = message;
    this.el.toastContainer.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 3500);
  }

  _formatDate(dateStr) {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
  }

  _formatDateTime(isoStr) {
    if (!isoStr) return '-';
    const d = new Date(isoStr);
    if (Number.isNaN(d.getTime())) return isoStr;
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = d.getFullYear();
    const hh = String(d.getHours()).padStart(2, '0');
    const min = String(d.getMinutes()).padStart(2, '0');
    return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
  }
}

/* ==========================================================================
   Bootstrap Browser & Ekspor Modul CommonJS untuk Jest
   ========================================================================== */
if (typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', () => {
    if (!document.getElementById('login-form')) {
      return;
    }
    const repo = new StorageRepository(window.localStorage);
    const authService = new AuthService(repo, window.sessionStorage);
    const journalService = new JournalService(repo);
    const app = new AppController(repo, authService, journalService);
    app.init();
  });
}

if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    SecurityUtils,
    StorageRepository,
    AuthService,
    JournalService,
    SignaturePadController,
    AppController
  };
}
