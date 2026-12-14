@php
  $activities = $journal->current_activities;
  $dateSlug = $journal->tanggal->format('Y-m-d');
@endphp

<article class="journal-item is-deleted">
  <div class="journal-top">
    <div>
      <div class="journal-meta-title">
        {{ $journal->nama_siswa }} ({{ $journal->nomor_induk }}), {{ $journal->tanggal->format('d/m/Y') }}
      </div>
      <div class="journal-meta-sub">
        Dihapus pada {{ $journal->deleted_at ? $journal->deleted_at->format('d/m/Y H:i') : '-' }}
      </div>
    </div>
    <div class="journal-badges">
      <span class="badge badge-info">{{ $activities->count() }} Kegiatan &bull; {{ $journal->total_photos_count }} Foto</span>
      <span class="badge badge-revision">DIHAPUS (SOFT-DELETE)</span>
      @if (!empty($showDetailLink))
        <a href="{{ route('siswa.journals.show', $journal) }}" class="btn btn-outline btn-sm">Detail</a>
      @endif
    </div>
  </div>

  <div class="journal-body">
    <div class="journal-content">
      <div class="guru-note-box revision" style="margin-top:0; margin-bottom:0.65rem;">
        <strong>Alasan Penghapusan:</strong> {{ $journal->deleted_reason ?? '-' }}
      </div>

      <div class="activity-display-list">
        @foreach ($activities as $act)
          @php
            $photoItems = $act->photo_items;
          @endphp
          <div class="activity-display-block">
            <div class="activity-display-text">
              <div class="activity-display-head">
                <span>Kegiatan #{{ $act->urutan }}</span>
                <span>&bull; {{ $act->jam_mulai }} &ndash; {{ $act->jam_selesai }}</span>
                <span>&bull; {{ $act->kategori }}</span>
              </div>
              <p class="preserve-lines">{{ $act->uraian }}</p>
              @if ($act->kendala)
                <p class="preserve-lines" style="color: var(--text-muted); font-size: 0.84rem;">
                  <strong>Kendala:</strong> {{ $act->kendala }}
                </p>
              @endif
            </div>

            <div class="activity-photos-gallery is-compact">
              @foreach ($photoItems as $pIdx => $p)
                @php
                  $dlFilename = "arsip-{$dateSlug}-{$p['filename']}";
                @endphp
                <div class="gallery-photo-card">
                  <img
                    class="gallery-photo-img"
                    src="{{ $p['url'] }}"
                    alt="Foto #{{ $pIdx + 1 }} Kegiatan #{{ $act->urutan }}"
                    width="150"
                    height="100"
                    loading="lazy"
                    data-modal-type="zoom-photo"
                    data-src="{{ $p['url'] }}"
                    data-download-url="{{ $p['download_url'] }}"
                    data-download-name="{{ $dlFilename }}"
                    data-caption="Foto Arsip: Kegiatan #{{ $act->urutan }} Foto #{{ $pIdx + 1 }} ({{ $journal->tanggal->format('d/m/Y') }})"
                  >
                  <div class="gallery-photo-bar">
                    <span class="gallery-photo-label">Foto #{{ $pIdx + 1 }}</span>
                    <a
                      href="{{ $p['download_url'] }}"
                      @if ($p['is_data_uri']) download="{{ $dlFilename }}" @endif
                      class="photo-download-btn"
                    >
                      Unduh
                    </a>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="sig-box">
      @if ($journal->signature_data)
        <img
          class="sig-thumb"
          src="{{ $journal->signature_url }}"
          alt="TTD Pemdis {{ $journal->pemdis_name }}"
          width="180"
          height="81"
          loading="lazy"
          data-modal-type="zoom-sig"
          data-src="{{ $journal->signature_url }}"
          data-pemdis="{{ $journal->pemdis_name }}"
        >
        <div class="sig-caption">{{ $journal->pemdis_name }}</div>
        <div class="sig-time">TTD: {{ $journal->signed_at?->format('d/m/Y H:i') ?? '-' }}</div>
      @else
        <div class="sig-caption">Draft (Belum TTD Pemdis)</div>
      @endif
    </div>
  </div>
</article>
