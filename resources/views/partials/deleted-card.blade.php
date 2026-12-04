<article class="journal-item is-deleted">
  <div class="journal-top">
    <div>
      <div class="journal-meta-title">
        {{ $journal->nama_siswa }} ({{ $journal->nomor_induk }}) &mdash; {{ $journal->tanggal->format('d/m/Y') }}
      </div>
      <div class="journal-meta-sub">
        Dihapus pada {{ $journal->deleted_at ? $journal->deleted_at->format('d/m/Y H:i') : '-' }} &bull; Versi terakhir v{{ $journal->version }}
      </div>
    </div>
    <div class="journal-badges">
      <span class="badge badge-revision">DIHAPUS (SOFT-DELETE)</span>
    </div>
  </div>

  <div class="journal-body">
    <div class="journal-content">
      <div class="guru-note-box revision" style="margin-top:0; margin-bottom:0.65rem;">
        <strong>Alasan Penghapusan:</strong> {{ $journal->deleted_reason ?? '-' }}
      </div>
      <span class="journal-label">Uraian Kegiatan</span>
      <p class="preserve-lines">{{ $journal->uraian }}</p>
      @if ($journal->kendala)
        <span class="journal-label">Kendala</span>
        <p class="preserve-lines">{{ $journal->kendala }}</p>
      @endif
    </div>

    <div class="sig-box">
      <img
        class="sig-thumb"
        src="{{ $journal->signature_data }}"
        alt="TTD Pemdis {{ $journal->pemdis_name }}"
        data-modal-type="zoom-sig"
        data-src="{{ $journal->signature_data }}"
        data-pemdis="{{ $journal->pemdis_name }}"
      >
      <div class="sig-caption">{{ $journal->pemdis_name }}</div>
      <div class="sig-time">TTD: {{ $journal->signed_at->format('d/m/Y H:i') }}</div>
    </div>
  </div>
</article>
