@extends('layouts.app')

@section('title', 'Data Siswa Bimbingan: ' . $student->nama . ' — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Detail Siswa Bimbingan')

@section('content')
@php
  $studentAvatar = $student->profilePhotoUrl();
  $guruPembimbingNama = $student->guruPembimbing?->nama ?? $user->nama;
@endphp

<div class="page-header">
  <div>
    <div class="back-link-row">
      <a href="{{ route('guru.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard Guru</a>
    </div>
    <h1>{{ $student->nama }}</h1>
    <p class="page-subtitle">
      NIS {{ $student->nomor_induk }} &bull; {{ $student->kelas }} &bull; {{ $student->perusahaan ?: 'Tempat PKL belum diatur' }}
    </p>
  </div>

  <div class="page-actions export-actions-group">
    <a href="{{ route('guru.students.export.pdf', $student) }}" class="btn btn-export-pdf btn-sm">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <path d="M12 18v-6"></path>
        <polyline points="9 15 12 18 15 15"></polyline>
      </svg>
      <span>Unduh PDF Siswa</span>
    </a>
    <a href="{{ route('guru.students.export.excel', $student) }}" class="btn btn-export-excel btn-sm">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
        <path d="M3 9h18"></path>
        <path d="M3 15h18"></path>
        <path d="M9 3v18"></path>
      </svg>
      <span>Unduh Excel Siswa</span>
    </a>
  </div>
</div>

<!-- KARTU DATA LENGKAP SISWA BIMBINGAN -->
<section class="card student-biodata-card" aria-labelledby="biodata-siswa-heading">
  <div class="card-header">
    <h2 id="biodata-siswa-heading">Informasi &amp; Biodata Siswa PKL</h2>
    <span class="badge badge-info">Kode Akun: {{ $student->kode_user }}</span>
  </div>

  <div class="student-biodata-layout">
    <div class="student-biodata-avatar-col">
      <div class="student-biodata-avatar">
        @if ($studentAvatar)
          <img src="{{ $studentAvatar }}" alt="Foto Profil {{ $student->nama }}">
        @else
          <span>{{ $student->initials() }}</span>
        @endif
      </div>
      <span class="badge badge-approved">Siswa Bimbingan Aktif</span>
    </div>

    <dl class="student-biodata-grid">
      <div>
        <dt>Nama Lengkap Siswa</dt>
        <dd>{{ $student->nama }}</dd>
      </div>
      <div>
        <dt>NIS / Nomor Induk</dt>
        <dd>{{ $student->nomor_induk }}</dd>
      </div>
      <div>
        <dt>Kelas / Kompetensi</dt>
        <dd>{{ $student->kelas }}</dd>
      </div>
      <div>
        <dt>Perusahaan / Instansi PKL</dt>
        <dd>{{ $student->perusahaan ?: 'Belum diatur' }}</dd>
      </div>
      <div>
        <dt>Pembimbing Perusahaan (Pemdis)</dt>
        <dd>{{ $studentStats['latest_pemdis'] ?: 'Belum tercatat pada jurnal' }}</dd>
      </div>
      <div>
        <dt>Guru Pembimbing Sekolah</dt>
        <dd>{{ $guruPembimbingNama }}</dd>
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
        <dt>Total Aktivitas &amp; Dokumentasi</dt>
        <dd>{{ $studentStats['activities'] }} Kegiatan &bull; {{ $studentStats['photos'] }} Foto Dokumentasi</dd>
      </div>
    </dl>
  </div>
</section>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Jurnal Siswa</div>
    <div class="stat-value text-primary">{{ $studentStats['total'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menunggu Validasi</div>
    <div class="stat-value text-warning">{{ $studentStats['waiting'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Disetujui Final</div>
    <div class="stat-value text-success">{{ $studentStats['approved'] }}</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Perlu Revisi</div>
    <div class="stat-value text-danger">{{ $studentStats['revision'] }}</div>
  </div>
</div>

<!-- DAFTAR SELURUH JURNAL HARIAN MILIK SISWA INI -->
<section class="card" aria-labelledby="student-journals-heading">
  <div class="card-header">
    <h2 id="student-journals-heading">Riwayat Jurnal Harian — {{ $student->nama }}</h2>
    <form method="GET" action="{{ route('guru.students.show', $student, false) }}" class="toolbar-form">
      <select name="status" aria-label="Filter status jurnal siswa" onchange="this.form.submit()">
        <option value="ALL" {{ $statusFilter === 'ALL' ? 'selected' : '' }}>Semua Status</option>
        <option value="Menunggu_Guru" {{ $statusFilter === 'Menunggu_Guru' ? 'selected' : '' }}>Menunggu Validasi</option>
        <option value="Disetujui_Final" {{ $statusFilter === 'Disetujui_Final' ? 'selected' : '' }}>Disetujui Final</option>
        <option value="Revisi_Guru" {{ $statusFilter === 'Revisi_Guru' ? 'selected' : '' }}>Perlu Revisi</option>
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
</section>
@endsection
