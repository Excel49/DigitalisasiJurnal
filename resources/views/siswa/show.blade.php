@extends('layouts.app')

@section('title', 'Detail Jurnal ' . $journal->tanggal->format('d/m/Y') . ' | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Detail Jurnal Harian')

@section('content')
@php
  $badgeClass = match($journal->status) {
      'Disetujui_Final' => 'badge-approved',
      'Revisi_Guru' => 'badge-revision',
      'Draft' => 'badge-info',
      default => 'badge-waiting',
  };
  $activities = $journal->current_activities;
  $dateSlug = $journal->tanggal->format('Y-m-d');
@endphp

<div class="page-header">
  <div>
    <div class="back-link-row">
      <a href="{{ route('siswa.journals.history') }}" class="back-link">&larr; Kembali ke Riwayat Jurnal</a>
    </div>
    <h1>{{ $journal->formatted_hari_tanggal }}</h1>
    <p class="page-subtitle">
      Jam Pelaksanaan {{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }} &bull; {{ $journal->perusahaan }}
    </p>
  </div>

  <div class="page-actions">
    @if ($journal->is_deleted)
      <span class="badge badge-revision">ARSIP TERHAPUS</span>
    @else
      <span class="badge {{ $badgeClass }}">{{ $journal->status_label }}</span>
      @if (!$journal->isDraft())
        <a href="{{ route('siswa.journals.print', ['journal_id' => $journal->id]) }}" class="btn btn-outline btn-sm">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
          </svg>
          <span>Cetak Jurnal Ini</span>
        </a>
      @endif
    @endif

    @if ($journal->isEditableBySiswa())
      @if ($journal->isDraft())
        <a href="{{ route('siswa.journals.create', ['draft' => $journal->id]) }}" class="btn btn-primary btn-sm">
          Lanjutkan Draft
        </a>
      @else
        <a href="{{ route('siswa.journals.create', ['edit' => $journal->id]) }}" class="btn btn-primary btn-sm">
          Perbaiki Jurnal
        </a>
      @endif
      <button
        type="button"
        class="btn btn-danger btn-sm"
        data-modal-type="soft-delete"
        data-url="{{ route('siswa.journals.soft-delete', $journal, false) }}"
      >
        {{ $journal->isDraft() ? 'Hapus Draft' : 'Hapus Jurnal' }}
      </button>
    @endif
  </div>
</div>

@if ($journal->is_deleted)
  <div class="alert alert-error">
    <strong>Jurnal Ini Berada di Arsip Terhapus:</strong>
    Dihapus pada {{ $journal->deleted_at ? $journal->deleted_at->format('d/m/Y H:i') : '-' }}.
    Alasan: {{ $journal->deleted_reason ?? '-' }}
  </div>
@elseif ($journal->isDraft())
  <div class="alert alert-info">
    <strong>Draft Belum Dikirim:</strong>
    Kegiatan ini masih tersimpan sebagai draft pribadi dan belum masuk ke antrean Guru Pembimbing. Klik <strong>Lanjutkan Draft</strong> untuk melengkapi foto dan meminta tanda tangan Pembimbing Perusahaan.
  </div>
@elseif ($journal->status === 'Revisi_Guru' && $journal->guru_note)
  <div class="alert alert-warning">
    <strong>Catatan Revisi dari Guru Pembimbing:</strong> {{ $journal->guru_note }}
  </div>
@elseif ($journal->status === 'Disetujui_Final')
  <div class="alert alert-success">
    <strong>Disetujui Final oleh:</strong> {{ $journal->guru_approved_by ?? '-' }}
    ({{ $journal->guru_approved_at ? $journal->guru_approved_at->format('d/m/Y H:i') : '-' }})
    @if ($journal->guru_note)
      <div class="small-text"><strong>Catatan Guru:</strong> {{ $journal->guru_note }}</div>
    @endif
  </div>
@endif

<div class="detail-layout-grid">
  <!-- KOLOM KIRI: DAFTAR SEMUA KEGIATAN & GALERI FOTO -->
  <div>
    <section class="card" aria-labelledby="detail-act-heading">
      <div class="card-header">
        <h2 id="detail-act-heading">Rincian Kegiatan Hari Ini ({{ $activities->count() }} Kegiatan)</h2>
        <span class="badge badge-info">{{ $journal->total_photos_count }} Foto Dokumentasi</span>
      </div>

      <div class="detail-activities-stack">
        @foreach ($activities as $act)
          @php
            $photoItems = $act->photo_items;
          @endphp
          <article class="detail-activity-card">
            <div class="detail-activity-head">
              <div class="detail-activity-title">
                <span class="detail-activity-num">Kegiatan #{{ $act->urutan }}</span>
                <span class="daily-time-pill">{{ $act->jam_mulai }} &ndash; {{ $act->jam_selesai }}</span>
              </div>
              <span class="badge badge-info">{{ $act->kategori }}</span>
            </div>

            <div class="detail-activity-desc">
              <span class="journal-label">Uraian Pekerjaan</span>
              <p class="preserve-lines">{{ $act->uraian }}</p>
            </div>

            @if ($act->kendala)
              <div class="detail-activity-kendala">
                <span class="journal-label">Kendala / Hambatan</span>
                <p class="preserve-lines">{{ $act->kendala }}</p>
              </div>
            @endif

            <div class="detail-photos-section">
              <span class="journal-label">Foto Dokumentasi ({{ count($photoItems) }} Foto)</span>
              <div class="activity-photos-gallery">
                @foreach ($photoItems as $pIdx => $p)
                  @php
                    $dlFilename = "jurnal-{$dateSlug}-{$p['filename']}";
                  @endphp
                  <div class="gallery-photo-card">
                    <img
                      src="{{ $p['url'] }}"
                      alt="Foto #{{ $pIdx + 1 }} Kegiatan #{{ $act->urutan }}"
                      width="180"
                      height="120"
                      loading="lazy"
                      class="gallery-photo-img"
                      data-modal-type="zoom-photo"
                      data-src="{{ $p['url'] }}"
                      data-download-url="{{ $p['download_url'] }}"
                      data-download-name="{{ $dlFilename }}"
                      data-caption="Kegiatan #{{ $act->urutan }}, Foto #{{ $pIdx + 1 }} ({{ $journal->tanggal->format('d/m/Y') }})"
                    >
                    <div class="gallery-photo-bar">
                      <span class="gallery-photo-label">Foto #{{ $pIdx + 1 }}</span>
                      <a
                        href="{{ $p['download_url'] }}"
                        @if ($p['is_data_uri']) download="{{ $dlFilename }}" @endif
                        class="photo-download-btn"
                        title="Unduh foto ini"
                      >
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                          <polyline points="7 10 12 15 17 10"></polyline>
                          <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh</span>
                      </a>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </article>
        @endforeach
      </div>
    </section>

    @if ($journalRevisions->isNotEmpty())
      <section class="card" aria-labelledby="detail-rev-heading">
        <div class="card-header">
          <h2 id="detail-rev-heading">Riwayat Perubahan Jurnal Ini ({{ $journalRevisions->count() }})</h2>
        </div>
        <div class="audit-list">
          @foreach ($journalRevisions as $revision)
            @include('partials.revision-card', ['revision' => $revision])
          @endforeach
        </div>
      </section>
    @endif
  </div>

  <!-- KOLOM KANAN: IDENTITAS & TANDA TANGAN PEMDIS -->
  <aside>
    <section class="card">
      <div class="card-header">
        <h2>Informasi &amp; Pengesahan</h2>
      </div>

      <dl class="detail-meta-list">
        <div>
          <dt>Nama Siswa</dt>
          <dd>{{ $journal->nama_siswa }} ({{ $journal->nomor_induk }})</dd>
        </div>
        <div>
          <dt>Kelas</dt>
          <dd>{{ $journal->kelas }}</dd>
        </div>
        <div>
          <dt>Perusahaan / Instansi</dt>
          <dd>{{ $journal->perusahaan }}</dd>
        </div>
        <div>
          <dt>Status Validasi</dt>
          <dd>{{ $journal->status_label }}</dd>
        </div>
      </dl>

      <div class="sig-box" style="margin-top: 1rem;">
        <span class="journal-label">Tanda Tangan Pembimbing Perusahaan</span>
        @if ($journal->signature_data)
          <img
            class="sig-thumb"
            src="{{ $journal->signature_url }}"
            alt="TTD Pemdis {{ $journal->pemdis_name }}"
            width="200"
            height="90"
            loading="lazy"
            data-modal-type="zoom-sig"
            data-src="{{ $journal->signature_url }}"
            data-pemdis="{{ $journal->pemdis_name }}"
          >
          <div class="sig-caption">{{ $journal->pemdis_name }}</div>
          <div class="sig-time">Disahkan: {{ $journal->signed_at?->format('d/m/Y H:i') ?? '-' }}</div>
        @else
          <div class="sig-caption" style="margin-top: 0.45rem;">Belum Ditandatangani</div>
          <div class="sig-time">Jurnal masih berupa draft dan belum disahkan Pemdis.</div>
        @endif
      </div>

      @if (!$journal->isEditableBySiswa() && !$journal->is_deleted)
        <p class="lock-info" style="margin: 0.9rem 0 0; text-align: center;">
          Jurnal ini terkunci karena berstatus <strong>{{ $journal->status_label }}</strong>.
        </p>
      @endif
    </section>
  </aside>
</div>
@endsection
