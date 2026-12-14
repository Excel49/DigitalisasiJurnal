@php
  $snap = $revision->snapshot ?? [];
  $oldStatusLabel = match($snap['status'] ?? '') {
      'Disetujui_Final' => 'Disetujui Final',
      'Revisi_Guru' => 'Revisi Guru',
      'Draft' => 'Draft',
      default => 'Menunggu Guru',
  };
  $snapDate = !empty($snap['tanggal']) ? \Carbon\Carbon::parse($snap['tanggal'])->format('d/m/Y') : '-';
  $snapDateSlug = !empty($snap['tanggal']) ? $snap['tanggal'] : 'snapshot';
  $snapActivities = $snap['activities'] ?? [];
@endphp

<article class="journal-item">
  <div class="journal-top">
    <div>
      <div class="journal-meta-title">
        {{ $revision->nama_siswa }} ({{ $revision->nomor_induk }}), Jurnal #{{ $revision->journal_id }}
      </div>
      <div class="journal-meta-sub">
        Riwayat Perubahan #{{ $revision->version_number }} &bull; Direkam pada {{ $revision->changed_at->format('d/m/Y H:i') }}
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
        <strong>Tanggal Pelaksanaan:</strong> {{ $snapDate }} ({{ $snap['jam_mulai'] ?? '-' }} &ndash; {{ $snap['jam_selesai'] ?? '-' }})
      </p>

      @if (!empty($snapActivities))
        <div class="activity-display-list">
          @foreach ($snapActivities as $act)
            @php
              $rawPaths = !empty($act['photo_paths']) && is_array($act['photo_paths'])
                  ? $act['photo_paths']
                  : (!empty($act['photo_path']) ? [$act['photo_path']] : []);
              $urutanNum = $act['urutan'] ?? $loop->iteration;
            @endphp
            <div class="activity-display-block">
              <div class="activity-display-text">
                <div class="activity-display-head">
                  <span>Kegiatan #{{ $urutanNum }}</span>
                  <span>&bull; {{ $act['jam_mulai'] ?? '-' }} &ndash; {{ $act['jam_selesai'] ?? '-' }}</span>
                  <span>&bull; {{ $act['kategori'] ?? '-' }}</span>
                </div>
                <p class="preserve-lines">{{ $act['uraian'] ?? '-' }}</p>
                @if (!empty($act['kendala']))
                  <p class="preserve-lines" style="color: var(--text-muted); font-size: 0.84rem;">
                    <strong>Kendala:</strong> {{ $act['kendala'] }}
                  </p>
                @endif
              </div>

              @if (!empty($rawPaths))
                <div class="activity-photos-gallery is-compact">
                  @foreach ($rawPaths as $pIdx => $rawPath)
                    @php
                      $isData = str_starts_with($rawPath, 'data:image/');
                      $pUrl = $isData ? $rawPath : route('media.activity-photo', ['path' => $rawPath]);
                      $dlUrl = $isData ? $rawPath : route('media.activity-photo', ['path' => $rawPath, 'download' => 1]);
                      $ext = $isData ? (str_starts_with($rawPath, 'data:image/svg') ? 'svg' : 'png') : (pathinfo($rawPath, PATHINFO_EXTENSION) ?: 'jpg');
                      $dlName = "jurnal-{$snapDateSlug}-v{$revision->version_number}-kegiatan-{$urutanNum}-foto-" . ($pIdx + 1) . ".{$ext}";
                    @endphp
                    <div class="gallery-photo-card">
                      <img
                        class="gallery-photo-img"
                        src="{{ $pUrl }}"
                        alt="Foto Lama Kegiatan"
                        width="150"
                        height="100"
                        loading="lazy"
                        data-modal-type="zoom-photo"
                        data-src="{{ $pUrl }}"
                        data-download-url="{{ $dlUrl }}"
                        data-download-name="{{ $dlName }}"
                        data-caption="Foto Riwayat #{{ $revision->version_number }}: Kegiatan #{{ $urutanNum }} Foto #{{ $pIdx + 1 }}"
                      >
                      <div class="gallery-photo-bar">
                        <span class="gallery-photo-label">Foto #{{ $pIdx + 1 }}</span>
                        <a
                          href="{{ $dlUrl }}"
                          @if ($isData) download="{{ $dlName }}" @endif
                          class="photo-download-btn"
                        >
                          Unduh
                        </a>
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @else
        <span class="journal-label">Uraian Sebelum Diubah</span>
        <p class="preserve-lines">{{ $snap['uraian'] ?? '-' }}</p>
      @endif
    </div>

    @if (!empty($snap['signature_data']))
      @php
        $snapSigUrl = \App\Models\Journal::resolveSignatureUrl($snap['signature_data']);
      @endphp
      <div class="sig-box">
        <img
          class="sig-thumb"
          src="{{ $snapSigUrl }}"
          alt="TTD Pemdis Lama"
          width="180"
          height="81"
          loading="lazy"
          data-modal-type="zoom-sig"
          data-src="{{ $snapSigUrl }}"
          data-pemdis="{{ $snap['pemdis_name'] ?? '-' }}"
        >
        <div class="sig-caption">Pemdis Lama: {{ $snap['pemdis_name'] ?? '-' }}</div>
      </div>
    @endif
  </div>
</article>
