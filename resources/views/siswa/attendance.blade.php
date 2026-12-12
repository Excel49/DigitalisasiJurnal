@extends('layouts.app')

@section('title', 'Absensi Kehadiran PKL | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Absensi PKL (GPS & Selfie)')

@section('content')
@php
  $hasLocation = $user->hasPklCoordinates();
  $isLocked = $user->isPklLocationLocked();
  $checkedIn = $todayAttendance && $todayAttendance->hasCheckedIn();
  $checkedOut = $todayAttendance && $todayAttendance->hasCheckedOut();
@endphp

<div class="page-header">
  <div>
    <h1>Absensi Kehadiran PKL</h1>
    <p class="page-subtitle">
      {{ $user->nama }} ({{ $user->nomor_induk }}) &bull; {{ $user->kelas }} &bull; {{ $user->perusahaan ?: 'Tempat PKL belum diatur' }}
    </p>
  </div>
  <div class="page-actions">
    <a href="{{ route('siswa.journals.create') }}" class="btn btn-primary">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
        <path d="M12 20h9"></path>
        <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"></path>
      </svg>
      <span>Input Jurnal Harian</span>
    </a>
  </div>
</div>

<!-- KARTU STATISTIK PRESENSI -->
<div class="stats-grid">
  <div class="stat-card {{ !$checkedIn ? 'is-focal-warning' : '' }}">
    <div class="stat-card-top">
      <div class="stat-label">Status Hari Ini</div>
      <div class="stat-icon-box {{ !$checkedIn ? 'is-status-warning' : '' }}" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value-sm {{ $checkedOut ? 'text-success' : ($checkedIn ? 'text-primary' : 'text-warning') }}">
      @if ($checkedOut)
        Lengkap (Masuk &amp; Pulang)
      @elseif ($checkedIn)
        Sudah Masuk ({{ $todayAttendance->check_in_at->format('H:i') }})
      @else
        Belum Absen Masuk
      @endif
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Total Hari Hadir</div>
      <div class="stat-icon-box is-status-success" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
          <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
      </div>
    </div>
    <div class="stat-value text-success">{{ $stats['hadir'] }}</div>
  </div>

  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Hadir Lengkap (Masuk+Pulang)</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['lengkap'] }}</div>
  </div>

  <div class="stat-card">
    <div class="stat-card-top">
      <div class="stat-label">Radius Area PKL</div>
      <div class="stat-icon-box" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
          <circle cx="12" cy="10" r="3"></circle>
        </svg>
      </div>
    </div>
    <div class="stat-value text-primary">{{ $stats['radius'] }} m</div>
  </div>
</div>

<!-- KARTU 1: PENGATURAN TITIK KOORDINAT TEMPAT PKL -->
<section class="card" aria-labelledby="pkl-coord-heading">
  <div class="card-header">
    <h2 id="pkl-coord-heading" class="section-icon-heading">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <polygon points="3 11 22 2 13 21 11 13 3 11"></polygon>
      </svg>
      <span>Titik Koordinat Tempat PKL ({{ $user->perusahaan ?: 'Instansi Mitra' }})</span>
    </h2>
    @if ($isLocked)
      <span class="badge badge-approved">Terkunci &amp; Aktif</span>
    @else
      <span class="badge badge-waiting">Belum Didaftarkan</span>
    @endif
  </div>

  @if ($isLocked)
    <div class="coord-locked-banner">
      <div class="coord-locked-info">
        <div class="coord-pair">
          <span><strong>Latitude:</strong> {{ number_format($user->pkl_latitude, 6) }}</span>
          <span>&bull;</span>
          <span><strong>Longitude:</strong> {{ number_format($user->pkl_longitude, 6) }}</span>
          <span>&bull;</span>
          <span><strong>Batas Radius:</strong> Maks. {{ $stats['radius'] }} meter</span>
        </div>
        <p class="small-text" style="color: var(--text-muted);">
          Titik koordinat dikunci untuk mencegah perubahan lokasi di luar area PKL. Hubungi Administrator / Divisi Hubin apabila tempat PKL Anda berpindah.
        </p>
      </div>
      <a
        href="https://www.google.com/maps?q={{ $user->pkl_latitude }},{{ $user->pkl_longitude }}"
        target="_blank"
        rel="noopener noreferrer"
        class="btn btn-outline btn-sm"
      >
        Buka di Google Maps
      </a>
    </div>
  @else
    <p class="section-helper-text" style="margin-bottom: 1rem;">
      Masukkan koordinat tempat PKL Anda (bisa klik <strong>Ambil Titik GPS Saat Ini</strong> ketika Anda sedang berada di lokasi PKL, atau salin koordinat <code>Latitude, Longitude</code> dari Google Maps). Setelah disimpan, koordinat akan dikunci.
    </p>

    <form method="POST" action="{{ route('siswa.attendance.location', [], false) }}" id="pkl-location-form">
      @csrf
      <div class="form-grid-3">
        <div class="form-group">
          <label for="setup-lat">Latitude Tempat PKL <span class="req">*</span></label>
          <input
            type="text"
            id="setup-lat"
            name="latitude"
            value="{{ old('latitude', $user->pkl_latitude ?? '') }}"
            placeholder="Contoh: -6.938920"
            required
          >
        </div>

        <div class="form-group">
          <label for="setup-lng">Longitude Tempat PKL <span class="req">*</span></label>
          <input
            type="text"
            id="setup-lng"
            name="longitude"
            value="{{ old('longitude', $user->pkl_longitude ?? '') }}"
            placeholder="Contoh: 107.605610"
            required
          >
        </div>

        <div class="form-group" style="display: flex; flex-direction: column; justify-content: flex-end;">
          <button type="button" id="btn-detect-setup-gps" class="btn btn-outline-primary">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M12 2v3m0 14v3M2 12h3m14 0h3"></path>
            </svg>
            <span>Ambil Titik GPS Saat Ini</span>
          </button>
        </div>
      </div>

      <div id="setup-gps-feedback" class="small-text" style="margin-bottom: 0.85rem; color: var(--text-muted);"></div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          Simpan &amp; Kunci Titik Lokasi PKL
        </button>
      </div>
    </form>
  @endif
</section>

<!-- KARTU 2: FORM ABSEN MASUK / KELUAR (GEOFENCE + SELFIE WAJAH) -->
@if ($hasLocation)
  <section
    class="card"
    id="attendance-action-card"
    aria-labelledby="absen-today-heading"
    data-target-lat="{{ $user->pkl_latitude }}"
    data-target-lng="{{ $user->pkl_longitude }}"
    data-target-radius="{{ $stats['radius'] }}"
  >
    <div class="card-header">
      <h2 id="absen-today-heading" class="section-icon-heading">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
          <circle cx="12" cy="13" r="4"></circle>
        </svg>
        <span>Presensi Hari Ini ({{ now()->format('d/m/Y') }})</span>
      </h2>
      @if ($checkedOut)
        <span class="badge badge-approved">Selesai Masuk &amp; Pulang</span>
      @elseif ($checkedIn)
        <span class="badge badge-info">Giliran Absen Keluar / Pulang</span>
      @else
        <span class="badge badge-waiting">Giliran Absen Masuk</span>
      @endif
    </div>

    @if ($checkedIn && $checkedOut)
      <div class="alert alert-success" role="status" style="margin-bottom: 0;">
        <strong>Absensi PKL hari ini telah lengkap!</strong>
        Anda tercatat Absen Masuk pukul <strong>{{ $todayAttendance->check_in_at->format('H:i') }} WIB</strong> ({{ $todayAttendance->check_in_distance_meters }} m) dan Absen Pulang pukul <strong>{{ $todayAttendance->check_out_at->format('H:i') }} WIB</strong> ({{ $todayAttendance->check_out_distance_meters }} m).
      </div>
    @else
      @php
        $actionRoute = !$checkedIn
            ? route('siswa.attendance.check-in', [], false)
            : route('siswa.attendance.check-out', [], false);
        $actionLabel = !$checkedIn ? 'Absen Masuk PKL Sekarang' : 'Absen Keluar / Pulang PKL Sekarang';
      @endphp

      <form
        method="POST"
        action="{{ $actionRoute }}"
        enctype="multipart/form-data"
        id="attendance-checkin-form"
        novalidate
      >
        @csrf
        <input type="hidden" name="latitude" id="att-lat" value="">
        <input type="hidden" name="longitude" id="att-lng" value="">
        <input type="hidden" name="selfie_data" id="att-selfie-data" value="">

        <div class="attendance-capture-grid">
          <!-- PANEL KIRI: CEK JARAK GPS AREA PKL -->
          <div class="attendance-panel">
            <div class="attendance-panel-head">
              <span class="panel-step-badge">Syarat 1</span>
              <h3>Verifikasi Posisi di Area PKL</h3>
            </div>

            <div id="gps-status-box" class="gps-status-box is-pending">
              <div class="gps-status-title" id="gps-status-title">Mendeteksi lokasi GPS Anda...</div>
              <div class="gps-status-sub" id="gps-status-sub">Pastikan GPS / Izin Lokasi browser aktif dan Anda berada maksimal {{ $stats['radius'] }} meter dari tempat PKL.</div>
            </div>

            <button type="button" id="btn-refresh-gps" class="btn btn-outline-primary btn-sm">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                <polyline points="23 4 23 10 17 10"></polyline>
                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
              </svg>
              <span>Perbarui Lokasi GPS Saya</span>
            </button>
          </div>

          <!-- PANEL KANAN: KAMERA SELFIE WAJAH ANTI TITIP ABSEN -->
          <div class="attendance-panel">
            <div class="attendance-panel-head">
              <span class="panel-step-badge">Syarat 2</span>
              <h3>Selfie Wajah (Anti Titip Absen)</h3>
            </div>

            <div class="selfie-stage">
              <video id="selfie-video" class="selfie-video hidden" width="480" height="360" autoplay playsinline muted></video>
              <img id="selfie-preview-img" class="selfie-preview-img hidden" src="" alt="Hasil foto selfie wajah" width="480" height="360">
              <div id="selfie-placeholder" class="selfie-placeholder">
                <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                  <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                  <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Nyalakan kamera depan dan ambil foto selfie wajah di lokasi PKL</span>
              </div>
              <canvas id="selfie-canvas" width="480" height="360" class="hidden"></canvas>
            </div>

            <div class="selfie-controls">
              <button type="button" id="btn-start-camera" class="btn btn-outline-primary btn-sm">
                Buka Kamera Selfie
              </button>
              <button type="button" id="btn-capture-selfie" class="btn btn-primary btn-sm hidden">
                Ambil Foto Wajah
              </button>
              <button type="button" id="btn-retake-selfie" class="btn btn-outline btn-sm hidden">
                Ulangi Selfie
              </button>
            </div>

            <div class="selfie-fallback-wrap">
              <label for="selfie-file-input" class="small-text" style="display:block; color: var(--text-muted); margin-bottom: 0.25rem;">
                Atau ambil langsung dari kamera depan ponsel:
              </label>
              <input
                type="file"
                id="selfie-file-input"
                name="selfie_photo"
                accept="image/jpeg,image/png,image/webp"
                capture="user"
              >
            </div>
          </div>
        </div>

        <div class="action-submit-zone">
          <div id="attendance-inline-popup" class="inline-action-popup hidden" role="alert">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span id="attendance-popup-text"></span>
          </div>

          <div class="form-actions">
            <button type="submit" id="btn-submit-attendance" class="btn {{ !$checkedIn ? 'btn-primary' : 'btn-success' }} btn-lg">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
              <span>{{ $actionLabel }}</span>
            </button>
          </div>
        </div>
      </form>
    @endif
  </section>
@endif

<!-- KARTU 3: RIWAYAT ABSENSI HARIAN -->
<section class="card" aria-labelledby="att-history-heading">
  <div class="card-header">
    <h2 id="att-history-heading" class="section-icon-heading">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="16" y1="2" x2="16" y2="6"></line>
        <line x1="8" y1="2" x2="8" y2="6"></line>
        <line x1="3" y1="10" x2="21" y2="10"></line>
      </svg>
      <span>Riwayat Absensi Masuk &amp; Pulang</span>
    </h2>
  </div>

  @if ($attendances->isEmpty())
    <div class="empty-state">Belum ada catatan absensi PKL yang terekam.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Absen Masuk &amp; Jarak</th>
            <th>Selfie Masuk</th>
            <th>Absen Pulang &amp; Jarak</th>
            <th>Selfie Pulang</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($attendances as $att)
            <tr>
              <td data-label="Tanggal">
                <strong>{{ $att->tanggal->format('d/m/Y') }}</strong>
              </td>
              <td data-label="Absen Masuk">
                @if ($att->hasCheckedIn())
                  <div><strong>{{ $att->check_in_at->format('H:i') }} WIB</strong></div>
                  <div class="small-muted">{{ $att->check_in_distance_meters }} m dari titik PKL</div>
                @else
                  <span class="small-muted">-</span>
                @endif
              </td>
              <td data-label="Selfie Masuk">
                @if ($att->check_in_selfie_path)
                  <img
                    src="{{ $att->check_in_selfie_url }}"
                    alt="Selfie Masuk {{ $att->tanggal->format('d/m/Y') }}"
                    width="54"
                    height="42"
                    loading="lazy"
                    class="att-selfie-thumb"
                    data-modal-type="zoom-photo"
                    data-src="{{ $att->check_in_selfie_url }}"
                    data-caption="Selfie Absen Masuk: {{ $att->tanggal->format('d/m/Y') }} ({{ $att->check_in_at?->format('H:i') }} WIB)"
                  >
                @else
                  <span class="small-muted">-</span>
                @endif
              </td>
              <td data-label="Absen Pulang">
                @if ($att->hasCheckedOut())
                  <div><strong>{{ $att->check_out_at->format('H:i') }} WIB</strong></div>
                  <div class="small-muted">{{ $att->check_out_distance_meters }} m dari titik PKL</div>
                @else
                  <span class="badge badge-waiting">Belum Absen Pulang</span>
                @endif
              </td>
              <td data-label="Selfie Pulang">
                @if ($att->check_out_selfie_path)
                  <img
                    src="{{ $att->check_out_selfie_url }}"
                    alt="Selfie Pulang {{ $att->tanggal->format('d/m/Y') }}"
                    width="54"
                    height="42"
                    loading="lazy"
                    class="att-selfie-thumb"
                    data-modal-type="zoom-photo"
                    data-src="{{ $att->check_out_selfie_url }}"
                    data-caption="Selfie Absen Pulang: {{ $att->tanggal->format('d/m/Y') }} ({{ $att->check_out_at?->format('H:i') }} WIB)"
                  >
                @else
                  <span class="small-muted">-</span>
                @endif
              </td>
              <td data-label="Status">
                @if ($att->hasCheckedIn() && $att->hasCheckedOut())
                  <span class="badge badge-approved">Hadir Lengkap</span>
                @else
                  <span class="badge badge-info">Sudah Masuk</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $attendances])
  @endif
</section>
@endsection
