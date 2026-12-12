@extends('layouts.app')

@section('title', 'Detail Siswa: ' . $student->nama . ' | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Detail Informasi Siswa')

@section('content')
@php
  $studentAvatar = $student->profilePhotoUrl();
  $guruPembimbingNama = $student->guruPembimbing?->nama ?? $user->nama;
@endphp

<div class="page-header">
  <div>
    <div class="back-link-row">
      <a href="{{ route('guru.students.index') }}" class="back-link">&larr; Kembali ke Daftar Siswa Bimbingan</a>
    </div>
    <h1>Detail Informasi Siswa</h1>
    <p class="page-subtitle">Informasi profil, penempatan PKL, dan riwayat jurnal harian atas nama <strong>{{ $student->nama }}</strong>.</p>
  </div>

  <div class="page-actions export-actions-group">
    <a href="{{ route('guru.students.export.pdf', $student) }}" class="btn btn-export-pdf btn-sm">
      <span>Unduh PDF Siswa</span>
    </a>
    <a href="{{ route('guru.students.export.excel', $student) }}" class="btn btn-export-excel btn-sm">
      <span>Unduh Excel Siswa</span>
    </a>
  </div>
</div>

<!-- KARTU INFORMASI LENGKAP SISWA (HANYA BACA / TANPA BISA DIEDIT) -->
<section class="card student-biodata-card" aria-labelledby="biodata-siswa-heading">
  <div class="card-header">
    <h2 id="biodata-siswa-heading">Informasi &amp; Biodata Siswa PKL</h2>
    <span class="badge badge-muted">Data Hanya Baca (Read-Only)</span>
  </div>

  <div class="student-biodata-layout">
    <div class="student-biodata-avatar-col">
      <div class="student-biodata-avatar">
        @if ($studentAvatar)
          <img src="{{ $studentAvatar }}" alt="Foto Profil {{ $student->nama }}" width="92" height="92">
        @else
          <span>{{ $student->initials() }}</span>
        @endif
      </div>
      <span class="badge badge-approved">Siswa Bimbingan</span>
    </div>

    <dl class="student-biodata-grid">
      <div>
        <dt>ID Siswa / NIS</dt>
        <dd>{{ $student->nomor_induk }}</dd>
      </div>
      <div>
        <dt>Kode Pengguna</dt>
        <dd>{{ $student->kode_user }}</dd>
      </div>
      <div>
        <dt>Nama Lengkap Siswa</dt>
        <dd>{{ $student->nama }}</dd>
      </div>
      <div>
        <dt>Kelas &amp; Jurusan</dt>
        <dd>{{ $student->kelas }}</dd>
      </div>
      <div>
        <dt>Perusahaan / Tempat PKL</dt>
        <dd>{{ $student->perusahaan ?: 'Belum diatur' }}</dd>
      </div>
      <div>
        <dt>Pembimbing Perusahaan (Pemdis)</dt>
        <dd>{{ $studentStats['latest_pemdis'] ?: 'Belum tercatat pada jurnal' }}</dd>
      </div>
      <div>
        <dt>Alamat Email</dt>
        <dd>{{ $student->email ?: 'Belum diatur oleh siswa' }}</dd>
      </div>
      <div>
        <dt>Nomor Telepon / WhatsApp</dt>
        <dd>{{ $student->no_telepon ?: 'Belum diatur oleh siswa' }}</dd>
      </div>
      <div>
        <dt>Guru Pembimbing Sekolah</dt>
        <dd>{{ $guruPembimbingNama }}</dd>
      </div>
      <div>
        <dt>Jurnal Terakhir Diisi</dt>
        <dd>{{ $studentStats['last_date'] ?: 'Belum ada jurnal' }}</dd>
      </div>
      <div>
        <dt>Total Aktivitas &amp; Foto</dt>
        <dd>{{ $studentStats['activities'] }} Kegiatan &bull; {{ $studentStats['photos'] }} Foto</dd>
      </div>
      <div>
        <dt>Rekap Status Jurnal</dt>
        <dd>{{ $studentStats['total'] }} Total ({{ $studentStats['approved'] }} Disetujui, {{ $studentStats['waiting'] }} Menunggu, {{ $studentStats['revision'] }} Revisi)</dd>
      </div>
      <div>
        <dt>Koordinat Tempat PKL</dt>
        <dd>
          @if ($student->hasPklCoordinates())
            {{ number_format($student->pkl_latitude, 6) }}, {{ number_format($student->pkl_longitude, 6) }} (Radius {{ $student->pkl_radius_meters ?: 150 }} m)
          @else
            Belum didaftarkan siswa
          @endif
        </dd>
      </div>
      <div>
        <dt>Total Kehadiran Absensi</dt>
        <dd>{{ $studentStats['attendances_count'] ?? 0 }} Hari Tercatat</dd>
      </div>
    </dl>
  </div>
</section>

<!-- RIWAYAT ABSENSI GPS & SELFIE WAJAH SISWA -->
<section class="card" aria-labelledby="student-att-heading">
  <div class="card-header">
    <h2 id="student-att-heading" class="section-icon-heading">
      <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
        <circle cx="12" cy="10" r="3"></circle>
      </svg>
      <span>Riwayat Absensi GPS &amp; Selfie Wajah ({{ $student->nama }})</span>
    </h2>
  </div>

  @if (empty($attendances) || $attendances->isEmpty())
    <div class="empty-state">Belum ada rekaman absensi masuk/pulang dari siswa ini.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Jam Masuk &amp; Jarak GPS</th>
            <th>Selfie Masuk</th>
            <th>Jam Pulang &amp; Jarak GPS</th>
            <th>Selfie Pulang</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($attendances as $att)
            <tr>
              <td data-label="Tanggal"><strong>{{ $att->tanggal->format('d/m/Y') }}</strong></td>
              <td data-label="Jam Masuk">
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
                    alt="Selfie Masuk {{ $student->nama }}"
                    width="54"
                    height="42"
                    loading="lazy"
                    class="att-selfie-thumb"
                    data-modal-type="zoom-photo"
                    data-src="{{ $att->check_in_selfie_url }}"
                    data-caption="Selfie Masuk {{ $student->nama }}: {{ $att->tanggal->format('d/m/Y') }} ({{ $att->check_in_at?->format('H:i') }} WIB)"
                  >
                @else
                  <span class="small-muted">-</span>
                @endif
              </td>
              <td data-label="Jam Pulang">
                @if ($att->hasCheckedOut())
                  <div><strong>{{ $att->check_out_at->format('H:i') }} WIB</strong></div>
                  <div class="small-muted">{{ $att->check_out_distance_meters }} m dari titik PKL</div>
                @else
                  <span class="badge badge-waiting">Belum Pulang</span>
                @endif
              </td>
              <td data-label="Selfie Pulang">
                @if ($att->check_out_selfie_path)
                  <img
                    src="{{ $att->check_out_selfie_url }}"
                    alt="Selfie Pulang {{ $student->nama }}"
                    width="54"
                    height="42"
                    loading="lazy"
                    class="att-selfie-thumb"
                    data-modal-type="zoom-photo"
                    data-src="{{ $att->check_out_selfie_url }}"
                    data-caption="Selfie Pulang {{ $student->nama }}: {{ $att->tanggal->format('d/m/Y') }} ({{ $att->check_out_at?->format('H:i') }} WIB)"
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
  @endif
</section>

<!-- RIWAYAT JURNAL HARIAN SISWA TERSEBUT -->
<section class="card" aria-labelledby="student-journals-heading">
  <div class="card-header">
    <h2 id="student-journals-heading">Riwayat Jurnal Harian ({{ $student->nama }})</h2>
    <form method="GET" action="{{ route('guru.students.show', $student, false) }}" class="toolbar-form">
      <select name="status" aria-label="Filter status jurnal siswa" onchange="this.form.submit()">
        <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status ({{ $studentStats['total'] }})</option>
        <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Validasi ({{ $studentStats['waiting'] }})</option>
        <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Perlu Revisi ({{ $studentStats['revision'] }})</option>
        <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final ({{ $studentStats['approved'] }})</option>
      </select>
    </form>
  </div>

  <div class="journal-list">
    @forelse ($journals as $journal)
      @include('partials.journal-card', [
          'journal' => $journal,
          'viewerRole' => 'GURU',
          'returnStudentId' => $student->id,
      ])
    @empty
      <div class="empty-state">Belum ada jurnal harian siswa ini yang sesuai dengan filter status.</div>
    @endforelse
  </div>

  @include('partials.pagination', ['paginator' => $journals])
</section>
@endsection
