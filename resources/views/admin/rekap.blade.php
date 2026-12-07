@extends('layouts.app')

@section('title', 'Rekap Laporan Sekolah (Hubin) — Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Rekap Laporan Sekolah')

@section('content')
<div class="page-header">
  <div>
    <h1>Rekap Laporan PKL Seluruh Siswa (Hubin)</h1>
    <p class="page-subtitle">Unduh rekapitulasi lintas kelas dan guru pembimbing maupun laporan jurnal per siswa dalam format PDF dan Excel.</p>
  </div>
</div>

<section class="card rekap-overall-card" aria-labelledby="admin-rekap-overall-heading">
  <div class="rekap-overall-box">
    <div class="rekap-overall-info">
      <h2 id="admin-rekap-overall-heading">Rekapitulasi Data Keseluruhan Sekolah</h2>
      <p>
        Mencakup seluruh <strong>{{ $stats['students'] }} siswa PKL</strong> beserta
        <strong>{{ $stats['total'] }} jurnal harian aktif</strong> ({{ $stats['approved'] }} disetujui final, {{ $stats['waiting'] }} menunggu validasi, {{ $stats['revision'] }} perlu revisi).
      </p>
    </div>

    <div class="export-actions-group">
      <a href="{{ route('admin.export.pdf') }}" class="btn btn-export-pdf">
        <span>Unduh PDF Keseluruhan</span>
      </a>
      <a href="{{ route('admin.export.excel') }}" class="btn btn-export-excel">
        <span>Unduh Excel Keseluruhan</span>
      </a>
    </div>
  </div>
</section>

<section class="card" aria-labelledby="admin-rekap-student-heading">
  <div class="card-header">
    <h2 id="admin-rekap-student-heading">Unduh Data Jurnal Setiap Siswa</h2>
    <form method="GET" action="{{ route('admin.rekap', [], false) }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari NIS, nama siswa, kelas, atau perusahaan..."
        aria-label="Cari siswa untuk unduh rekap"
      >
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      @if ($search !== '')
        <a href="{{ route('admin.rekap') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </form>
  </div>

  @if ($students->isEmpty())
    <div class="empty-state">Tidak ada siswa PKL yang cocok dengan pencarian.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th>No</th>
            <th>ID Siswa / NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas &amp; Jurusan</th>
            <th>Guru Pembimbing</th>
            <th>Jurnal</th>
            <th style="text-align: right;">Unduh Laporan</th>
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
                <span class="student-row-name">{{ $student->nama }}</span>
              </td>
              <td data-label="Kelas & Jurusan">
                <span class="badge badge-info">{{ $student->kelas }}</span>
              </td>
              <td data-label="Guru Pembimbing">
                {{ $student->guruPembimbing?->nama ?? 'Belum Ditugaskan' }}
              </td>
              <td data-label="Jurnal">
                <span class="badge badge-muted">{{ $student->journals->count() }} Jurnal</span>
              </td>
              <td class="col-action" data-label="Unduh Laporan">
                <div class="row-export-btns">
                  <a href="{{ route('admin.students.export.pdf', $student) }}" class="btn btn-export-pdf-outline btn-sm">
                    PDF
                  </a>
                  <a href="{{ route('admin.students.export.excel', $student) }}" class="btn btn-export-excel-outline btn-sm">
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
