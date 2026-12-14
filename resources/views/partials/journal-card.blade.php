@php
  $itemClass = match($journal->status) {
      'Disetujui_Final' => 'is-approved',
      'Revisi_Guru' => 'is-revision',
      default => 'is-waiting',
  };
  $badgeClass = match($journal->status) {
      'Disetujui_Final' => 'badge-approved',
      'Revisi_Guru' => 'badge-revision',
      'Draft' => 'badge-info',
      default => 'badge-waiting',
  };
  $showStudentIdentity = ($viewerRole ?? 'SISWA') !== 'SISWA';
  $activities = $journal->current_activities;
  $dateSlug = $journal->tanggal->format('Y-m-d');
@endphp

<article class="journal-item {{ $itemClass }}">
  <div class="journal-top">
    <div>
      @if ($showStudentIdentity)
        <div class="journal-meta-title">
          {{ $journal->nama_siswa }} ({{ $journal->nomor_induk }}), {{ $journal->kelas }}
        </div>
        <div class="journal-meta-sub">
          {{ $journal->tanggal->format('d/m/Y') }} &bull; {{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }} &bull; {{ $journal->perusahaan }}
        </div>
      @else
        <div class="journal-meta-title">
          {{ $journal->tanggal->format('d/m/Y') }} &bull; {{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }}
        </div>
        <div class="journal-meta-sub">
          {{ $journal->perusahaan }}
        </div>
      @endif
    </div>

    <div class="journal-badges">
      <span class="badge badge-info">{{ $activities->count() }} Kegiatan &bull; {{ $journal->total_photos_count }} Foto</span>
      <span class="badge {{ $badgeClass }}">{{ $journal->status_label }}</span>
    </div>
  </div>

  <div class="journal-body">
    <div class="journal-content">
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
                  $dlFilename = "jurnal-{$dateSlug}-{$p['filename']}";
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
                    data-caption="Foto Dokumentasi: Kegiatan #{{ $act->urutan }} Foto #{{ $pIdx + 1 }} ({{ $journal->tanggal->format('d/m/Y') }})"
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

      @if ($journal->status === 'Revisi_Guru' && $journal->guru_note)
        <div class="guru-note-box revision">
          <strong>Catatan Revisi Guru:</strong> {{ $journal->guru_note }}
        </div>
      @elseif ($journal->status === 'Disetujui_Final')
        <div class="guru-note-box approved">
          <strong>Disetujui Final oleh:</strong> {{ $journal->guru_approved_by ?? '-' }}
          ({{ $journal->guru_approved_at ? $journal->guru_approved_at->format('d/m/Y H:i') : '-' }})
          @if ($journal->guru_note)
            <div>Catatan: {{ $journal->guru_note }}</div>
          @endif
        </div>
      @endif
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
        <div class="sig-caption">Belum TTD Pemdis</div>
        <div class="sig-time">Status: Draft</div>
      @endif
    </div>
  </div>

  @if (($viewerRole ?? '') === 'SISWA')
    @if ($journal->isEditableBySiswa())
      <div class="journal-footer">
        <span class="lock-info">{{ $journal->isDraft() ? 'Draft belum dikirim ke Guru Pembimbing.' : 'Terbuka untuk perbaikan sesuai catatan guru (tanpa wajib TTD ulang Pemdis).' }}</span>
        <div class="item-actions">
          <a href="{{ $journal->isDraft() ? route('siswa.journals.create', ['draft' => $journal->id]) : route('siswa.journals.create', ['edit' => $journal->id]) }}" class="btn btn-primary btn-sm">
            {{ $journal->isDraft() ? 'Lanjutkan Draft' : 'Perbaiki Jurnal' }}
          </a>
          <button
            type="button"
            class="btn btn-danger btn-sm"
            data-modal-type="soft-delete"
            data-url="{{ route('siswa.journals.soft-delete', $journal, false) }}"
          >
            Hapus
          </button>
        </div>
      </div>
    @else
      <div class="journal-footer">
        <span class="lock-info">
          Terkunci: tidak dapat diedit atau dihapus karena berstatus {{ $journal->status_label }}.
        </span>
      </div>
    @endif
  @elseif (($viewerRole ?? '') === 'GURU' && $journal->status === 'Menunggu_Guru')
    <div class="journal-footer">
      <span class="lock-info">Menunggu keputusan validasi Guru Pembimbing.</span>
      <div class="item-actions">
        @php
          $guruActionQuery = array_filter(array_merge(
              request()->only(['status', 'search']),
              !empty($returnStudentId) ? ['return_student' => $returnStudentId] : []
          ), fn ($v) => $v !== null && $v !== '');
        @endphp
        <button
          type="button"
          class="btn btn-warning btn-sm"
          data-modal-type="guru-revise"
          data-url="{{ route('guru.journals.revise', array_merge(['journal' => $journal->id], $guruActionQuery), false) }}"
        >
          Minta Revisi
        </button>
        <button
          type="button"
          class="btn btn-success btn-sm"
          data-modal-type="guru-approve"
          data-url="{{ route('guru.journals.approve', array_merge(['journal' => $journal->id], $guruActionQuery), false) }}"
        >
          Setujui Final
        </button>
      </div>
    </div>
  @endif
</article>
