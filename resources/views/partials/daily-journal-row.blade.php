@php
  $statusClass = match($journal->status) {
      'Disetujui_Final' => 'is-approved',
      'Revisi_Guru' => 'is-revision',
      'Draft' => 'is-draft',
      default => 'is-waiting',
  };
  $badgeClass = match($journal->status) {
      'Disetujui_Final' => 'badge-approved',
      'Revisi_Guru' => 'badge-revision',
      'Draft' => 'badge-info',
      default => 'badge-waiting',
  };
  $shortMonths = [
      1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR',
      5 => 'MEI', 6 => 'JUN', 7 => 'JUL', 8 => 'AGU',
      9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
  ];
  $monLabel = $shortMonths[(int) $journal->tanggal->month] ?? '';
  $activitiesCount = $journal->current_activities->count();
  $photosCount = $journal->total_photos_count;
  $detailUrl = $journal->isDraft()
      ? route('siswa.journals.create', ['draft' => $journal->id])
      : route('siswa.journals.show', $journal);
@endphp

<a href="{{ $detailUrl }}" class="daily-journal-card {{ $statusClass }}">
  <div class="daily-date-box" aria-hidden="true">
    <span class="daily-date-mon">{{ $monLabel }}</span>
    <span class="daily-date-day">{{ $journal->tanggal->format('d') }}</span>
  </div>

  <div class="daily-main-info">
    <div class="daily-title-row">
      <span class="daily-hari-tanggal">{{ $journal->formatted_hari_tanggal }}</span>
      <span class="daily-time-pill">{{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }}</span>
    </div>

    <div class="daily-sub-meta">
      <span class="hide-on-mobile">{{ $journal->perusahaan }} &bull;</span>
      <span>{{ $activitiesCount }} Kegiatan</span>
      <span>&bull; {{ $photosCount }} Foto</span>
      <span class="hide-on-mobile">&bull; Pemdis: {{ $journal->pemdis_name ?: 'Belum TTD' }}</span>
    </div>

    @if ($journal->status === 'Revisi_Guru' && $journal->guru_note)
      <div class="daily-revision-hint">
        <strong>Catatan Revisi:</strong> {{ \Illuminate\Support\Str::limit($journal->guru_note, 110) }}
      </div>
    @endif
  </div>

  <div class="daily-right-col">
    <div class="daily-badges">
      <span class="badge {{ $badgeClass }}">{{ $journal->status_label }}</span>
    </div>
    <span class="daily-detail-cta">{{ $journal->isDraft() ? 'Lanjutkan Draft' : 'Lihat Detail' }}</span>
  </div>
</a>
