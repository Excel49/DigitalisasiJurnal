@extends('layouts.app')

@section('title', 'Rekap Laporan PDF & Excel — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Rekap Laporan')

@section('content')
<div class="page-header">
  <div>
    <h1>Rekap Laporan Data &amp; Jurnal PKL</h1>
    <p class="page-subtitle">Unduh laporan keseluruhan seluruh siswa bimbingan maupun laporan jurnal masing-masing siswa dalam format PDF dan Excel.</p>
  </div>
</div>

<!-- KARTU 1: UNDUH DATA KESELURUHAN -->
<section class="card rekap-overall-card" aria-labelledby="rekap-overall-heading">
  <div class="rekap-overall-box">
    <div class="rekap-overall-info">
      <h2 id="rekap-overall-heading">Rekapitulasi Data Keseluruhan</h2>
      <p>
        Berisi daftar biodata seluruh <strong>{{ $stats['students'] }} siswa bimbingan</strong> beserta keseluruhan
        <strong>{{ $stats['total'] }} jurnal harian aktif</strong> ({{ $stats['approved'] }} disetujui final, {{ $stats['waiting'] }} menunggu validasi, {{ $stats['revision'] }} perlu revisi).
      </p>
    </div>

    <div class="export-actions-group">
      <a href="{{ route('guru.export.pdf') }}" class="btn btn-export-pdf">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <path d="M12 18v-6"></path>
          <polyline points="9 15 12 18 15 15"></polyline>
        </svg>
        <span>Unduh PDF Keseluruhan</span>
      </a>
      <a href="{{ route('guru.export.excel') }}" class="btn btn-export-excel">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <rect x="3" y="3" width="18" height="18" rx="2"></rect>
          <path d="M3 9h18"></path>
          <path d="M3 15h18"></path>
          <path d="M9 3v18"></path>
        </svg>
        <span>Unduh Excel Keseluruhan</span>
      </a>
    </div>
  </div>
</section>

<!-- KARTU 2: UNDUH DATA JURNAL SETIAP SISWA -->
<section class="card" aria-labelledby="rekap-per-student-heading">
  <div class="card-header">
    <h2 id="rekap-per-student-heading">Unduh Data Jurnal Setiap Siswa</h2>
    <form method="GET" action="{{ route('guru.rekap', [], false) }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari ID siswa / NIS, nama, atau kelas..."
        aria-label="Cari siswa untuk unduh rekap"
      >
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      @if ($search !== '')
        <a href="{{ route('guru.rekap') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </form>
  </div>

  @if ($students->isEmpty())
    <div class="empty-state">Tidak ada siswa bimbingan yang cocok dengan pencarian.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th style="width: 6%;">No</th>
            <th style="width: 16%;">ID Siswa / NIS</th>
            <th style="width: 28%;">Nama Siswa</th>
            <th style="width: 18%;">Kelas &amp; Jurusan</th>
            <th style="width: 12%;">Jurnal</th>
            <th style="width: 20%; text-align: right;">Unduh Laporan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($students as $idx => $student)
            <tr>
              <td class="col-no" data-label="No">{{ $idx + 1 }}</td>
              <td data-label="ID Siswa / NIS">
                <span class="student-id-code">{{ $student->nomor_induk }}</span>
              </td>
              <td data-label="Nama Siswa">
                <a href="{{ route('guru.students.show', $student) }}" class="student-row-link">
                  {{ $student->nama }}
                </a>
              </td>
              <td data-label="Kelas & Jurusan">
                <span class="badge badge-info">{{ $student->kelas }}</span>
              </td>
              <td data-label="Jurnal">
                <span class="badge badge-muted">{{ $student->journals->count() }} Jurnal</span>
              </td>
              <td class="col-action" data-label="Unduh Laporan">
                <div class="row-export-btns">
                  <a href="{{ route('guru.students.export.pdf', $student) }}" class="btn btn-export-pdf-outline btn-sm">
                    PDF
                  </a>
                  <a href="{{ route('guru.students.export.excel', $student) }}" class="btn btn-export-excel-outline btn-sm">
                    Excel
                  </a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
