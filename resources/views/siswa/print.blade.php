@extends('layouts.app')

@section('title', 'Cetak Rekap Jurnal PKL — ' . $user->nama)

@section('content')
<div class="print-toolbar no-print">
  <a href="{{ route('siswa.dashboard') }}" class="btn btn-outline">&larr; Kembali ke Dashboard</a>
  <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Lembar Jurnal</button>
</div>

<section class="print-sheet">
  <div class="print-letterhead">
    <div class="print-school-name">SMK PRAKARYA INTERNASIONAL BANDUNG</div>
    <div class="print-doc-title">REKAPITULASI JURNAL KEGIATAN PRAKTIK KERJA LAPANGAN (PKL)</div>
    <div class="print-school-addr">Jl. Inhoftank No. 46-146, Pelindung Hewan, Kec. Astanaanyar, Kota Bandung</div>
  </div>

  <div class="print-meta">
    <div><strong>Nama Siswa:</strong> {{ $user->nama }}</div>
    <div><strong>Nomor Induk:</strong> {{ $user->nomor_induk }}</div>
    <div><strong>Kelas:</strong> {{ $user->kelas }}</div>
    <div><strong>Perusahaan PKL:</strong> {{ $user->perusahaan }}</div>
  </div>

  <table class="print-table">
    <thead>
      <tr>
        <th style="width: 4%;">No</th>
        <th style="width: 12%;">Tanggal &amp; Waktu</th>
        <th style="width: 14%;">Kategori</th>
        <th style="width: 30%;">Uraian Kegiatan &amp; Kendala</th>
        <th style="width: 22%;">Pengesahan Pemdis</th>
        <th style="width: 18%;">Status Validasi Guru</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($journals as $idx => $journal)
        <tr>
          <td style="text-align: center;">{{ $idx + 1 }}</td>
          <td>
            <div><strong>{{ $journal->tanggal->format('d/m/Y') }}</strong></div>
            <div>{{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }}</div>
          </td>
          <td>{{ $journal->kategori }}</td>
          <td>
            <div class="preserve-lines">{{ $journal->uraian }}</div>
            @if ($journal->kendala)
              <div style="margin-top: 4px;"><em>Kendala:</em> {{ $journal->kendala }}</div>
            @endif
          </td>
          <td class="print-sig-cell">
            <img class="print-sig-img" src="{{ $journal->signature_data }}" alt="TTD Pemdis">
            <div><strong>{{ $journal->pemdis_name }}</strong></div>
            <div style="font-size: 7.5pt;">{{ $journal->signed_at->format('d/m/Y H:i') }}</div>
          </td>
          <td>
            <div><strong>{{ $journal->status_label }}</strong></div>
            @if ($journal->status === 'Disetujui_Final')
              <div>{{ $journal->guru_approved_by }}</div>
              <div>{{ $journal->guru_approved_at ? $journal->guru_approved_at->format('d/m/Y H:i') : '' }}</div>
            @elseif ($journal->guru_note)
              <div>Catatan: {{ $journal->guru_note }}</div>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" style="text-align: center;">Belum ada data jurnal aktif.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="print-footer-sign">
    <div class="print-sign-col">
      <div>Mengetahui,<br>Pembimbing Perusahaan (Pemdis)</div>
      <div class="print-sign-space"></div>
      <div>( ___________________________ )</div>
    </div>
    <div class="print-sign-col">
      <div>Bandung, {{ now()->format('d/m/Y') }}<br>Guru Pembimbing PKL</div>
      <div class="print-sign-space"></div>
      <div>( ___________________________ )</div>
    </div>
  </div>
</section>
@endsection
