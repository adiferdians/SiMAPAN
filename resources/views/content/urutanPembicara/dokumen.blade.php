<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $judul }}</title>
<style>
    @page { size: A4; margin: 20mm 20mm 20mm 25mm; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; color: #000; margin: 0; }
    .tengah { text-align: center; }
    .logo { display: block; margin: 0 auto 8pt; width: 40mm; }
    h1 { font-size: 12pt; margin: 0; text-align: center; font-weight: bold; }
    h1.judul { margin: 14pt 0 14pt; }
    table { width: 100%; border-collapse: collapse; }
    td, th { border: 1px solid #000; padding: 3pt 5pt; vertical-align: middle; }
    .kepala { table-layout: fixed; }
    .kepala td.l { font-weight: bold; }
    .kepala td.t { text-align: center; font-weight: bold; padding: 3pt 0; }
    .kepala ol { margin: 0; padding-left: 16pt; }
    .kepala .rata { text-align: justify; }
    .kaki td { font-weight: bold; padding: 6pt 5pt; }
    .pemb { page-break-before: always; }
    .pemb { table-layout: fixed; font-size: 12pt; }
    .pemb col.no { width: 16mm; }
    .pemb col.waktu { width: 25mm; }
    .pemb th { font-weight: bold; text-align: center; padding: 6pt 5pt; }
    .pemb td { text-align: center; padding: 6pt 5pt; }
    .pemb .no, .pemb .waktu { white-space: nowrap; }
    .pemb thead { display: table-header-group; }
    .pemb tr { page-break-inside: avoid; }
    .ttd.banyak { width: 100%; }
    .ttd-nama { display: flex; justify-content: space-around; gap: 12pt; }
    .ttd { width: 60mm; margin: 18pt 0 0 auto; text-align: center; page-break-inside: avoid; }
    .ttd .ruang { height: 50pt; }
    .alat { font-family: system-ui, sans-serif; background: #f1f7ea; border-bottom: 1px solid #cfdcc2; padding: 10px 16px; font-size: 14px; display: flex; gap: 12px; align-items: center; }
    .alat button { padding: 6px 14px; border-radius: 8px; border: 0; background: #548f12; color: #fff; font-weight: 700; cursor: pointer; }
    @media print { .alat { display: none; } }
    @media screen { .kertas { max-width: 170mm; margin: 16px auto; padding: 0 12px; } }
</style>
</head>
<body>
@if ($cetak)
<div class="alat"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button><span>Pada dialog cetak, pilih tujuan <b>Simpan sebagai PDF</b>.</span></div>
@endif
<div class="kertas">
    @if ($logo)<img class="logo" src="{{ $logo }}" alt="Logo Setjen DPD RI">@endif
    <h1>DEWAN PERWAKILAN DAERAH<br>REPUBLIK INDONESIA</h1>
    <h1 class="judul">LABEL URUTAN PEMBICARA</h1>

    <table class="kepala">
        <colgroup><col style="width: 26%"><col style="width: 3%"><col style="width: 21%"><col style="width: 50%"></colgroup>
        @foreach ([['Nama Rapat', $k['nama_rapat']], ['Tahun Sidang', $k['tahun_sidang']], ['Masa Persidangan', $k['masa']], ['Jenis Rapat', $k['jenis_rapat']],
                   ['Sifat Rapat', $k['sifat_rapat']], ['Hari, Tanggal Rapat', $k['hari_tanggal']], ['Tempat', $k['tempat']]] as [$l, $v])
        <tr><td class="l">{{ $l }}</td><td class="t">:</td><td colspan="2">{{ $v }}</td></tr>
        @endforeach
        <tr><td class="l">Waktu</td><td class="t">:</td><td colspan="2"><b>{{ $k['waktu'] ?: '-' }}</b></td></tr>
        <tr><td class="l">Acara</td><td class="t">:</td><td colspan="2" class="rata">{{ $k['acara'] ?: '-' }}</td></tr>
        <tr><td class="l">Pimpinan Rapat</td><td class="t">:</td><td colspan="2">@if ($k['pimpinan'])<ol>@foreach ($k['pimpinan'] as $n)<li>{{ $n }}</li>@endforeach</ol>@else - @endif</td></tr>
        <tr><td class="l">Sekretaris Rapat</td><td class="t">:</td><td colspan="2">{{ $k['sekretaris'] ?: '-' }}</td></tr>
        <tr><td class="l">Kehadiran Anggota</td><td class="t">:</td><td colspan="2">@if ($k['kehadiran'])<ol>@foreach ($k['kehadiran'] as $n)<li>{{ $n }}</li>@endforeach</ol>@else - @endif</td></tr>
        @foreach ($k['peserta_lain'] as $peran => $daftar)
        <tr><td class="l">{{ $peran }}</td><td class="t">:</td><td colspan="2"><ol>@foreach ($daftar as $n)<li>{{ $n }}</li>@endforeach</ol></td></tr>
        @endforeach
        <tr class="kaki"><td colspan="3">RAPAT DIMULAI: {{ $k['mulai'] ?: '-' }}</td><td>RAPAT SELESAI: {{ $k['selesai'] ?: '-' }}</td></tr>
    </table>

    <table class="pemb">
        <colgroup><col class="no"><col><col class="waktu"></colgroup>
        <thead><tr><th class="no">NO</th><th>PEMBICARA</th><th class="waktu">WAKTU</th></tr></thead>
        <tbody>
            @forelse ($baris as $i => [$n, $w])
            <tr><td class="no">{{ $i + 1 }}.</td><td>{{ $n }}</td><td class="waktu">{{ $w }}</td></tr>
            @empty
            <tr><td class="no"></td><td>-</td><td class="waktu"></td></tr>
            @endforelse
        </tbody>
    </table>

    @php $perekam = $k['perekam'] ?: ['..........................']; @endphp
    @if (count($perekam) === 1)
    <div class="ttd">
        PEREKAM
        <div class="ruang"></div>
        ( {{ $perekam[0] }} )
    </div>
    @else
    <div class="ttd banyak">
        PEREKAM
        <div class="ruang"></div>
        <div class="ttd-nama">@foreach ($perekam as $n)<span>( {{ $n }} )</span>@endforeach</div>
    </div>
    @endif
</div>
@if ($cetak)
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
