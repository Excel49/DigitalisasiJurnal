'use strict';

/**
 * Portal Jurnal PKL — SMK Prakarya Internasional Bandung (Laravel Client Module)
 * - Toggle Kata Sandi Login
 * - Auto-Draft sessionStorage pada Form Input Harian Siswa
 * - Layar Pratinjau Terkunci On-the-Spot + Tombol Kembali (tanpa mereset isian)
 * - SignaturePadController (Pointer Events, resolusi internal 400x180 px, touch-action: none)
 * - Modal Aksi (Soft-Delete Siswa, Setujui Final / Minta Revisi Guru, Zoom TTD)
 */

class SignaturePadController {
  constructor(canvas, onChange = null) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');
    this.onChange = onChange;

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

  _getPoint(e) {
    const rect = this.canvas.getBoundingClientRect();
    const scaleX = rect.width ? this.canvas.width / rect.width : 1;
    const scaleY = rect.height ? this.canvas.height / rect.height : 1;
    return {
      x: (e.clientX - rect.left) * scaleX,
      y: (e.clientY - rect.top) * scaleY
    };
  }

  _bindEvents() {
    this.canvas.addEventListener('pointerdown', (e) => {
      e.preventDefault();
      if (this.isDrawing) return;
      this.isDrawing = true;
      this.activePointerId = e.pointerId;
      if (typeof this.canvas.setPointerCapture === 'function') {
        try { this.canvas.setPointerCapture(e.pointerId); } catch (_err) {}
      }
      const pt = this._getPoint(e);
      this.ctx.beginPath();
      this.ctx.moveTo(pt.x, pt.y);
    });

    this.canvas.addEventListener('pointermove', (e) => {
      if (!this.isDrawing || e.pointerId !== this.activePointerId) return;
      e.preventDefault();
      const pt = this._getPoint(e);
      this.ctx.lineTo(pt.x, pt.y);
      this.ctx.stroke();
      this.strokeCount += 1;
      if (this.onChange) this.onChange(this.hasSignature());
    });

    const stopStroke = (e) => {
      if (!this.isDrawing || e.pointerId !== this.activePointerId) return;
      this.isDrawing = false;
      this.activePointerId = null;
      this.ctx.closePath();
      if (typeof this.canvas.releasePointerCapture === 'function') {
        try { this.canvas.releasePointerCapture(e.pointerId); } catch (_err) {}
      }
    };

    this.canvas.addEventListener('pointerup', stopStroke);
    this.canvas.addEventListener('pointercancel', stopStroke);
  }

  clear() {
    this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    this._configureContext();
    this.strokeCount = 0;
    this.isDrawing = false;
    this.activePointerId = null;
    if (this.onChange) this.onChange(false);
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

document.addEventListener('DOMContentLoaded', () => {
  /* 1. Toggle Password pada Halaman Login */
  const togglePassBtn = document.getElementById('toggle-password');
  const loginPassInput = document.getElementById('login-password');
  if (togglePassBtn && loginPassInput) {
    togglePassBtn.addEventListener('click', () => {
      const isHidden = loginPassInput.type === 'password';
      loginPassInput.type = isHidden ? 'text' : 'password';
      togglePassBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
      togglePassBtn.setAttribute('aria-pressed', String(isHidden));
    });
  }

  /* 2. Form Siswa: Auto-Draft sessionStorage + Pratinjau Terkunci + Signature Pad */
  const journalForm = document.getElementById('journal-form');
  if (journalForm) {
    const userId = journalForm.dataset.userId || 'anon';
    const isEditMode = journalForm.dataset.editMode === '1';
    const hasOldInput = journalForm.dataset.hasOld === '1';
    const shouldClearDraft = journalForm.dataset.clearDraft === '1';
    const draftKey = `smkpi_laravel_draft_${userId}`;

    if (shouldClearDraft) {
      window.sessionStorage.removeItem(draftKey);
    }

    const fieldTanggal = document.getElementById('field-tanggal');
    const fieldKategori = document.getElementById('field-kategori');
    const fieldJamMulai = document.getElementById('field-jam-mulai');
    const fieldJamSelesai = document.getElementById('field-jam-selesai');
    const fieldUraian = document.getElementById('field-uraian');
    const fieldKendala = document.getElementById('field-kendala');
    const fieldReason = document.getElementById('field-reason');
    const fieldPemdisName = document.getElementById('field-pemdis-name');
    const hiddenSigInput = document.getElementById('field-signature-data');

    const charCounter = document.getElementById('uraian-char-count');
    const draftBadge = document.getElementById('draft-indicator');
    const formError = document.getElementById('client-form-error');
    const previewError = document.getElementById('client-preview-error');

    const formStepBox = document.getElementById('step-form-box');
    const previewStepBox = document.getElementById('step-preview-box');
    const btnToPreview = document.getElementById('btn-to-preview');
    const btnBackToForm = document.getElementById('btn-back-to-form');
    const btnClearSig = document.getElementById('btn-clear-signature');
    const btnSubmitSigned = document.getElementById('btn-submit-signed');
    const sigCanvas = document.getElementById('signature-canvas');
    const sigStatus = document.getElementById('signature-status');

    const updateCharCount = () => {
      const len = (fieldUraian.value || '').trim().length;
      charCounter.textContent = `${len} / min. 10 karakter`;
      charCounter.classList.toggle('valid', len >= 10);
    };

    // Pulihkan draft jika bukan mode edit dan tidak sedang membawa old() validasi server
    if (!isEditMode && !hasOldInput) {
      const rawDraft = window.sessionStorage.getItem(draftKey);
      if (rawDraft) {
        try {
          const d = JSON.parse(rawDraft);
          if (d.tanggal) fieldTanggal.value = d.tanggal;
          if (d.kategori) fieldKategori.value = d.kategori;
          if (d.jam_mulai) fieldJamMulai.value = d.jam_mulai;
          if (d.jam_selesai) fieldJamSelesai.value = d.jam_selesai;
          if (typeof d.uraian === 'string') fieldUraian.value = d.uraian;
          if (typeof d.kendala === 'string') fieldKendala.value = d.kendala;
          if (draftBadge) draftBadge.classList.remove('hidden');
        } catch (_err) {}
      }
    }
    updateCharCount();

    const saveDraft = () => {
      if (isEditMode) return;
      const payload = {
        tanggal: fieldTanggal.value,
        kategori: fieldKategori.value,
        jam_mulai: fieldJamMulai.value,
        jam_selesai: fieldJamSelesai.value,
        uraian: fieldUraian.value,
        kendala: fieldKendala.value
      };
      window.sessionStorage.setItem(draftKey, JSON.stringify(payload));
      if (draftBadge) draftBadge.classList.remove('hidden');
    };

    [fieldTanggal, fieldKategori, fieldJamMulai, fieldJamSelesai, fieldUraian, fieldKendala].forEach((el) => {
      if (!el) return;
      el.addEventListener('input', () => {
        updateCharCount();
        saveDraft();
      });
    });

    const sigPad = new SignaturePadController(sigCanvas, (hasInk) => {
      sigStatus.textContent = hasInk
        ? 'Tanda tangan terdeteksi — siap disahkan'
        : 'Silakan bubuhkan tanda tangan di dalam kotak';
      sigStatus.classList.toggle('has-ink', hasInk);
    });

    const timeToMinutes = (val) => {
      const m = /^(\d{2}):(\d{2})$/.exec((val || '').trim());
      if (!m) return null;
      return Number(m[1]) * 60 + Number(m[2]);
    };

    const formatDateId = (dateStr) => {
      const p = String(dateStr || '').split('-');
      return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : dateStr;
    };

    btnToPreview.addEventListener('click', () => {
      formError.classList.add('hidden');
      formError.textContent = '';

      const tanggal = fieldTanggal.value.trim();
      const kategori = fieldKategori.value.trim();
      const jamMulai = fieldJamMulai.value.trim();
      const jamSelesai = fieldJamSelesai.value.trim();
      const uraian = fieldUraian.value.trim();
      const kendala = fieldKendala.value.trim();
      const reason = fieldReason ? fieldReason.value.trim() : '';

      if (!tanggal) {
        formError.textContent = 'Tanggal kegiatan wajib diisi.';
        formError.classList.remove('hidden');
        return;
      }

      const sMin = timeToMinutes(jamMulai);
      const eMin = timeToMinutes(jamSelesai);
      if (sMin === null || eMin === null || eMin <= sMin) {
        formError.textContent = 'Jam selesai wajib lebih besar dari jam mulai.';
        formError.classList.remove('hidden');
        return;
      }

      if (uraian.length < 10) {
        formError.textContent = 'Uraian kegiatan wajib diisi minimal 10 karakter.';
        formError.classList.remove('hidden');
        return;
      }

      if (isEditMode && !reason) {
        formError.textContent = 'Alasan perubahan / perbaikan wajib diisi.';
        formError.classList.remove('hidden');
        return;
      }

      // Isi pratinjau read-only menggunakan textContent (aman dari XSS)
      document.getElementById('prev-waktu').textContent = `${formatDateId(tanggal)} • ${jamMulai} – ${jamSelesai}`;
      document.getElementById('prev-kategori').textContent = kategori;
      document.getElementById('prev-uraian').textContent = uraian;
      document.getElementById('prev-kendala').textContent = kendala || 'Tidak ada kendala.';

      const prevReasonRow = document.getElementById('prev-reason-row');
      if (prevReasonRow && isEditMode) {
        prevReasonRow.classList.remove('hidden');
        document.getElementById('prev-reason').textContent = reason;
      }

      previewError.classList.add('hidden');
      sigPad.clear();
      hiddenSigInput.value = '';

      formStepBox.classList.add('hidden');
      previewStepBox.classList.remove('hidden');
      previewStepBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    btnBackToForm.addEventListener('click', () => {
      // Seluruh nilai input tetap utuh pada DOM
      previewStepBox.classList.add('hidden');
      formStepBox.classList.remove('hidden');
      previewError.classList.add('hidden');
    });

    btnClearSig.addEventListener('click', () => {
      sigPad.clear();
      hiddenSigInput.value = '';
    });

    btnSubmitSigned.addEventListener('click', () => {
      previewError.classList.add('hidden');
      previewError.textContent = '';

      if (fieldPemdisName.value.trim().length < 2) {
        previewError.textContent = 'Nama Pembimbing Perusahaan (Pemdis) wajib diisi.';
        previewError.classList.remove('hidden');
        return;
      }

      if (!sigPad.hasSignature()) {
        previewError.textContent = 'Tanda tangan digital Pemdis wajib dibubuhkan sebelum menyetujui.';
        previewError.classList.remove('hidden');
        return;
      }

      hiddenSigInput.value = sigPad.toDataURL();
      journalForm.submit();
    });
  }

  /* 3. Modal Global (Soft-Delete Siswa, Validasi Guru, & Pratinjau TTD) */
  const modal = document.getElementById('app-modal');
  if (modal) {
    const modalTitle = document.getElementById('modal-title');
    const modalForm = document.getElementById('modal-action-form');
    const modalMethod = document.getElementById('modal-method');
    const modalDesc = document.getElementById('modal-desc');
    const modalNoteGroup = document.getElementById('modal-note-group');
    const modalNoteLabel = document.getElementById('modal-note-label');
    const modalNoteInput = document.getElementById('modal-note-input');
    const modalSigWrap = document.getElementById('modal-sig-wrap');
    const modalSigImg = document.getElementById('modal-sig-img');
    const modalError = document.getElementById('modal-error');
    const modalSubmitBtn = document.getElementById('modal-confirm-btn');
    const modalFooter = document.getElementById('modal-footer');

    let isNoteRequired = false;

    const closeModal = () => {
      modal.classList.add('hidden');
      modalError.classList.add('hidden');
    };

    document.getElementById('modal-close-x').addEventListener('click', closeModal);
    document.getElementById('modal-cancel-btn').addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-modal-type]');
      if (!trigger) return;

      const type = trigger.dataset.modalType;
      modalError.classList.add('hidden');
      modalNoteInput.value = '';

      if (type === 'zoom-sig') {
        modalTitle.textContent = `Tanda Tangan Pemdis — ${trigger.dataset.pemdis || ''}`;
        modalDesc.textContent = '';
        modalNoteGroup.classList.add('hidden');
        modalSigWrap.classList.remove('hidden');
        modalSigImg.src = trigger.dataset.src || '';
        modalSubmitBtn.classList.add('hidden');
        modal.classList.remove('hidden');
        return;
      }

      modalSigWrap.classList.add('hidden');
      modalNoteGroup.classList.remove('hidden');
      modalSubmitBtn.classList.remove('hidden');
      modalForm.action = trigger.dataset.url;
      modalMethod.value = 'PATCH';

      if (type === 'soft-delete') {
        modalTitle.textContent = 'Hapus Jurnal (Soft-Delete)';
        modalDesc.textContent = 'Jurnal akan dipindahkan ke Arsip Terhapus dan tercatat di log audit sistem (tidak dihapus permanen).';
        modalNoteLabel.innerHTML = 'Alasan Penghapusan <span class="req">*</span>';
        modalNoteInput.name = 'reason';
        modalNoteInput.placeholder = 'Tuliskan alasan penghapusan jurnal...';
        modalSubmitBtn.textContent = 'Arsipkan & Hapus';
        modalSubmitBtn.className = 'btn btn-danger';
        isNoteRequired = true;
      } else if (type === 'guru-approve') {
        modalTitle.textContent = 'Setujui Final Jurnal PKL';
        modalDesc.textContent = 'Jurnal akan disahkan dengan status Disetujui Final dan terkunci permanen bagi siswa.';
        modalNoteLabel.textContent = 'Catatan Guru Pembimbing (Opsional)';
        modalNoteInput.name = 'guru_note';
        modalNoteInput.placeholder = 'Tambahkan catatan apresiasi atau masukan jika perlu...';
        modalSubmitBtn.textContent = 'Setujui Final';
        modalSubmitBtn.className = 'btn btn-success';
        isNoteRequired = false;
      } else if (type === 'guru-revise') {
        modalTitle.textContent = 'Minta Revisi Jurnal';
        modalDesc.textContent = 'Siswa wajib memperbaiki isi jurnal dan meminta tanda tangan ulang dari Pembimbing Perusahaan.';
        modalNoteLabel.innerHTML = 'Catatan / Alasan Revisi <span class="req">*</span>';
        modalNoteInput.name = 'guru_note';
        modalNoteInput.placeholder = 'Jelaskan bagian yang perlu diperbaiki oleh siswa...';
        modalSubmitBtn.textContent = 'Kirim Permintaan Revisi';
        modalSubmitBtn.className = 'btn btn-warning';
        isNoteRequired = true;
      }

      modal.classList.remove('hidden');
      modalNoteInput.focus();
    });

    modalForm.addEventListener('submit', (e) => {
      if (isNoteRequired && modalNoteInput.value.trim() === '') {
        e.preventDefault();
        modalError.textContent = 'Kolom alasan / catatan wajib diisi.';
        modalError.classList.remove('hidden');
      }
    });
  }
});
