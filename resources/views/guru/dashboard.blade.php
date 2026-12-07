@extends('layouts.app')

@section('title', 'Dashboard Guru Pembimbing — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Dashboard Guru Pembimbing')

@section('content')
<div class="page-header">
  <div>
    <h1>Dashboard Guru Pembimbing</h1>
    <p class="page-subtitle">Kelola siswa bimbingan PKL, verifikasi jurnal harian, dan unduh laporan PDF maupun Excel.</p>
  </div>

  <div class="page-actions export-actions-group">
    <a href="{{ route('guru.export.pdf') }}" class="btn btn-export-pdf btn-sm">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <path d="M12 18v-6"></path>
        <polyline points="9 15 12 18 15 15"></polyline>
      </svg>
      <span>Unduh PDF Keseluruhan</span>
    </a>
    <a href="{{ route('guru.export.excel') }}" class="btn btn-export-excel btn-sm">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
        <path d="M3 9h18"></path>
        <path d="M3 15h18"></path>
        <path d="M9 3v18"></path>
      </svg>
      <span>Unduh Excel Keseluruhan</span>
    </a>
  </div>
</div>

<div class="stats-grid stats-grid-5">
  <div class="stat-card">
    <div class="stat-label">Siswa Bimbingan</div>
    <div class="stat-value text-primary">{{ $stats['students'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Jurnal Aktif</div>
    <div class="stat-value text-primary">{{ $stats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menunggu Validasi</div>
    <div class="stat-value text-warning">{{ $stats['waiting'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Disetujui Final</div>
    <div class="stat-value text-success">{{ $stats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Perlu Revisi</div>
    <div class="stat-value text-danger">{{ $stats['revision'] }}</div>
  </div>
</div>

<!-- DAFTAR SISWA BIMBINGAN PKL -->
<section id="daftar-siswa-bimbingan" class="card" aria-labelledby="guided-students-heading">
  <div class="card-header">
    <div>
      <h2 id="guided-students-heading">Daftar Siswa Bimbingan PKL ({{ $students->count() }} Siswa)</h2>
      <p class="section-helper-text">Klik siswa untuk melihat profil lengkap dan seluruh jurnalnya, atau unduh PDF/Excel per siswa.</p>
    </div>
  </div>

  @if ($students->isEmpty())
    <div class="empty-state">Belum ada siswa PKL yang terdaftar dalam daftar bimbingan Anda.</div>
  @else
    <div class="guided-students-grid">
      @foreach ($students as $student)
        @php
          $sJournals = $student->journals;
          $sTotal = $sJournals->count();
          $sApproved = $sJournals->where('status', 'Disetujui_Final')->count();
          $sWaiting = $sJournals->where('status', 'Menunggu_Guru')->count();
          $sRevision = $sJournals->where('status', 'Revisi_Guru')->count();
          $sLatest = $sJournals->first();
          $sPhoto = $student->profilePhotoUrl();
        @endphp

        <article class="guided-student-card">
          <div class="guided-student-head">
            <div class="guided-student-avatar">
              @if ($sPhoto)
                <img src="{{ $sPhoto }}" alt="Foto {{ $student->nama }}">
              @else
                <span>{{ $student->initials() }}</span>
              @endif
            </div>

            <div class="guided-student-identity">
              <a href="{{ route('guru.students.show', $student) }}" class="guided-student-name">
                {{ $student->nama }}
              </a>
              <div class="guided-student-sub">
                <span>NIS: <strong>{{ $student->nomor_induk }}</strong></span>
                <span>&bull;</span>
                <span class="badge badge-info">{{ $student->kelas }}</span>
              </div>
            </div>
          </div>

          <dl class="guided-student-details">
            <div>
              <dt>Tempat PKL</dt>
              <dd>{{ $student->perusahaan ?: 'Belum diatur' }}</dd>
            </div>
            <div>
              <dt>Email</dt>
              <dd>{{ $student->email ?: 'Belum diatur' }}</dd>
            </div>
            <div>
              <dt>No. Telepon</dt>
              <dd>{{ $student->no_telepon ?: 'Belum diatur' }}</dd>
            </div>
            <div>
              <dt>Jurnal Terakhir</dt>
              <dd>{{ $sLatest?->tanggal ? $sLatest->tanggal->format('d/m/Y') : 'Belum ada jurnal' }}</dd>
            </div>
          </dl>

          <div class="guided-student-counters" aria-label="Ringkasan jurnal {{ $student->nama }}">
            <span class="counter-pill">Total <strong>{{ $sTotal }}</strong></span>
            <span class="counter-pill is-approved">Disetujui <strong>{{ $sApproved }}</strong></span>
            <span class="counter-pill is-waiting">Menunggu <strong>{{ $sWaiting }}</strong></span>
            <span class="counter-pill is-revision">Revisi <strong>{{ $sRevision }}</strong></span>
          </div>

          <div class="guided-student-footer">
            <a href="{{ route('guru.students.show', $student) }}" class="btn btn-primary btn-sm guided-detail-btn">
              Lihat Data &amp; Jurnal &rarr;
            </a>
            <div class="guided-export-btns">
              <a
                href="{{ route('guru.students.export.pdf', $student) }}"
                class="btn btn-export-pdf-outline btn-sm"
                title="Unduh PDF Jurnal {{ $student->nama }}"
              >
                PDF
              </a>
              <a
                href="{{ route('guru.students.export.excel', $student) }}"
                class="btn btn-export-excel-outline btn-sm"
                title="Unduh Excel Jurnal {{ $student->nama }}"
              >
                Excel
              </a>
            </div>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</section>

<!-- DAFTAR JURNAL AKTIF SISWA BIMBINGAN -->
<section id="daftar-jurnal-siswa" class="card" aria-labelledby="guru-list-heading">
  <div class="card-header">
    <h2 id="guru-list-heading">Daftar Jurnal Aktif Siswa</h2>
    <form method="GET" action="{{ route('guru.dashboard', [], false) }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari nama siswa, NIS, atau uraian..."
        aria-label="Cari jurnal siswa"
      >
      <select name="student_id" aria-label="Filter berdasarkan siswa" onchange="this.form.submit()">
        <option value="ALL" {{ $selectedStudentId === 'ALL' ? 'selected' : '' }}>Semua Siswa Bimbingan</option>
        @foreach ($students as $stOption)
          <option value="{{ $stOption->id }}" {{ $selectedStudentId === (string) $stOption->id ? 'selected' : '' }}>
            {{ $stOption->nama }} ({{ $stOption->nomor_induk }})
          </option>
        @endforeach
      </select>
      <select name="status" aria-label="Filter status jurnal" onchange="this.form.submit()">
        <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
        <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Validasi</option>
        <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
        <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Perlu Revisi</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
  </div>

  <div class="journal-list">
    @forelse ($journals as $journal)
      @include('partials.journal-card', ['journal' => $journal, 'viewerRole' => 'GURU'])
    @empty
      <div class="empty-state">Tidak ada jurnal aktif yang cocok dengan filter pencarian.</div>
    @endforelse
  </div>
</section>
@endsection
