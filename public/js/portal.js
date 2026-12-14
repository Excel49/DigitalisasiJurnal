'use strict';

/**
 * Portal Jurnal PKL: SMK Prakarya Internasional Bandung (Laravel Client Module)
 * - Sakelar Tema Terang / Gelap (Light & Dark Mode)
 * - Toggle Kata Sandi Login
 * - Multi-Kegiatan Dinamis (+ Tambah Kegiatan / Hapus Kegiatan) + Wajib Foto per Kegiatan
 * - Auto-Draft sessionStorage pada Form Input Harian Siswa
 * - Layar Pratinjau Terkunci On-the-Spot lengkap Pratinjau Foto + Tombol Kembali (tanpa mereset isian/file)
 * - SignaturePadController (Pointer Events, resolusi internal 400x180 px, touch-action: none)
 * - Modal Aksi (Soft-Delete Siswa, Setujui Final / Minta Revisi Guru, Zoom TTD & Foto Kegiatan)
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
  /* 0a. Sakelar Tema Terang / Gelap (R-21, R-34) */
  const themeKey = 'smkpi_theme';
  const syncThemeButtons = () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', String(isDark));
      const labelSpan = btn.querySelector('[data-theme-label]');
      if (labelSpan) {
        labelSpan.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
      }
    });
  };

  syncThemeButtons();
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      const next = cur === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try { window.localStorage.setItem(themeKey, next); } catch (_err) {}
      syncThemeButtons();
    });
  });

  /* 0b. Loading State Formulir Sinkron & Anti Klik Ganda (R-27) */
  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.method || '').toUpperCase() === 'GET') return;

    const submitBtn = e.submitter || form.querySelector('button[type="submit"]');
    if (submitBtn && !submitBtn.disabled) {
      submitBtn.setAttribute('aria-busy', 'true');
      const textNode = submitBtn.querySelector('span') || submitBtn;
      const orig = (textNode.textContent || '').trim();
      if (orig && !submitBtn.dataset.loadingApplied) {
        submitBtn.dataset.loadingApplied = '1';
        textNode.textContent = 'Memproses...';
      }
      window.setTimeout(() => { submitBtn.disabled = true; }, 0);
    }
  });

  /* 0. Burger Menu (Sidebar Desktop Collapse & Mobile Drawer) + Dropdown Profil Kanan Atas */
  const appShell = document.getElementById('app-shell');
  const burgerBtn = document.getElementById('burger-toggle-btn');
  const sidebarBackdrop = document.getElementById('sidebar-backdrop');
  const sidebarCloseMobile = document.getElementById('sidebar-close-mobile');
  const sidebarStateKey = 'smkpi_sidebar_collapsed';

  if (appShell && burgerBtn) {
    const isMobileViewport = () => window.matchMedia('(max-width: 960px)').matches;

    if (!isMobileViewport() && window.localStorage.getItem(sidebarStateKey) === '1') {
      appShell.classList.add('sidebar-collapsed');
      burgerBtn.setAttribute('aria-expanded', 'false');
    }

    const closeMobileSidebar = () => {
      appShell.classList.remove('sidebar-mobile-open');
      if (sidebarBackdrop) sidebarBackdrop.classList.add('hidden');
      burgerBtn.setAttribute('aria-expanded', 'false');
    };

    burgerBtn.addEventListener('click', () => {
      if (isMobileViewport()) {
        const willOpen = !appShell.classList.contains('sidebar-mobile-open');
        appShell.classList.toggle('sidebar-mobile-open', willOpen);
        if (sidebarBackdrop) sidebarBackdrop.classList.toggle('hidden', !willOpen);
        burgerBtn.setAttribute('aria-expanded', String(willOpen));
      } else {
        const collapsed = appShell.classList.toggle('sidebar-collapsed');
        window.localStorage.setItem(sidebarStateKey, collapsed ? '1' : '0');
        burgerBtn.setAttribute('aria-expanded', String(!collapsed));
      }
    });

    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', closeMobileSidebar);
    }
    if (sidebarCloseMobile) {
      sidebarCloseMobile.addEventListener('click', closeMobileSidebar);
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && appShell.classList.contains('sidebar-mobile-open')) {
        closeMobileSidebar();
      }
    });
  }

  const profileBtn = document.getElementById('profile-menu-btn');
  const profileDropdown = document.getElementById('profile-dropdown');
  if (profileBtn && profileDropdown) {
    const closeProfileDropdown = () => {
      profileDropdown.classList.add('hidden');
      profileBtn.setAttribute('aria-expanded', 'false');
    };

    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isHidden = profileDropdown.classList.toggle('hidden');
      profileBtn.setAttribute('aria-expanded', String(!isHidden));
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('.topbar-profile-wrap')) {
        closeProfileDropdown();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeProfileDropdown();
    });
  }

  /* Pembersih Auto-Draft setelah Submit Jurnal Berhasil (ketika redirect ke Dashboard) */
  const draftCleaner = document.getElementById('draft-cleaner');
  if (draftCleaner && draftCleaner.dataset.userId) {
    window.sessionStorage.removeItem(`smkpi_laravel_multidraft_${draftCleaner.dataset.userId}`);
  }

  /* Pratinjau Foto Profil pada Halaman Pengaturan Profil */
  const profilePhotoInput = document.getElementById('profile-photo-input');
  const profileAvatarPreview = document.getElementById('profile-avatar-preview');
  const profileAvatarInitials = document.getElementById('profile-avatar-initials');
  if (profilePhotoInput && profileAvatarPreview) {
    profilePhotoInput.addEventListener('change', () => {
      const file = profilePhotoInput.files && profilePhotoInput.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (ev) => {
        profileAvatarPreview.src = ev.target.result;
        profileAvatarPreview.classList.remove('hidden');
        if (profileAvatarInitials) profileAvatarInitials.classList.add('hidden');
      };
      reader.readAsDataURL(file);
    });
  }

  /* 1. Toggle Password pada Halaman Login & Halaman Profil */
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

  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePassword);
      if (!target) return;
      const isHidden = target.type === 'password';
      target.type = isHidden ? 'text' : 'password';
      btn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
      btn.setAttribute('aria-pressed', String(isHidden));
    });
  });

  /* 2. Form Siswa: Multi-Kegiatan + Multi-Foto Wajib + Auto-Draft + Pratinjau Terkunci + Signature Pad */
  const journalForm = document.getElementById('journal-form');
  if (journalForm) {
    const userId = journalForm.dataset.userId || 'anon';
    const isEditMode = journalForm.dataset.editMode === '1';
    const hasServerDraft = journalForm.dataset.serverDraft === '1';
    const hasOldInput = journalForm.dataset.hasOld === '1';
    const shouldClearDraft = journalForm.dataset.clearDraft === '1';
    const draftKey = `smkpi_laravel_multidraft_${userId}`;

    if (shouldClearDraft) {
      window.sessionStorage.removeItem(draftKey);
    }

    const fieldTanggal = document.getElementById('field-tanggal');
    const activitiesContainer = document.getElementById('activities-container');
    const activityTemplate = document.getElementById('activity-row-template');
    const btnAddActivity = document.getElementById('btn-add-activity');
    const fieldReason = document.getElementById('field-reason');
    const fieldPemdisName = document.getElementById('field-pemdis-name');
    const hiddenSigInput = document.getElementById('field-signature-data');

    const draftBadge = document.getElementById('draft-indicator');
    const formError = document.getElementById('client-form-error');
    const formErrorText = document.getElementById('client-form-error-text');
    const btnFocusInvalid = document.getElementById('btn-focus-invalid-field');
    const btnCloseFormPopup = document.getElementById('btn-close-form-popup');
    const previewError = document.getElementById('client-preview-error');
    const previewErrorText = document.getElementById('client-preview-error-text');
    const btnClosePreviewPopup = document.getElementById('btn-close-preview-popup');
    const vstep1 = document.getElementById('vstep-1');
    const vstep2 = document.getElementById('vstep-2');
    let lastInvalidTarget = null;

    const showFormPopup = (message, targetEl = null) => {
      if (!formError) return;
      if (formErrorText) {
        formErrorText.textContent = message;
      } else {
        formError.textContent = message;
      }
      lastInvalidTarget = targetEl;
      if (btnFocusInvalid) {
        btnFocusInvalid.classList.toggle('hidden', !targetEl);
      }
      if (targetEl) {
        targetEl.classList.add('input-invalid-pulse');
        setTimeout(() => targetEl.classList.remove('input-invalid-pulse'), 2200);
      }
      formError.classList.remove('hidden', 'popup-shake');
      void formError.offsetWidth;
      formError.classList.add('popup-shake');
      formError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const showPreviewPopup = (message) => {
      if (!previewError) return;
      if (previewErrorText) {
        previewErrorText.textContent = message;
      } else {
        previewError.textContent = message;
      }
      previewError.classList.remove('hidden', 'popup-shake');
      void previewError.offsetWidth;
      previewError.classList.add('popup-shake');
      previewError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    if (btnCloseFormPopup && formError) {
      btnCloseFormPopup.addEventListener('click', () => formError.classList.add('hidden'));
    }
    if (btnClosePreviewPopup && previewError) {
      btnClosePreviewPopup.addEventListener('click', () => previewError.classList.add('hidden'));
    }
    if (btnFocusInvalid) {
      btnFocusInvalid.addEventListener('click', () => {
        if (lastInvalidTarget) {
          lastInvalidTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (typeof lastInvalidTarget.focus === 'function') {
            lastInvalidTarget.focus({ preventScroll: true });
          }
        }
      });
    }

    const formStepBox = document.getElementById('step-form-box');
    const previewStepBox = document.getElementById('step-preview-box');
    const btnSaveDraft = document.getElementById('btn-save-draft');
    const btnSubmitRevisionDirect = document.getElementById('btn-submit-revision-direct');
    const btnToPreview = document.getElementById('btn-to-preview');
    const btnBackToForm = document.getElementById('btn-back-to-form');
    const btnClearSig = document.getElementById('btn-clear-signature');
    const btnSubmitSigned = document.getElementById('btn-submit-signed');
    const sigCanvas = document.getElementById('signature-canvas');
    const sigStatus = document.getElementById('signature-status');

    const getCards = () => Array.from(activitiesContainer.querySelectorAll('.activity-entry-card'));

    const updateCardPhotoCount = (card) => {
      const badge = card.querySelector('.photo-count-badge');
      if (!badge) return;
      const existingCount = card.querySelectorAll('.existing-photo-chip').length;
      const newCount = Array.isArray(card._selectedFiles)
        ? card._selectedFiles.length
        : ((card.querySelector('[data-field="photos"]')?.files?.length) || 0);
      const total = existingCount + newCount;
      badge.textContent = `${total} foto dipilih`;
      badge.classList.toggle('valid', total >= 1);
    };

    const reindexActivities = () => {
      const cards = getCards();
      cards.forEach((card, idx) => {
        const titleEl = card.querySelector('.activity-entry-title');
        if (titleEl) titleEl.textContent = `Kegiatan #${idx + 1}`;

        const removeBtn = card.querySelector('.btn-remove-activity');
        if (removeBtn) {
          removeBtn.classList.toggle('hidden', cards.length <= 1);
        }

        card.querySelectorAll('[data-field]').forEach((input) => {
          const fieldName = input.dataset.field;
          const isArray = input.dataset.arrayField === '1';
          input.name = isArray
            ? `activities[${idx}][${fieldName}][]`
            : `activities[${idx}][${fieldName}]`;

          if (input.type !== 'hidden') {
            const fieldId = `act-${idx}-${fieldName}`;
            input.id = fieldId;
            const pairedLabel = card.querySelector(`[data-label-for="${fieldName}"]`);
            if (pairedLabel) {
              pairedLabel.setAttribute('for', fieldId);
            }
          }
        });
      });
    };

    const updateCardCharCounter = (card) => {
      const uraianEl = card.querySelector('[data-field="uraian"]');
      const counterEl = card.querySelector('.char-counter');
      if (!uraianEl || !counterEl) return;
      const len = (uraianEl.value || '').trim().length;
      counterEl.textContent = `${len} / min. 10 karakter`;
      counterEl.classList.toggle('valid', len >= 10);
    };

    const saveDraft = () => {
      if (isEditMode || hasServerDraft) return;
      const items = getCards().map((card) => ({
        kategori: card.querySelector('[data-field="kategori"]').value,
        jam_mulai: card.querySelector('[data-field="jam_mulai"]').value,
        jam_selesai: card.querySelector('[data-field="jam_selesai"]').value,
        uraian: card.querySelector('[data-field="uraian"]').value,
        kendala: card.querySelector('[data-field="kendala"]').value
      }));

      const payload = {
        tanggal: fieldTanggal.value,
        activities: items
      };
      window.sessionStorage.setItem(draftKey, JSON.stringify(payload));
      if (draftBadge) draftBadge.classList.remove('hidden');
    };

    const syncInputFiles = (fileInput, filesArray) => {
      if (typeof DataTransfer === 'undefined') return;
      const dt = new DataTransfer();
      filesArray.forEach((f) => dt.items.add(f));
      fileInput.files = dt.files;
    };

    const renderNewPhotoChips = (card) => {
      const grid = card.querySelector('.multi-photo-grid');
      const fileInput = card.querySelector('[data-field="photos"]');
      if (!grid || !fileInput) return;

      grid.querySelectorAll('.new-photo-chip').forEach((el) => el.remove());

      const files = card._selectedFiles || [];
      files.forEach((entry, fIdx) => {
        const chip = document.createElement('div');
        chip.className = 'photo-chip new-photo-chip';

        const img = document.createElement('img');
        img.src = entry.dataUrl || '';
        img.dataset.photoSrc = entry.dataUrl || '';
        img.alt = entry.file.name || `Foto Baru #${fIdx + 1}`;
        chip.appendChild(img);

        const footer = document.createElement('div');
        footer.className = 'photo-chip-footer';

        const label = document.createElement('span');
        label.textContent = `Baru #${fIdx + 1}`;
        footer.appendChild(label);

        const rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.className = 'photo-chip-remove';
        rmBtn.title = 'Hapus foto ini';
        rmBtn.setAttribute('aria-label', 'Hapus foto ini');
        rmBtn.innerHTML = '&times;';
        rmBtn.addEventListener('click', () => {
          card._selectedFiles.splice(fIdx, 1);
          syncInputFiles(fileInput, card._selectedFiles.map((it) => it.file));
          renderNewPhotoChips(card);
          updateCardPhotoCount(card);
        });
        footer.appendChild(rmBtn);

        chip.appendChild(footer);
        grid.appendChild(chip);
      });

      updateCardPhotoCount(card);
    };

    const wireActivityCard = (card) => {
      card._selectedFiles = [];
      updateCardCharCounter(card);

      card.querySelectorAll('input:not([type="file"]), select, textarea').forEach((el) => {
        el.addEventListener('input', () => {
          updateCardCharCounter(card);
          saveDraft();
        });
      });

      // Tombol hapus foto lama (saat mode edit)
      card.querySelectorAll('.existing-photo-chip .photo-chip-remove').forEach((rmBtn) => {
        rmBtn.addEventListener('click', () => {
          const chip = rmBtn.closest('.existing-photo-chip');
          if (chip) chip.remove();
          reindexActivities();
          updateCardPhotoCount(card);
        });
      });

      const fileInput = card.querySelector('[data-field="photos"]');
      if (fileInput) {
        fileInput.addEventListener('change', () => {
          const picked = Array.from(fileInput.files || []);
          if (picked.length === 0) {
            syncInputFiles(fileInput, card._selectedFiles.map((it) => it.file));
            return;
          }

          if (typeof DataTransfer === 'undefined') {
            // Fallback browser tanpa DataTransfer: ganti seluruh daftar file baru
            card._selectedFiles = [];
            let pending = picked.length;
            picked.forEach((file) => {
              const reader = new FileReader();
              reader.onload = (ev) => {
                card._selectedFiles.push({ file, dataUrl: ev.target.result });
                pending -= 1;
                if (pending === 0) renderNewPhotoChips(card);
              };
              reader.readAsDataURL(file);
            });
            return;
          }

          const existingCount = card.querySelectorAll('.existing-photo-chip').length;
          const remainingSlots = Math.max(0, 10 - existingCount - card._selectedFiles.length);
          const toAdd = picked.slice(0, remainingSlots).filter((f) => !card._selectedFiles.some(
            (cur) => cur.file.name === f.name && cur.file.size === f.size && cur.file.lastModified === f.lastModified
          ));

          if (toAdd.length === 0) {
            syncInputFiles(fileInput, card._selectedFiles.map((it) => it.file));
            return;
          }

          let pending = toAdd.length;
          toAdd.forEach((file) => {
            const reader = new FileReader();
            reader.onload = (ev) => {
              card._selectedFiles.push({ file, dataUrl: ev.target.result });
              pending -= 1;
              if (pending === 0) {
                syncInputFiles(fileInput, card._selectedFiles.map((it) => it.file));
                renderNewPhotoChips(card);
              }
            };
            reader.readAsDataURL(file);
          });
        });
      }

      updateCardPhotoCount(card);

      const removeBtn = card.querySelector('.btn-remove-activity');
      if (removeBtn) {
        removeBtn.addEventListener('click', () => {
          if (getCards().length <= 1) return;
          card.remove();
          reindexActivities();
          saveDraft();
        });
      }
    };

    const addActivityRow = (prefill = null) => {
      const fragment = activityTemplate.content.cloneNode(true);
      const card = fragment.querySelector('.activity-entry-card');
      if (prefill) {
        if (prefill.kategori) card.querySelector('[data-field="kategori"]').value = prefill.kategori;
        if (prefill.jam_mulai) card.querySelector('[data-field="jam_mulai"]').value = prefill.jam_mulai;
        if (prefill.jam_selesai) card.querySelector('[data-field="jam_selesai"]').value = prefill.jam_selesai;
        if (typeof prefill.uraian === 'string') card.querySelector('[data-field="uraian"]').value = prefill.uraian;
        if (typeof prefill.kendala === 'string') card.querySelector('[data-field="kendala"]').value = prefill.kendala;
      }
      activitiesContainer.appendChild(card);
      wireActivityCard(card);
      reindexActivities();
    };

    // Wire kartu awal yang dirender oleh Blade
    getCards().forEach((c) => wireActivityCard(c));
    reindexActivities();

    // Pulihkan draft sessionStorage hanya jika bukan mode edit, tidak ada old() server, dan belum ada server draft
    if (!isEditMode && !hasOldInput && !hasServerDraft) {
      const rawDraft = window.sessionStorage.getItem(draftKey);
      if (rawDraft) {
        try {
          const d = JSON.parse(rawDraft);
          if (d.tanggal) fieldTanggal.value = d.tanggal;
          if (Array.isArray(d.activities) && d.activities.length > 0) {
            activitiesContainer.innerHTML = '';
            d.activities.forEach((act) => addActivityRow(act));
          }
          if (draftBadge) draftBadge.classList.remove('hidden');
        } catch (_err) {}
      }
    }

    fieldTanggal.addEventListener('input', saveDraft);
    btnAddActivity.addEventListener('click', () => {
      addActivityRow();
      saveDraft();
    });

    const sigPad = new SignaturePadController(sigCanvas, (hasInk) => {
      sigStatus.textContent = hasInk
        ? 'Tanda tangan terdeteksi, siap disahkan'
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

    const validateFinalActivities = () => {
      formError.classList.add('hidden');

      const tanggal = fieldTanggal.value.trim();
      if (!tanggal) {
        showFormPopup('Tanggal pelaksanaan PKL belum diisi.', fieldTanggal);
        return null;
      }

      const cards = getCards();
      if (cards.length === 0) {
        showFormPopup('Minimal harus terdapat 1 kegiatan.');
        return null;
      }

      const parsedItems = [];
      for (let i = 0; i < cards.length; i += 1) {
        const num = i + 1;
        const card = cards[i];
        const kategori = card.querySelector('[data-field="kategori"]').value.trim();
        const jamMulaiEl = card.querySelector('[data-field="jam_mulai"]');
        const jamSelesaiEl = card.querySelector('[data-field="jam_selesai"]');
        const uraianEl = card.querySelector('[data-field="uraian"]');
        const photoInputEl = card.querySelector('[data-field="photos"]');
        const jamMulai = jamMulaiEl.value.trim();
        const jamSelesai = jamSelesaiEl.value.trim();
        const uraian = uraianEl.value.trim();
        const kendala = card.querySelector('[data-field="kendala"]').value.trim();

        const sMin = timeToMinutes(jamMulai);
        const eMin = timeToMinutes(jamSelesai);
        if (sMin === null || eMin === null || eMin <= sMin) {
          showFormPopup(`Jam selesai pada Kegiatan #${num} wajib lebih besar dari jam mulai.`, jamSelesaiEl);
          return null;
        }

        if (uraian.length < 10) {
          showFormPopup(`Uraian pada Kegiatan #${num} belum lengkap (minimal 10 karakter).`, uraianEl);
          return null;
        }

        const photoSrcs = [];
        card.querySelectorAll('.existing-photo-chip img, .new-photo-chip img').forEach((imgEl) => {
          const src = imgEl.dataset.photoSrc || imgEl.src || '';
          if (src) photoSrcs.push(src);
        });

        if (photoSrcs.length === 0) {
          showFormPopup(`Foto dokumentasi pada Kegiatan #${num} belum diunggah (minimal 1 foto).`, photoInputEl || card);
          return null;
        }

        if (photoSrcs.length > 10) {
          showFormPopup(`Jumlah foto pada Kegiatan #${num} melebihi batas maksimal 10 foto.`, photoInputEl || card);
          return null;
        }

        parsedItems.push({
          num,
          kategori,
          jamMulai,
          jamSelesai,
          uraian,
          kendala,
          photoSrcs
        });
      }

      const reason = fieldReason ? fieldReason.value.trim() : '';
      if (isEditMode && !reason) {
        showFormPopup('Alasan perubahan / perbaikan jurnal wajib diisi.', fieldReason);
        return null;
      }

      return { tanggal, parsedItems, reason };
    };

    if (btnSaveDraft) {
      btnSaveDraft.addEventListener('click', () => {
        formError.classList.add('hidden');

        const tanggal = fieldTanggal.value.trim();
        if (!tanggal) {
          showFormPopup('Tanggal pelaksanaan PKL belum diisi.', fieldTanggal);
          return;
        }

        const cards = getCards();
        if (cards.length === 0) {
          showFormPopup('Minimal harus terdapat 1 kegiatan untuk disimpan ke draft.');
          return;
        }

        for (let i = 0; i < cards.length; i += 1) {
          const num = i + 1;
          const uraianEl = cards[i].querySelector('[data-field="uraian"]');
          const uraian = (uraianEl?.value || '').trim();
          if (!uraian) {
            showFormPopup(`Tuliskan minimal catatan singkat pada Kegiatan #${num} sebelum menyimpan draft.`, uraianEl);
            return;
          }
        }

        if (journalForm.dataset.draftAction) {
          journalForm.action = journalForm.dataset.draftAction;
        }
        hiddenSigInput.value = '';
        btnSaveDraft.disabled = true;
        btnSaveDraft.setAttribute('aria-busy', 'true');
        const labelEl = btnSaveDraft.querySelector('span') || btnSaveDraft;
        labelEl.textContent = 'Menyimpan Draft...';
        journalForm.submit();
      });
    }

    if (btnSubmitRevisionDirect) {
      btnSubmitRevisionDirect.addEventListener('click', () => {
        const validated = validateFinalActivities();
        if (!validated) return;

        if (journalForm.dataset.submitAction) {
          journalForm.action = journalForm.dataset.submitAction;
        }
        hiddenSigInput.value = '';
        btnSubmitRevisionDirect.disabled = true;
        btnSubmitRevisionDirect.setAttribute('aria-busy', 'true');
        const labelEl = btnSubmitRevisionDirect.querySelector('span') || btnSubmitRevisionDirect;
        labelEl.textContent = 'Mengirim Perbaikan...';
        journalForm.submit();
      });
    }

    btnToPreview.addEventListener('click', () => {
      const validated = validateFinalActivities();
      if (!validated) return;
      const { tanggal, parsedItems, reason } = validated;

      // Render dokumen pratinjau read-only secara aman (DOM API + textContent)
      const totalPhotos = parsedItems.reduce((acc, it) => acc + it.photoSrcs.length, 0);
      document.getElementById('prev-tanggal').textContent = `${formatDateId(tanggal)} (${parsedItems.length} Kegiatan • ${totalPhotos} Foto)`;
      const prevActivitiesWrap = document.getElementById('prev-activities-list');
      prevActivitiesWrap.innerHTML = '';

      parsedItems.forEach((item) => {
        const block = document.createElement('div');
        block.className = 'activity-display-block';

        const left = document.createElement('div');
        left.className = 'activity-display-text';

        const head = document.createElement('div');
        head.className = 'activity-display-head';
        head.textContent = `Kegiatan #${item.num} • ${item.jamMulai} – ${item.jamSelesai} • ${item.kategori}`;
        left.appendChild(head);

        const pUraian = document.createElement('p');
        pUraian.className = 'preserve-lines';
        pUraian.textContent = item.uraian;
        left.appendChild(pUraian);

        if (item.kendala) {
          const pKendala = document.createElement('p');
          pKendala.className = 'preserve-lines';
          pKendala.textContent = `Kendala: ${item.kendala}`;
          left.appendChild(pKendala);
        }

        block.appendChild(left);

        if (item.photoSrcs.length > 0) {
          const gallery = document.createElement('div');
          gallery.className = 'preview-photos-strip';
          item.photoSrcs.forEach((src, pIdx) => {
            const img = document.createElement('img');
            img.className = 'activity-photo-thumb';
            img.src = src;
            img.alt = `Foto #${pIdx + 1} Kegiatan #${item.num}`;
            gallery.appendChild(img);
          });
          block.appendChild(gallery);
        }

        prevActivitiesWrap.appendChild(block);
      });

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
      if (vstep1) {
        vstep1.classList.remove('is-current');
        vstep1.classList.add('is-done');
      }
      if (vstep2) {
        vstep2.classList.add('is-current');
      }
      previewStepBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    btnBackToForm.addEventListener('click', () => {
      previewStepBox.classList.add('hidden');
      formStepBox.classList.remove('hidden');
      previewError.classList.add('hidden');
      if (vstep1) {
        vstep1.classList.add('is-current');
        vstep1.classList.remove('is-done');
      }
      if (vstep2) {
        vstep2.classList.remove('is-current');
      }
    });

    btnClearSig.addEventListener('click', () => {
      sigPad.clear();
      hiddenSigInput.value = '';
    });

    btnSubmitSigned.addEventListener('click', () => {
      previewError.classList.add('hidden');

      if (fieldPemdisName.value.trim().length < 2) {
        showPreviewPopup('Nama Pembimbing Perusahaan (Pemdis) belum diisi.');
        fieldPemdisName.focus();
        return;
      }

      if (!sigPad.hasSignature()) {
        showPreviewPopup('Tanda tangan digital Pemdis wajib dibubuhkan pada kotak tanda tangan.');
        return;
      }

      if (journalForm.dataset.submitAction) {
        journalForm.action = journalForm.dataset.submitAction;
      }
      hiddenSigInput.value = sigPad.toDataURL();
      btnSubmitSigned.disabled = true;
      btnSubmitSigned.setAttribute('aria-busy', 'true');
      journalForm.submit();
    });
  }

  /* 3. Modal Global (Soft-Delete Siswa, Validasi Guru, & Zoom TTD / Foto Kegiatan + Unduh Foto) */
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
    const modalImgLoading = document.getElementById('modal-img-loading');
    const modalImgError = document.getElementById('modal-img-error');
    const modalError = document.getElementById('modal-error');
    const modalSubmitBtn = document.getElementById('modal-confirm-btn');
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    const modalDownloadBtn = document.getElementById('modal-download-btn');
    const modalCloseX = document.getElementById('modal-close-x');

    let isNoteRequired = false;
    let lastModalTrigger = null;

    const closeModal = () => {
      modal.classList.add('hidden');
      modalError.classList.add('hidden');
      if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
        lastModalTrigger.focus();
      }
    };

    if (modalSigImg) {
      modalSigImg.addEventListener('load', () => {
        if (modalImgLoading) modalImgLoading.classList.add('hidden');
        if (modalImgError) modalImgError.classList.add('hidden');
        modalSigImg.classList.remove('hidden');
      });
      modalSigImg.addEventListener('error', () => {
        if (!modalSigImg.getAttribute('src')) return;
        if (modalImgLoading) modalImgLoading.classList.add('hidden');
        modalSigImg.classList.add('hidden');
        if (modalImgError) modalImgError.classList.remove('hidden');
      });
    }

    modalCloseX.addEventListener('click', closeModal);
    modalCancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
      if (modal.classList.contains('hidden')) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closeModal();
        return;
      }
      if (e.key === 'Tab') {
        const focusables = Array.from(
          modal.querySelectorAll('a[href]:not(.hidden), button:not([disabled]):not(.hidden), textarea:not([disabled]), input:not([type="hidden"]):not([disabled])')
        ).filter((el) => el.offsetParent !== null);
        if (focusables.length === 0) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-modal-type]');
      if (!trigger) return;

      lastModalTrigger = trigger;
      const type = trigger.dataset.modalType;
      modalError.classList.add('hidden');
      modalNoteInput.value = '';

      if (type === 'zoom-sig' || type === 'zoom-photo') {
        modalTitle.textContent = type === 'zoom-sig'
          ? `Tanda Tangan Pemdis: ${trigger.dataset.pemdis || ''}`
          : (trigger.dataset.caption || 'Foto Dokumentasi Kegiatan');
        modalDesc.textContent = '';
        modalNoteGroup.classList.add('hidden');
        modalSigWrap.classList.remove('hidden');
        if (modalImgError) modalImgError.classList.add('hidden');
        const imgSrc = trigger.dataset.src || '';
        if (imgSrc && !imgSrc.startsWith('data:image/')) {
          if (modalImgLoading) modalImgLoading.classList.remove('hidden');
          modalSigImg.classList.add('hidden');
        } else {
          if (modalImgLoading) modalImgLoading.classList.add('hidden');
          modalSigImg.classList.remove('hidden');
        }
        modalSigImg.src = imgSrc;
        modalSubmitBtn.classList.add('hidden');
        modalCancelBtn.textContent = 'Tutup';

        if (modalDownloadBtn) {
          const dlUrl = trigger.dataset.downloadUrl || '';
          if (type === 'zoom-photo' && dlUrl) {
            modalDownloadBtn.href = dlUrl;
            if (dlUrl.startsWith('data:image/')) {
              modalDownloadBtn.setAttribute('download', trigger.dataset.downloadName || 'foto-kegiatan.png');
            } else {
              modalDownloadBtn.removeAttribute('download');
            }
            modalDownloadBtn.classList.remove('hidden');
          } else {
            modalDownloadBtn.classList.add('hidden');
          }
        }

        modal.classList.remove('hidden');
        modalCancelBtn.focus();
        return;
      }

      if (modalDownloadBtn) modalDownloadBtn.classList.add('hidden');
      modalCancelBtn.textContent = 'Batal';
      modalSigWrap.classList.add('hidden');
      modalNoteGroup.classList.remove('hidden');
      modalSubmitBtn.classList.remove('hidden');
      let rawActionUrl = trigger.dataset.url || '';
      if (window.location.protocol === 'https:' && rawActionUrl.startsWith('http://')) {
        try {
          const parsedUrl = new URL(rawActionUrl);
          if (parsedUrl.host === window.location.host) {
            rawActionUrl = parsedUrl.pathname + parsedUrl.search;
          }
        } catch (_err) {}
      }
      modalForm.action = rawActionUrl;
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
        modalDesc.textContent = 'Jurnal akan disahkan sebagai Disetujui Final. Anda dapat menyertakan catatan evaluasi atau masukan opsional tanpa meminta siswa merevisi ulang.';
        modalNoteLabel.textContent = 'Catatan Evaluasi / Masukan Guru (Opsional)';
        modalNoteInput.name = 'guru_note';
        modalNoteInput.placeholder = 'Tambahkan catatan apresiasi atau masukan jika perlu...';
        modalSubmitBtn.textContent = 'Setujui Final';
        modalSubmitBtn.className = 'btn btn-success';
        isNoteRequired = false;
      } else if (type === 'guru-revise') {
        modalTitle.textContent = 'Minta Revisi Jurnal';
        modalDesc.textContent = 'Siswa akan memperbaiki uraian atau foto jurnal pada tanggal pelaksanaan asli tanpa perlu meminta tanda tangan ulang dari Pembimbing Perusahaan.';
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

  /* 4. Modul Absensi PKL (Deteksi Otomatis GPS Perangkat Tanpa Input Manual + Geofence Jarak + Selfie Kamera Depan) */
  const pklLocationForm = document.getElementById('pkl-location-form');
  const setupLatInput = document.getElementById('setup-lat');
  const setupLngInput = document.getElementById('setup-lng');
  const setupGpsBox = document.getElementById('setup-gps-box');
  const setupGpsTitle = document.getElementById('setup-gps-title');
  const btnDetectSetupGps = document.getElementById('btn-detect-setup-gps');
  const btnSaveSetupGps = document.getElementById('btn-save-setup-gps');
  const setupGpsFeedback = document.getElementById('setup-gps-feedback');

  if (pklLocationForm && setupLatInput && setupLngInput) {
    const detectSetupGps = () => {
      setupLatInput.value = '';
      setupLngInput.value = '';
      if (btnSaveSetupGps) btnSaveSetupGps.disabled = true;

      if (!navigator.geolocation) {
        if (setupGpsBox) setupGpsBox.className = 'gps-status-box is-outside';
        if (setupGpsTitle) setupGpsTitle.textContent = 'Perangkat Tidak Mendukung GPS';
        if (setupGpsFeedback) {
          setupGpsFeedback.textContent = 'Browser perangkat ini tidak mendukung deteksi GPS. Gunakan peramban ponsel dengan fitur Lokasi aktif.';
        }
        return;
      }

      if (setupGpsBox) setupGpsBox.className = 'gps-status-box is-pending';
      if (setupGpsTitle) setupGpsTitle.textContent = 'Mengambil koordinat GPS perangkat...';
      if (setupGpsFeedback) {
        setupGpsFeedback.textContent = 'Mohon tunggu sebentar dan pastikan Anda berada langsung di lokasi tempat PKL.';
      }
      if (btnDetectSetupGps) btnDetectSetupGps.disabled = true;

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const latStr = pos.coords.latitude.toFixed(6);
          const lngStr = pos.coords.longitude.toFixed(6);
          setupLatInput.value = latStr;
          setupLngInput.value = lngStr;

          if (setupGpsBox) setupGpsBox.className = 'gps-status-box is-valid';
          if (setupGpsTitle) {
            setupGpsTitle.textContent = `Titik GPS Terdeteksi: ${latStr}, ${lngStr}`;
          }
          if (setupGpsFeedback) {
            setupGpsFeedback.textContent = `Akurasi GPS perangkat ±${Math.round(pos.coords.accuracy)} m. Klik Simpan & Kunci Titik Lokasi PKL untuk mendaftarkan titik ini.`;
          }
          if (btnSaveSetupGps) btnSaveSetupGps.disabled = false;
          if (btnDetectSetupGps) btnDetectSetupGps.disabled = false;
        },
        (err) => {
          if (setupGpsBox) setupGpsBox.className = 'gps-status-box is-outside';
          if (setupGpsTitle) setupGpsTitle.textContent = 'Gagal Mendeteksi GPS Perangkat';
          if (setupGpsFeedback) {
            setupGpsFeedback.textContent = `Pesan perangkat: ${err.message}. Aktifkan GPS dan izinkan akses Lokasi pada browser, lalu klik Deteksi Ulang GPS Perangkat.`;
          }
          if (btnDetectSetupGps) btnDetectSetupGps.disabled = false;
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
      );
    };

    detectSetupGps();

    if (btnDetectSetupGps) {
      btnDetectSetupGps.addEventListener('click', detectSetupGps);
    }

    pklLocationForm.addEventListener('submit', (e) => {
      if (!setupLatInput.value.trim() || !setupLngInput.value.trim()) {
        e.preventDefault();
        if (setupGpsBox) setupGpsBox.className = 'gps-status-box is-outside';
        if (setupGpsTitle) setupGpsTitle.textContent = 'Titik GPS Belum Terdeteksi';
        if (setupGpsFeedback) {
          setupGpsFeedback.textContent = 'Aktifkan GPS perangkat dan klik Deteksi Ulang GPS Perangkat terlebih dahulu sebelum menyimpan.';
        }
      }
    });
  }

  const attActionCard = document.getElementById('attendance-action-card');
  const attForm = document.getElementById('attendance-checkin-form');
  if (attActionCard && attForm) {
    const targetLat = parseFloat(attActionCard.dataset.targetLat || '0');
    const targetLng = parseFloat(attActionCard.dataset.targetLng || '0');
    const targetRadius = parseInt(attActionCard.dataset.targetRadius || '150', 10);

    const attLatInput = document.getElementById('att-lat');
    const attLngInput = document.getElementById('att-lng');
    const attSelfieDataInput = document.getElementById('att-selfie-data');
    const gpsStatusBox = document.getElementById('gps-status-box');
    const gpsStatusTitle = document.getElementById('gps-status-title');
    const gpsStatusSub = document.getElementById('gps-status-sub');
    const btnRefreshGps = document.getElementById('btn-refresh-gps');

    const selfieVideo = document.getElementById('selfie-video');
    const selfiePreviewImg = document.getElementById('selfie-preview-img');
    const selfiePlaceholder = document.getElementById('selfie-placeholder');
    const selfieCanvas = document.getElementById('selfie-canvas');
    const btnStartCamera = document.getElementById('btn-start-camera');
    const btnCaptureSelfie = document.getElementById('btn-capture-selfie');
    const btnRetakeSelfie = document.getElementById('btn-retake-selfie');
    const selfieFileInput = document.getElementById('selfie-file-input');

    const attPopup = document.getElementById('attendance-inline-popup');
    const attPopupText = document.getElementById('attendance-popup-text');
    const btnSubmitAtt = document.getElementById('btn-submit-attendance');

    let mediaStream = null;
    let currentDistanceMeters = null;

    const haversineMeters = (lat1, lng1, lat2, lng2) => {
      const R = 6371000;
      const toRad = (deg) => (deg * Math.PI) / 180;
      const dLat = toRad(lat2 - lat1);
      const dLng = toRad(lng2 - lng1);
      const a = Math.sin(dLat / 2) ** 2
        + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
      return Math.round(2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
    };

    const showAttPopup = (msg) => {
      if (!attPopup || !attPopupText) return;
      attPopupText.textContent = msg;
      attPopup.classList.remove('hidden', 'popup-shake');
      void attPopup.offsetWidth;
      attPopup.classList.add('popup-shake');
      attPopup.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const detectAttendanceGps = () => {
      if (!navigator.geolocation) {
        gpsStatusBox.className = 'gps-status-box is-outside';
        gpsStatusTitle.textContent = 'Browser tidak mendukung GPS';
        gpsStatusSub.textContent = 'Gunakan peramban modern pada ponsel dengan fitur Lokasi/GPS aktif.';
        return;
      }

      gpsStatusBox.className = 'gps-status-box is-pending';
      gpsStatusTitle.textContent = 'Memeriksa posisi GPS Anda...';
      gpsStatusSub.textContent = 'Mohon tunggu sebentar, sistem sedang menghitung jarak ke titik tempat PKL.';

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const curLat = pos.coords.latitude;
          const curLng = pos.coords.longitude;
          attLatInput.value = curLat.toFixed(7);
          attLngInput.value = curLng.toFixed(7);

          currentDistanceMeters = haversineMeters(targetLat, targetLng, curLat, curLng);
          if (currentDistanceMeters <= targetRadius) {
            gpsStatusBox.className = 'gps-status-box is-valid';
            gpsStatusTitle.textContent = `Anda Berada di Area PKL (${currentDistanceMeters} meter)`;
            gpsStatusSub.textContent = `Memenuhi syarat radius maksimal ${targetRadius} m (akurasi GPS ±${Math.round(pos.coords.accuracy)} m).`;
          } else {
            gpsStatusBox.className = 'gps-status-box is-outside';
            gpsStatusTitle.textContent = `Di Luar Area PKL (${currentDistanceMeters} meter)`;
            gpsStatusSub.textContent = `Jarak Anda melebihi radius maksimal ${targetRadius} m. Silakan mendekat ke lokasi tempat PKL.`;
          }
        },
        (err) => {
          gpsStatusBox.className = 'gps-status-box is-outside';
          gpsStatusTitle.textContent = 'Lokasi GPS Belum Diizinkan / Tidak Terdeteksi';
          gpsStatusSub.textContent = `Pesan perangkat: ${err.message}. Izinkan akses Lokasi pada browser lalu klik Perbarui Lokasi GPS.`;
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
      );
    };

    detectAttendanceGps();
    if (btnRefreshGps) {
      btnRefreshGps.addEventListener('click', detectAttendanceGps);
    }

    const stopCameraStream = () => {
      if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
      }
    };

    if (btnStartCamera) {
      btnStartCamera.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          showAttPopup('Kamera langsung tidak didukung di browser ini. Gunakan tombol pilih foto kamera depan di bawahnya.');
          return;
        }
        try {
          stopCameraStream();
          mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false
          });
          selfieVideo.srcObject = mediaStream;
          selfieVideo.classList.remove('hidden');
          selfiePlaceholder.classList.add('hidden');
          selfiePreviewImg.classList.add('hidden');
          btnStartCamera.classList.add('hidden');
          btnCaptureSelfie.classList.remove('hidden');
          btnRetakeSelfie.classList.add('hidden');
        } catch (err) {
          showAttPopup(`Izin kamera ditolak atau tidak tersedia (${err.message}). Anda dapat memakai tombol ambil foto kamera depan di bawah.`);
        }
      });
    }

    if (btnCaptureSelfie) {
      btnCaptureSelfie.addEventListener('click', () => {
        const vw = selfieVideo.videoWidth || 480;
        const vh = selfieVideo.videoHeight || 360;
        selfieCanvas.width = vw;
        selfieCanvas.height = vh;
        const ctx = selfieCanvas.getContext('2d');
        ctx.drawImage(selfieVideo, 0, 0, vw, vh);

        const dataUrl = selfieCanvas.toDataURL('image/jpeg', 0.86);
        attSelfieDataInput.value = dataUrl;
        selfiePreviewImg.src = dataUrl;
        selfiePreviewImg.classList.remove('hidden');
        selfieVideo.classList.add('hidden');
        selfiePlaceholder.classList.add('hidden');

        btnCaptureSelfie.classList.add('hidden');
        btnRetakeSelfie.classList.remove('hidden');
        if (selfieFileInput) selfieFileInput.value = '';
        stopCameraStream();
      });
    }

    if (btnRetakeSelfie) {
      btnRetakeSelfie.addEventListener('click', () => {
        attSelfieDataInput.value = '';
        selfiePreviewImg.src = '';
        selfiePreviewImg.classList.add('hidden');
        selfiePlaceholder.classList.remove('hidden');
        btnRetakeSelfie.classList.add('hidden');
        btnStartCamera.classList.remove('hidden');
      });
    }

    if (selfieFileInput) {
      selfieFileInput.addEventListener('change', () => {
        const file = selfieFileInput.files && selfieFileInput.files[0];
        if (!file) return;
        stopCameraStream();
        attSelfieDataInput.value = '';
        const reader = new FileReader();
        reader.onload = (ev) => {
          selfiePreviewImg.src = ev.target.result;
          selfiePreviewImg.classList.remove('hidden');
          selfieVideo.classList.add('hidden');
          selfiePlaceholder.classList.add('hidden');
          btnCaptureSelfie.classList.add('hidden');
          btnStartCamera.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
      });
    }

    window.addEventListener('beforeunload', stopCameraStream);

    attForm.addEventListener('submit', (e) => {
      if (attPopup) attPopup.classList.add('hidden');

      if (!attLatInput.value || !attLngInput.value) {
        e.preventDefault();
        showAttPopup('Koordinat GPS Anda belum terdeteksi. Klik "Perbarui Lokasi GPS Saya" dan pastikan izin lokasi aktif.');
        return;
      }

      if (currentDistanceMeters !== null && currentDistanceMeters > targetRadius) {
        e.preventDefault();
        showAttPopup(`Anda berada di luar area PKL (${currentDistanceMeters} m > batas ${targetRadius} m). Absen hanya dapat dilakukan di lokasi PKL.`);
        return;
      }

      const hasCanvasSelfie = attSelfieDataInput.value.startsWith('data:image/');
      const hasFileSelfie = selfieFileInput && selfieFileInput.files && selfieFileInput.files.length > 0;
      if (!hasCanvasSelfie && !hasFileSelfie) {
        e.preventDefault();
        showAttPopup('Wajib mengambil foto selfie wajah terlebih dahulu untuk mencegah titip absen.');
        return;
      }

      if (btnSubmitAtt) btnSubmitAtt.disabled = true;
    });
  }
});
