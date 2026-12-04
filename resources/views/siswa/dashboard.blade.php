@extends('layouts.app')

@section('title', 'Dashboard Siswa — Portal Jurnal PKL SMK PI')

@section('content')
<div class="page-header">
  <div>
    <h1>Dashboard Jurnal Siswa</h1>
    <p class="page-subtitle">
      {{ $user->nama }} ({{ $user->nomor_induk }}) &bull; {{ $user->kelas }} &bull; {{ $user->perusahaan }}
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.journals.print') }}" class="btn btn-secondary">
      Cetak Rekap Jurnal
    </a>
  </div>
</div>

<!-- Navigasi 2 Tab Siswa -->
<nav class="tabs" role="tablist" aria-label="Menu Dashboard Siswa">
  <a
    href="{{ route('siswa.dashboard', ['tab' => 'aktif']) }}"
    class="tab-btn {{ $activeTab === 'aktif' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'aktif' ? 'true' : 'false' }}"
  >
    Jurnal Aktif &amp; Input Harian
  </a>
  <a
    href="{{ route('siswa.dashboard', ['tab' => 'riwayat']) }}"
    class="tab-btn {{ $activeTab === 'riwayat' ? 'active' : '' }}"
    role="tab"
    aria-selected="{{ $activeTab === 'riwayat' ? 'true' : 'false' }}"
  >
    Riwayat Edit &amp; Arsip Terhapus
  </a>
</nav>

@if ($activeTab === 'aktif')
  @php
    $isEdit = $editingJournal !== null;
    $formAction = $isEdit
        ? route('siswa.journals.update', $editingJournal)
        : route('siswa.journals.store');

    $valTanggal = old('tanggal', $isEdit ? $editingJournal->tanggal->format('Y-m-d') : now()->format('Y-m-d'));
    $valKategori = old('kategori', $isEdit ? $editingJournal->kategori : 'Praktik Industri / PKL');
    $valJamMulai = old('jam_mulai', $isEdit ? $editingJournal->jam_mulai : '08:00');
    $valJamSelesai = old('jam_selesai', $isEdit ? $editingJournal->jam_selesai : '16:00');
    $valUraian = old('uraian', $isEdit ? $editingJournal->uraian : '');
    $valKendala = old('kendala', $isEdit ? ($editingJournal->kendala ?? '') : '');
    $valReason = old('reason', '');
    $valPemdis = old('pemdis_name', '');
  @endphp

  <form
    id="journal-form"
    method="POST"
    action="{{ $formAction }}"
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

    <!-- SUB-VIEW A: FORM INPUT JURNAL HARIAN -->
    <article id="step-form-box" class="card">
      <div class="card-header">
        <h2>
          @if ($isEdit)
            Perbaikan Jurnal Revisi (Versi v{{ $editingJournal->version }} &rarr; v{{ $editingJournal->version + 1 }})
          @else
            Input Jurnal Kegiatan Harian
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
            Menyimpan perbaikan akan merekam snapshot versi lama (beserta TTD Pemdis sebelumnya) ke log riwayat revisi dan memerlukan tanda tangan ulang dari Pembimbing Perusahaan.
          </p>
        </div>
      @endif

      <div id="client-form-error" class="alert alert-error hidden" role="alert"></div>

      <div class="form-grid">
        <div class="form-group">
          <label for="field-tanggal">Tanggal Kegiatan <span class="req">*</span></label>
          <input type="date" id="field-tanggal" name="tanggal" value="{{ $valTanggal }}" required>
        </div>

        <div class="form-group">
          <label for="field-kategori">Kategori Kegiatan <span class="req">*</span></label>
          <select id="field-kategori" name="kategori" required>
            @foreach ($categories as $cat)
              <option value="{{ $cat }}" {{ $valKategori === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label for="field-jam-mulai">Jam Mulai <span class="req">*</span></label>
          <input type="time" id="field-jam-mulai" name="jam_mulai" value="{{ $valJamMulai }}" required>
        </div>

        <div class="form-group">
          <label for="field-jam-selesai">Jam Selesai <span class="req">*</span></label>
          <input type="time" id="field-jam-selesai" name="jam_selesai" value="{{ $valJamSelesai }}" required>
        </div>
      </div>

      <div class="form-group">
        <label for="field-uraian">
          <span>Uraian Kegiatan <span class="req">*</span></span>
          <span id="uraian-char-count" class="char-counter">0 / min. 10 karakter</span>
        </label>
        <textarea
          id="field-uraian"
          name="uraian"
          rows="4"
          placeholder="Tuliskan rincian pekerjaan yang dilakukan hari ini (minimal 10 karakter)..."
          required
        >{{ $valUraian }}</textarea>
      </div>

      <div class="form-group">
        <label for="field-kendala">Kendala / Hambatan (Opsional)</label>
        <textarea
          id="field-kendala"
          name="kendala"
          rows="2"
          placeholder="Tuliskan kendala yang ditemui jika ada..."
        >{{ $valKendala }}</textarea>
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
          <a href="{{ route('siswa.dashboard') }}" class="btn btn-outline">Batal Edit</a>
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
        Mohon Pembimbing Perusahaan (Pemdis) memeriksa kebenaran isian kegiatan siswa di bawah ini sebelum menandatangani.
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
            <dt>Tanggal &amp; Waktu</dt>
            <dd id="prev-waktu"></dd>
          </div>
          <div class="preview-row">
            <dt>Kategori</dt>
            <dd id="prev-kategori"></dd>
          </div>
          <div class="preview-row preview-row-full">
            <dt>Uraian Kegiatan</dt>
            <dd id="prev-uraian" class="preserve-lines"></dd>
          </div>
          <div class="preview-row preview-row-full">
            <dt>Kendala</dt>
            <dd id="prev-kendala" class="preserve-lines"></dd>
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

  <!-- DAFTAR JURNAL AKTIF SISWA -->
  <section class="card" aria-labelledby="siswa-list-heading">
    <div class="card-header">
      <h2 id="siswa-list-heading">Daftar Jurnal Aktif Saya</h2>
      <form method="GET" action="{{ route('siswa.dashboard') }}" class="toolbar-form">
        <input type="hidden" name="tab" value="aktif">
        <select name="status" aria-label="Filter status jurnal" onchange="this.form.submit()">
          <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
          <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Guru</option>
          <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
          <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Revisi Guru</option>
        </select>
      </form>
    </div>

    <div class="journal-list">
      @forelse ($activeJournals as $journal)
        @include('partials.journal-card', ['journal' => $journal, 'viewerRole' => 'SISWA'])
      @empty
        <div class="empty-state">Belum ada jurnal aktif pada filter ini.</div>
      @endforelse
    </div>
  </section>
@else
  <!-- TAB 2 SISWA: RIWAYAT EDIT & ARSIP TERHAPUS -->
  <section class="card" aria-labelledby="siswa-rev-heading">
    <div class="card-header">
      <h2 id="siswa-rev-heading">Riwayat Perubahan (Edit) Jurnal Saya</h2>
    </div>
    <div class="audit-list">
      @forelse ($revisions as $revision)
        @include('partials.revision-card', ['revision' => $revision])
      @empty
        <div class="empty-state">Belum ada riwayat perubahan (edit) jurnal.</div>
      @endforelse
    </div>
  </section>

  <section class="card" aria-labelledby="siswa-del-heading">
    <div class="card-header">
      <h2 id="siswa-del-heading">Arsip Jurnal Terhapus Saya</h2>
    </div>
    <div class="audit-list">
      @forelse ($deletedJournals as $journal)
        @include('partials.deleted-card', ['journal' => $journal])
      @empty
        <div class="empty-state">Tidak ada arsip jurnal terhapus.</div>
      @endforelse
    </div>
  </section>
@endif
@endsection
