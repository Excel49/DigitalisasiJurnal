@extends('layouts.app')

@section('title', ($editingJournal ? 'Perbaikan Jurnal Revisi' : 'Input Jurnal Harian') . ' | Portal Jurnal PKL SMK PI')
@section('breadcrumb', $editingJournal ? 'Perbaikan Jurnal Revisi' : 'Input Jurnal Harian')

@section('content')
@php
  $isEdit = $editingJournal !== null;
  $activeDraft = (!$isEdit && isset($draftJournal)) ? $draftJournal : null;
  $hasServerDraft = $activeDraft !== null;

  $formAction = $isEdit
      ? route('siswa.journals.update', $editingJournal, false)
      : route('siswa.journals.store', [], false);
  $draftAction = route('siswa.journals.draft', [], false);

  $valTanggal = old(
      'tanggal',
      $isEdit
          ? $editingJournal->tanggal->format('Y-m-d')
          : ($hasServerDraft ? $activeDraft->tanggal->format('Y-m-d') : now()->format('Y-m-d'))
  );
  $valReason = old('reason', '');
  $valPemdis = old(
      'pemdis_name',
      $isEdit
          ? (string) ($editingJournal->pemdis_name ?? '')
          : ($hasServerDraft ? (string) ($activeDraft->pemdis_name ?? '') : '')
  );

  $oldActivities = old('activities');
  if (is_array($oldActivities) && count($oldActivities) > 0) {
      $initialActivities = array_values($oldActivities);
  } elseif ($isEdit && $editingJournal->current_activities->isNotEmpty()) {
      $initialActivities = $editingJournal->current_activities->map(fn ($act) => [
          'kategori' => $act->kategori,
          'jam_mulai' => $act->jam_mulai,
          'jam_selesai' => $act->jam_selesai,
          'uraian' => $act->uraian,
          'kendala' => $act->kendala ?? '',
          'existing_photo_paths' => $act->all_photo_paths,
      ])->all();
  } elseif ($hasServerDraft && $activeDraft->current_activities->isNotEmpty()) {
      $initialActivities = $activeDraft->current_activities->map(fn ($act) => [
          'kategori' => $act->kategori,
          'jam_mulai' => $act->jam_mulai,
          'jam_selesai' => $act->jam_selesai,
          'uraian' => $act->uraian,
          'kendala' => $act->kendala ?? '',
          'existing_photo_paths' => $act->all_photo_paths,
      ])->all();
  } else {
      $initialActivities = [[
          'kategori' => 'Praktik Industri / PKL',
          'jam_mulai' => '08:00',
          'jam_selesai' => '16:00',
          'uraian' => '',
          'kendala' => '',
          'existing_photo_paths' => [],
      ]];
  }
@endphp

<div class="page-header">
  <div>
    <h1>{{ $isEdit ? 'Perbaikan Jurnal Revisi' : 'Input Jurnal Kegiatan Harian' }}</h1>
    <p class="page-subtitle">
      {{ $user->nama }} ({{ $user->nomor_induk }}) &bull; {{ $user->kelas }} &bull; {{ $user->perusahaan }}
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
      </svg>
      <span>Lihat Riwayat Jurnal</span>
    </a>
  </div>
</div>

@if (!$isEdit)
  <!-- LANGKAH VISUAL 2 TAHAP INPUT JURNAL -->
  <div class="visual-steps-bar no-print" id="journal-steps-indicator" aria-label="Tahapan Pengisian Jurnal">
    <div class="visual-step-pill is-current" id="vstep-1">
      <span class="visual-step-num">1</span>
      <span>Isi Kegiatan (Bisa Simpan Draft)</span>
    </div>
    <div class="visual-step-arrow" aria-hidden="true">&rarr;</div>
    <div class="visual-step-pill" id="vstep-2">
      <span class="visual-step-num">2</span>
      <span>Pratinjau &amp; Tanda Tangan Pemdis</span>
    </div>
  </div>
@endif

<form
  id="journal-form"
  method="POST"
  action="{{ $formAction }}"
  data-submit-action="{{ $formAction }}"
  data-draft-action="{{ $draftAction }}"
  enctype="multipart/form-data"
  data-user-id="{{ $user->id }}"
  data-edit-mode="{{ $isEdit ? '1' : '0' }}"
  data-server-draft="{{ $hasServerDraft ? '1' : '0' }}"
  data-has-old="{{ session()->hasOldInput() ? '1' : '0' }}"
  data-clear-draft="{{ session('clear_draft') ? '1' : '0' }}"
  novalidate
>
  @csrf
  @if ($isEdit)
    @method('PUT')
  @endif
  <input type="hidden" name="signature_data" id="field-signature-data" value="">
  @if (!$isEdit)
    <input type="hidden" name="draft_id" id="field-draft-id" value="{{ $activeDraft?->id ?? '' }}">
  @endif

  <!-- SUB-VIEW A: FORM INPUT JURNAL HARIAN (MULTI-KEGIATAN + MULTI-FOTO WAJIB) -->
  <article id="step-form-box" class="card">
    <div class="card-header">
      <h2>
        @if ($isEdit)
          Formulir Revisi Jurnal
        @elseif ($hasServerDraft)
          Lanjutkan Draft Kegiatan Harian
        @else
          Rincian Kegiatan PKL Harian
        @endif
      </h2>
      @if ($hasServerDraft)
        <span class="badge badge-info">Draft Tersimpan di Server</span>
      @elseif (!$isEdit)
        <span id="draft-indicator" class="draft-badge hidden">Draft tersimpan otomatis</span>
      @endif
    </div>

    @if ($isEdit)
      <div class="alert alert-warning" role="status">
        <strong>Catatan Revisi Guru:</strong> {{ $editingJournal->guru_note ?? '-' }}
        <p class="small-text">
          Tanggal kegiatan terkunci pada hari pelaksanaan asli ({{ $editingJournal->formatted_hari_tanggal }}) dan tanda tangan Pembimbing Perusahaan ({{ $editingJournal->pemdis_name ?: '-' }}) tetap berlaku, sehingga Anda dapat langsung mengirim perbaikan ke Guru Pembimbing tanpa perlu meminta TTD ulang.
        </p>
      </div>
    @elseif ($hasServerDraft)
      <div class="alert alert-info" role="status">
        <strong>Draft Tersimpan ({{ $activeDraft->updated_at->format('d/m/Y H:i') }}):</strong>
        Rincian kegiatan dan foto yang sudah diunggah tersimpan aman. Anda dapat menambah kegiatan berikutnya, klik <strong>Simpan Draft Kegiatan</strong> lagi, atau klik <strong>Pratinjau &amp; Minta TTD Pemdis</strong> saat seluruh kegiatan hari ini selesai.
      </div>
    @endif

    <div class="form-group" style="max-width: 300px;">
      <label for="field-tanggal">Tanggal Pelaksanaan PKL <span class="req">*</span></label>
      @if ($isEdit)
        <input type="date" id="field-tanggal" name="tanggal" value="{{ $valTanggal }}" readonly class="input-readonly" required>
        <span class="small-muted">Tanggal dikunci sesuai hari pelaksanaan asli.</span>
      @else
        <input type="date" id="field-tanggal" name="tanggal" value="{{ $valTanggal }}" required>
      @endif
    </div>

    <div id="activities-container" class="activities-stack">
      @foreach ($initialActivities as $idx => $act)
        @php
          $rawExistingPaths = $act['existing_photo_paths'] ?? [];
          if (!is_array($rawExistingPaths)) {
              $rawExistingPaths = !empty($act['existing_photo_path']) ? [$act['existing_photo_path']] : [];
          }
          $existingItems = [];
          foreach ($rawExistingPaths as $ep) {
              $cleanEp = trim((string) $ep);
              if ($cleanEp !== '') {
                  $existingItems[] = [
                      'path' => $cleanEp,
                      'url' => str_starts_with($cleanEp, 'data:image/')
                          ? $cleanEp
                          : route('media.activity-photo', ['path' => $cleanEp]),
                  ];
              }
          }
        @endphp
        <div class="activity-entry-card">
          <div class="activity-entry-header">
            <span class="activity-entry-title">Kegiatan #{{ $idx + 1 }}</span>
            <button type="button" class="btn btn-danger btn-sm btn-remove-activity {{ count($initialActivities) <= 1 ? 'hidden' : '' }}">
              Hapus Kegiatan
            </button>
          </div>

          <div class="form-grid-3">
            <div class="form-group form-col-full-mobile">
              <label for="act-{{ $idx }}-kategori" data-label-for="kategori">Kategori Kegiatan <span class="req">*</span></label>
              <select id="act-{{ $idx }}-kategori" name="activities[{{ $idx }}][kategori]" data-field="kategori" required>
                @foreach ($categories as $cat)
                  <option value="{{ $cat }}" {{ ($act['kategori'] ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label for="act-{{ $idx }}-jam_mulai" data-label-for="jam_mulai">Jam Mulai <span class="req">*</span></label>
              <input type="time" id="act-{{ $idx }}-jam_mulai" name="activities[{{ $idx }}][jam_mulai]" data-field="jam_mulai" value="{{ $act['jam_mulai'] ?? '08:00' }}" required>
            </div>

            <div class="form-group">
              <label for="act-{{ $idx }}-jam_selesai" data-label-for="jam_selesai">Jam Selesai <span class="req">*</span></label>
              <input type="time" id="act-{{ $idx }}-jam_selesai" name="activities[{{ $idx }}][jam_selesai]" data-field="jam_selesai" value="{{ $act['jam_selesai'] ?? '12:00' }}" required>
            </div>
          </div>

          <div class="form-group">
            <label for="act-{{ $idx }}-uraian" data-label-for="uraian">
              <span>Uraian Kegiatan <span class="req">*</span></span>
              <span class="char-counter">0 / min. 10 karakter</span>
            </label>
            <textarea
              id="act-{{ $idx }}-uraian"
              name="activities[{{ $idx }}][uraian]"
              data-field="uraian"
              rows="3"
              placeholder="Tuliskan rincian pekerjaan pada kegiatan ini (minimal 10 karakter)..."
              required
            >{{ $act['uraian'] ?? '' }}</textarea>
          </div>

          <div class="form-group">
            <label for="act-{{ $idx }}-kendala" data-label-for="kendala">Kendala / Hambatan (Opsional)</label>
            <textarea
              id="act-{{ $idx }}-kendala"
              name="activities[{{ $idx }}][kendala]"
              data-field="kendala"
              rows="2"
              placeholder="Tuliskan kendala pada kegiatan ini jika ada..."
            >{{ $act['kendala'] ?? '' }}</textarea>
          </div>

          <div class="form-group" style="margin-bottom: 0;">
            <label for="act-{{ $idx }}-photos" data-label-for="photos">
              <span>Foto Dokumentasi Kegiatan (Bisa lebih dari 1 foto) <span class="req">*</span></span>
              <span class="photo-count-badge">0 foto dipilih</span>
            </label>

            <input
              type="file"
              id="act-{{ $idx }}-photos"
              name="activities[{{ $idx }}][photos][]"
              data-field="photos"
              data-array-field="1"
              accept="image/jpeg,image/png,image/webp"
              multiple
            >
            <span class="photo-hint">
              Format JPG, PNG, atau WEBP (maks. 5 MB per foto, maks. 10 foto). Anda bisa memilih beberapa foto sekaligus atau menambah foto lagi.
            </span>

            <div class="multi-photo-grid">
              @foreach ($existingItems as $pItem)
                <div class="photo-chip existing-photo-chip">
                  <input
                    type="hidden"
                    name="activities[{{ $idx }}][existing_photo_paths][]"
                    data-field="existing_photo_paths"
                    data-array-field="1"
                    value="{{ $pItem['path'] }}"
                  >
                  <img src="{{ $pItem['url'] }}" data-photo-src="{{ $pItem['url'] }}" alt="Foto tersimpan" width="140" height="92" loading="lazy">
                  <div class="photo-chip-footer">
                    <span>Tersimpan</span>
                    <button type="button" class="photo-chip-remove" title="Hapus foto ini" aria-label="Hapus foto ini">&times;</button>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="add-activity-bar">
      <button type="button" id="btn-add-activity" class="btn btn-outline-primary">
        + Tambah Kegiatan Lain
      </button>
    </div>

    @if ($isEdit)
      <div class="form-group">
        <label for="field-reason">Alasan Perubahan / Perbaikan <span class="req">*</span></label>
        <input
          type="text"
          id="field-reason"
          name="reason"
          value="{{ $valReason }}"
          placeholder="Jelaskan bagian yang diperbaiki sesuai catatan guru..."
          required
        >
      </div>
    @endif

    <div class="action-submit-zone">
      <!-- POP-UP NOTIFIKASI VALIDASI TEPAT DI DAERAH TOMBOL MINTA TTD PEMDIS -->
      <div id="client-form-error" class="inline-action-popup hidden" role="alert" aria-live="assertive">
        <div class="inline-popup-main">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
            <line x1="12" y1="9" x2="12" y2="13"></line>
            <line x1="12" y1="17" x2="12.01" y2="17"></line>
          </svg>
          <span id="client-form-error-text"></span>
        </div>
        <div class="inline-popup-actions">
          <button type="button" id="btn-focus-invalid-field" class="btn-popup-jump hidden">Lihat Kolom</button>
          <button type="button" id="btn-close-form-popup" class="btn-popup-close" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
      </div>

      <div class="form-actions">
        @if ($isEdit)
          <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline">Batal Edit</a>
          <button type="button" id="btn-to-preview" class="btn btn-outline-primary">
            <span>Ganti TTD Pemdis (Opsional)</span>
          </button>
          <button type="button" id="btn-submit-revision-direct" class="btn btn-success btn-lg">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span>Kirim Perbaikan ke Guru</span>
          </button>
        @else
          <button type="button" id="btn-save-draft" class="btn btn-outline-primary btn-lg">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
              <polyline points="17 21 17 13 7 13 7 21"></polyline>
              <polyline points="7 3 7 8 15 8"></polyline>
            </svg>
            <span>Simpan Draft Kegiatan</span>
          </button>
          <button type="button" id="btn-to-preview" class="btn btn-primary btn-lg">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <span>Pratinjau &amp; Minta TTD Pemdis</span>
          </button>
        @endif
      </div>
    </div>
  </article>

  <!-- SUB-VIEW B: LAYAR PRATINJAU TERKUNCI & SIGNATURE PAD ON-THE-SPOT -->
  <article id="step-preview-box" class="card preview-card hidden" aria-labelledby="preview-heading">
    <div class="preview-topbar">
      <button type="button" id="btn-back-to-form" class="btn btn-outline">
        &larr; Kembali (Perbaiki Isian)
      </button>
      <span class="badge badge-info">Mode Pengesahan Pembimbing Perusahaan</span>
    </div>

    <h2 id="preview-heading" class="preview-title">Pratinjau Dokumen Jurnal Harian</h2>
    <p class="preview-instruction">
      Mohon Pembimbing Perusahaan (Pemdis) memeriksa kebenaran seluruh rincian kegiatan dan foto dokumentasi di bawah ini sebelum menandatangani.
    </p>

    <div class="preview-document">
      <dl class="preview-dl">
        <div class="preview-row">
          <dt>Nama Siswa</dt>
          <dd>{{ $user->nama }}</dd>
        </div>
        <div class="preview-row">
          <dt>Nomor Induk / Kelas</dt>
          <dd>{{ $user->nomor_induk }} / {{ $user->kelas }}</dd>
        </div>
        <div class="preview-row">
          <dt>Perusahaan / Instansi</dt>
          <dd>{{ $user->perusahaan }}</dd>
        </div>
        <div class="preview-row">
          <dt>Tanggal Pelaksanaan</dt>
          <dd id="prev-tanggal"></dd>
        </div>
        <div class="preview-row preview-row-full">
          <dt>Daftar Kegiatan &amp; Foto Dokumentasi</dt>
          <dd>
            <div id="prev-activities-list" class="preview-activities-list"></div>
          </dd>
        </div>
        @if ($isEdit)
          <div id="prev-reason-row" class="preview-row preview-row-full">
            <dt>Alasan Perbaikan</dt>
            <dd id="prev-reason"></dd>
          </div>
        @endif
      </dl>
    </div>

    <section class="signature-section" aria-labelledby="sig-heading">
      <h3 id="sig-heading">Pengesahan Pembimbing Perusahaan (Pemdis)</h3>

      <div class="form-group">
        <label for="field-pemdis-name">Nama Pembimbing Perusahaan (Pemdis) <span class="req">*</span></label>
        <input
          type="text"
          id="field-pemdis-name"
          name="pemdis_name"
          value="{{ $valPemdis }}"
          placeholder="Masukkan nama lengkap Pembimbing Perusahaan"
          required
        >
      </div>

      <div class="form-group">
        <label for="signature-canvas">Tanda Tangan Digital Pemdis <span class="req">*</span></label>
        <div class="signature-pad-wrapper">
          <canvas
            id="signature-canvas"
            width="400"
            height="180"
            aria-label="Area tanda tangan digital Pembimbing Perusahaan"
          ></canvas>
          <div class="signature-pad-footer">
            <span id="signature-status" class="sig-status">Silakan bubuhkan tanda tangan di dalam kotak</span>
            <button type="button" id="btn-clear-signature" class="btn btn-outline btn-sm">
              Hapus Coretan
            </button>
          </div>
        </div>
      </div>

      <div class="action-submit-zone">
        <!-- POP-UP NOTIFIKASI VALIDASI TEPAT DI DAERAH TOMBOL TANDA TANGANI & SETUJUI -->
        <div id="client-preview-error" class="inline-action-popup hidden" role="alert" aria-live="assertive">
          <div class="inline-popup-main">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
              <line x1="12" y1="9" x2="12" y2="13"></line>
              <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
            <span id="client-preview-error-text"></span>
          </div>
          <div class="inline-popup-actions">
            <button type="button" id="btn-close-preview-popup" class="btn-popup-close" aria-label="Tutup pemberitahuan">&times;</button>
          </div>
        </div>

        <div class="form-actions">
          <button type="button" id="btn-submit-signed" class="btn btn-success btn-lg">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span>Tanda Tangani &amp; Setujui</span>
          </button>
        </div>
      </div>
    </section>
  </article>
</form>

<!-- TEMPLATE BARIS KEGIATAN BARU (UNTUK JS DINAMIS) -->
<template id="activity-row-template">
  <div class="activity-entry-card">
    <div class="activity-entry-header">
      <span class="activity-entry-title">Kegiatan</span>
      <button type="button" class="btn btn-danger btn-sm btn-remove-activity">
        Hapus Kegiatan
      </button>
    </div>

    <div class="form-grid-3">
      <div class="form-group form-col-full-mobile">
        <label data-label-for="kategori">Kategori Kegiatan <span class="req">*</span></label>
        <select data-field="kategori" required>
          @foreach ($categories as $cat)
            <option value="{{ $cat }}">{{ $cat }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label data-label-for="jam_mulai">Jam Mulai <span class="req">*</span></label>
        <input type="time" data-field="jam_mulai" value="13:00" required>
      </div>

      <div class="form-group">
        <label data-label-for="jam_selesai">Jam Selesai <span class="req">*</span></label>
        <input type="time" data-field="jam_selesai" value="16:00" required>
      </div>
    </div>

    <div class="form-group">
      <label data-label-for="uraian">
        <span>Uraian Kegiatan <span class="req">*</span></span>
        <span class="char-counter">0 / min. 10 karakter</span>
      </label>
      <textarea
        data-field="uraian"
        rows="3"
        placeholder="Tuliskan rincian pekerjaan pada kegiatan ini (minimal 10 karakter)..."
        required
      ></textarea>
    </div>

    <div class="form-group">
      <label data-label-for="kendala">Kendala / Hambatan (Opsional)</label>
      <textarea
        data-field="kendala"
        rows="2"
        placeholder="Tuliskan kendala pada kegiatan ini jika ada..."
      ></textarea>
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label data-label-for="photos">
        <span>Foto Dokumentasi Kegiatan (Bisa lebih dari 1 foto) <span class="req">*</span></span>
        <span class="photo-count-badge">0 foto dipilih</span>
      </label>
      <input type="file" data-field="photos" data-array-field="1" accept="image/jpeg,image/png,image/webp" multiple>
      <span class="photo-hint">Format JPG, PNG, atau WEBP (maks. 5 MB per foto, maks. 10 foto). Anda bisa memilih beberapa foto sekaligus atau menambah foto lagi.</span>
      <div class="multi-photo-grid"></div>
    </div>
  </div>
</template>
@endsection
