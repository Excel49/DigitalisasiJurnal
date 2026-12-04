@php
  $snap = $revision->snapshot ?? [];
  $oldStatusLabel = match($snap['status'] ?? '') {
      'Disetujui_Final' => 'Disetujui Final',
      'Revisi_Guru' => 'Revisi Guru',
      default => 'Menunggu Guru',
  };
  $snapDate = !empty($snap['tanggal']) ? \Carbon\Carbon::parse($snap['tanggal'])->format('d/m/Y') : '-';
@endphp

<article class="journal-item">
  <div class="journal-top">
    <div>
      <div class="journal-meta-title">
        {{ $revision->nama_siswa }} ({{ $revision->nomor_induk }}) &mdash; Jurnal #{{ $revision->journal_id }}
      </div>
      <div class="journal-meta-sub">
        Snapshot Versi v{{ $revision->version_number }} &bull; Direkam pada {{ $revision->changed_at->format('d/m/Y H:i') }}
      </div>
    </div>
    <div class="journal-badges">
      @if ($revision->action_type === 'SOFT_DELETE')
        <span class="badge badge-revision">SOFT DELETE</span>
      @else
        <span class="badge badge-waiting">EDIT VERSI LAMA</span>
      @endif
      <span class="badge badge-muted">Status Lama: {{ $oldStatusLabel }}</span>
    </div>
  </div>

  <div class="journal-body">
    <div class="journal-content">
      <p><strong>Alasan:</strong> {{ $revision->reason }}</p>
      <p>
        <strong>Tanggal &amp; Waktu:</strong>
        {{ $snapDate }} ({{ $snap['jam_mulai'] ?? '-' }} &ndash; {{ $snap['jam_selesai'] ?? '-' }}) &bull; {{ $snap['kategori'] ?? '-' }}
      </p>
      <span class="journal-label">Uraian Sebelum Diubah</span>
      <p class="preserve-lines">{{ $snap['uraian'] ?? '-' }}</p>

      @if (!empty($snap['kendala']))
        <span class="journal-label">Kendala Sebelum Diubah</span>
        <p class="preserve-lines">{{ $snap['kendala'] }}</p>
      @endif
    </div>

    @if (!empty($snap['signature_data']))
      <div class="sig-box">
        <img
          class="sig-thumb"
          src="{{ $snap['signature_data'] }}"
          alt="TTD Pemdis Lama"
          data-modal-type="zoom-sig"
          data-src="{{ $snap['signature_data'] }}"
          data-pemdis="{{ $snap['pemdis_name'] ?? '-' }}"
        >
        <div class="sig-caption">Pemdis Lama: {{ $snap['pemdis_name'] ?? '-' }}</div>
      </div>
    @endif
  </div>
</article>
