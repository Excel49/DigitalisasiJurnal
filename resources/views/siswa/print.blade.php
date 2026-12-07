@extends('layouts.app')

@section('title', 'Cetak Rekap Jurnal PKL — ' . $user->nama)
@section('breadcrumb', 'Cetak Rekap Jurnal')

@section('content')
<div class="print-toolbar no-print">
  <a href="{{ route('siswa.dashboard') }}" class="btn btn-outline">&larr; Kembali ke Dashboard</a>
  <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Lembar Jurnal</button>
</div>

<section class="print-sheet">
  <div class="print-letterhead">
    <img src="{{ asset('images/logo-smkpi.png') }}" alt="Logo SMK PI" class="print-school-logo">
    <div class="print-letterhead-text">
      <div class="print-school-name">SMK PRAKARYA INTERNASIONAL BANDUNG</div>
      <div class="print-doc-title">REKAPITULASI JURNAL KEGIATAN PRAKTIK KERJA LAPANGAN (PKL)</div>
      <div class="print-school-addr">Jl. Inhoftank No. 46-146, Pelindung Hewan, Kec. Astanaanyar, Kota Bandung</div>
    </div>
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
        <th style="width: 11%;">Tanggal</th>
        <th style="width: 48%;">Rincian Kegiatan &amp; Foto Dokumentasi</th>
        <th style="width: 20%;">Pengesahan Pemdis</th>
        <th style="width: 17%;">Validasi Guru</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($journals as $idx => $journal)
        <tr>
          <td style="text-align: center;">{{ $idx + 1 }}</td>
          <td>
            <div><strong>{{ $journal->tanggal->format('d/m/Y') }}</strong></div>
            <div>{{ $journal->jam_mulai }} &ndash; {{ $journal->jam_selesai }}</div>
            <div style="font-size: 7.5pt;">({{ $journal->current_activities->count() }} kegiatan)</div>
          </td>
          <td>
            @foreach ($journal->current_activities as $act)
              <div class="print-act-item">
                <div>
                  <div>
                    <strong>#{{ $act->urutan }} [{{ $act->jam_mulai }}&ndash;{{ $act->jam_selesai }}] {{ $act->kategori }}</strong>
                  </div>
                  <div class="preserve-lines">{{ $act->uraian }}</div>
                  @if ($act->kendala)
                    <div style="margin-top: 2px;"><em>Kendala:</em> {{ $act->kendala }}</div>
                  @endif
                </div>
                <div class="print-act-photos">
                  @foreach ($act->photo_items as $pIdx => $p)
                    <img class="print-act-photo" src="{{ $p['url'] }}" alt="Foto #{{ $pIdx + 1 }} Kegiatan #{{ $act->urutan }}">
                  @endforeach
                </div>
              </div>
            @endforeach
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
          <td colspan="5" style="text-align: center;">Belum ada data jurnal aktif.</td>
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
