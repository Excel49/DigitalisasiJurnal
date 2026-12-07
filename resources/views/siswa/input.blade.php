@extends('layouts.app')

@section('title', ($editingJournal ? 'Perbaikan Jurnal Revisi' : 'Input Jurnal Harian') . ' — Portal Jurnal PKL SMK PI')
@section('breadcrumb', $editingJournal ? 'Perbaikan Jurnal Revisi' : 'Input Jurnal Harian')

@section('content')
@php
  $isEdit = $editingJournal !== null;
  $formAction = $isEdit
      ? route('siswa.journals.update', $editingJournal)
      : route('siswa.journals.store');

  $valTanggal = old('tanggal', $isEdit ? $editingJournal->tanggal->format('Y-m-d') : now()->format('Y-m-d'));
  $valReason = old('reason', '');
  $valPemdis = old('pemdis_name', '');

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
      Lihat Riwayat Jurnal
    </a>
  </div>
</div>

<form
  id="journal-form"
  method="POST"
  action="{{ $formAction }}"
  enctype="multipart/form-data"
  data-user-id="{{ $user->id }}"
  data-edit-mode="{{ $isEdit ? '1' : '0' }}"
  data-has-old="{{ session()->hasOldInput() ? '1' : '0' }}"
  data-clear-draft="{{ session('clear_draft') ? '1' : '0' }}"
  novalidate
>
  @csrf
  @if ($isEdit)
    @method('PUT')
  @endif
  <input type="hidden" name="signature_data" id="field-signature-data" value="">

  <!-- SUB-VIEW A: FORM INPUT JURNAL HARIAN (MULTI-KEGIATAN + MULTI-FOTO WAJIB) -->
  <article id="step-form-box" class="card">
    <div class="card-header">
      <h2>
        @if ($isEdit)
          Formulir Revisi Jurnal (Versi v{{ $editingJournal->version }} &rarr; v{{ $editingJournal->version + 1 }})
        @else
          Rincian Kegiatan PKL Harian
        @endif
      </h2>
      @if (!$isEdit)
        <span id="draft-indicator" class="draft-badge hidden">Draft tersimpan otomatis</span>
      @endif
    </div>

    @if ($isEdit)
      <div class="alert alert-warning" role="status">
        <strong>Catatan Revisi Guru:</strong> {{ $editingJournal->guru_note ?? '-' }}
        <p class="small-text">
          Menyimpan perbaikan akan merekam snapshot versi lama (termasuk kegiatan, foto, dan TTD Pemdis sebelumnya) ke log riwayat revisi dan memerlukan tanda tangan ulang dari Pembimbing Perusahaan.
        </p>
      </div>
    @endif

    <div id="client-form-error" class="alert alert-error hidden" role="alert"></div>

    <div class="form-group" style="max-width: 300px;">
      <label for="field-tanggal">Tanggal Pelaksanaan PKL <span class="req">*</span></label>
      <input type="date" id="field-tanggal" name="tanggal" value="{{ $valTanggal }}" required>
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
              <label>Kategori Kegiatan <span class="req">*</span></label>
              <select name="activities[{{ $idx }}][kategori]" data-field="kategori" required>
                @foreach ($categories as $cat)
                  <option value="{{ $cat }}" {{ ($act['kategori'] ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label>Jam Mulai <span class="req">*</span></label>
              <input type="time" name="activities[{{ $idx }}][jam_mulai]" data-field="jam_mulai" value="{{ $act['jam_mulai'] ?? '08:00' }}" required>
            </div>

            <div class="form-group">
              <label>Jam Selesai <span class="req">*</span></label>
              <input type="time" name="activities[{{ $idx }}][jam_selesai]" data-field="jam_selesai" value="{{ $act['jam_selesai'] ?? '12:00' }}" required>
            </div>
          </div>

          <div class="form-group">
            <label>
              <span>Uraian Kegiatan <span class="req">*</span></span>
              <span class="char-counter">0 / min. 10 karakter</span>
            </label>
            <textarea
              name="activities[{{ $idx }}][uraian]"
              data-field="uraian"
              rows="3"
              placeholder="Tuliskan rincian pekerjaan pada kegiatan ini (minimal 10 karakter)..."
              required
            >{{ $act['uraian'] ?? '' }}</textarea>
          </div>

          <div class="form-group">
            <label>Kendala / Hambatan (Opsional)</label>
            <textarea
              name="activities[{{ $idx }}][kendala]"
              data-field="kendala"
              rows="2"
              placeholder="Tuliskan kendala pada kegiatan ini jika ada..."
            >{{ $act['kendala'] ?? '' }}</textarea>
          </div>

          <div class="form-group" style="margin-bottom: 0;">
            <label>
              <span>Foto Dokumentasi Kegiatan (Bisa lebih dari 1 foto) <span class="req">*</span></span>
              <span class="photo-count-badge">0 foto dipilih</span>
            </label>

            <input
              type="file"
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
                  <img src="{{ $pItem['url'] }}" data-photo-src="{{ $pItem['url'] }}" alt="Foto tersimpan">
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

    <div class="form-actions">
      @if ($isEdit)
        <a href="{{ route('siswa.journals.history') }}" class="btn btn-outline">Batal Edit</a>
      @endif
      <button type="button" id="btn-to-preview" class="btn btn-primary">
        Pratinjau &amp; Minta TTD Pemdis
      </button>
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

      <div id="client-preview-error" class="alert alert-error hidden" role="alert"></div>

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

      <div class="form-actions">
        <button type="button" id="btn-submit-signed" class="btn btn-success btn-lg">
          Tanda Tangani &amp; Setujui
        </button>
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
        <label>Kategori Kegiatan <span class="req">*</span></label>
        <select data-field="kategori" required>
          @foreach ($categories as $cat)
            <option value="{{ $cat }}">{{ $cat }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label>Jam Mulai <span class="req">*</span></label>
        <input type="time" data-field="jam_mulai" value="13:00" required>
      </div>

      <div class="form-group">
        <label>Jam Selesai <span class="req">*</span></label>
        <input type="time" data-field="jam_selesai" value="16:00" required>
      </div>
    </div>

    <div class="form-group">
      <label>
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
      <label>Kendala / Hambatan (Opsional)</label>
      <textarea
        data-field="kendala"
        rows="2"
        placeholder="Tuliskan kendala pada kegiatan ini jika ada..."
      ></textarea>
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label>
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
