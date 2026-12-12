@extends('layouts.app')

@section('title', 'Siswa Bimbingan PKL | Portal Jurnal PKL SMK PI')
@section('breadcrumb', 'Siswa Bimbingan')

@section('content')
<div class="page-header">
  <div>
    <h1>Daftar Siswa Bimbingan</h1>
    <p class="page-subtitle">Daftar siswa PKL di bawah bimbingan Anda. Klik tombol <strong>Detail</strong> untuk melihat seluruh informasi siswa.</p>
  </div>
</div>

<section class="card" aria-labelledby="guided-rows-heading">
  <div class="card-header">
    <h2 id="guided-rows-heading">Siswa Bimbingan ({{ $students->count() }} Siswa)</h2>
    <form method="GET" action="{{ route('guru.students.index', [], false) }}" class="toolbar-form">
      <input
        type="search"
        name="search"
        value="{{ $search }}"
        placeholder="Cari ID siswa / NIS, nama, atau kelas..."
        aria-label="Cari siswa bimbingan"
      >
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      @if ($search !== '')
        <a href="{{ route('guru.students.index') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </form>
  </div>

  @if ($students->isEmpty())
    <div class="empty-state">Tidak ada data siswa bimbingan yang ditemukan.</div>
  @else
    <div class="student-table-wrap">
      <table class="student-rows-table">
        <thead>
          <tr>
            <th style="width: 6%;">No</th>
            <th style="width: 22%;">ID Siswa / NIS</th>
            <th style="width: 40%;">Nama Siswa</th>
            <th style="width: 20%;">Kelas &amp; Jurusan</th>
            <th style="width: 12%; text-align: right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($students as $idx => $student)
            @php
              $sPhoto = $student->profilePhotoUrl();
            @endphp
            <tr>
              <td class="col-no" data-label="No">{{ $idx + 1 }}</td>
              <td data-label="ID Siswa / NIS">
                <span class="student-id-code">{{ $student->nomor_induk }}</span>
              </td>
              <td data-label="Nama Siswa">
                <div class="student-row-person">
                  <div class="student-row-avatar">
                    @if ($sPhoto)
                      <img src="{{ $sPhoto }}" alt="Foto {{ $student->nama }}" width="34" height="34" loading="lazy">
                    @else
                      <span>{{ $student->initials() }}</span>
                    @endif
                  </div>
                  <span class="student-row-name">{{ $student->nama }}</span>
                </div>
              </td>
              <td data-label="Kelas & Jurusan">
                <span class="badge badge-info">{{ $student->kelas }}</span>
              </td>
              <td class="col-action" data-label="Aksi">
                <a href="{{ route('guru.students.show', $student) }}" class="btn btn-primary btn-sm">
                  Detail
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
