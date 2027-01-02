<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Verifikasi {{ $data['tahun'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 18px 0 6px; }
        p.meta { margin: 0 0 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
        th, td { border: 1px solid #999; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        td.n, th.n { text-align: center; }
        tr { page-break-inside: avoid; }
        .aksi { margin: 10px 0; }
        .catatan { margin-top: 14px; color: #444; }
        @media print { .aksi { display: none; } }
    </style>
</head>
<body>
@php($status = \App\Services\RekapVerifikasiService::STATUS)
@php($p = $data['progres'])
<div class="aksi"><button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>

<h1>Rekapitulasi Hasil Verifikasi</h1>
<p class="meta">Tahun ukur {{ $data['tahun'] }} · {{ $data['nama_opd'] ?? 'Semua OPD' }} · dibuat {{ now()->format('d-m-Y H:i') }}</p>

<table>
    <tr><th>Total klaim</th>@foreach ($status as $s)<th class="n">{{ $s }}</th>@endforeach<th class="n">Progres</th><th class="n">Rata-rata waktu tinjauan</th></tr>
    <tr>
        <td class="n">{{ $data['total_klaim'] }}</td>
        @foreach ($status as $s)<td class="n">{{ $data['per_status'][$s] }}</td>@endforeach
        <td class="n">{{ $p['persen'] }}% ({{ $p['selesai'] }}/{{ $p['diajukan'] }})</td>
        <td class="n">{{ $data['waktu_tinjauan']['rata_jam'] !== null ? $data['waktu_tinjauan']['rata_jam'].' jam' : '-' }}</td>
    </tr>
</table>

<h2>Per indikator</h2>
<table>
    <tr><th class="n">No</th><th>Indikator</th><th class="n">Total</th>@foreach ($status as $s)<th class="n">{{ $s }}</th>@endforeach</tr>
    @foreach ($data['per_indikator'] as $r)
        <tr><td class="n">{{ $r['nomor'] }}</td><td>{{ $r['nama'] }}{{ $r['wajib'] ? ' (wajib)' : '' }}</td><td class="n">{{ $r['total'] }}</td>@foreach ($status as $s)<td class="n">{{ $r[$s] }}</td>@endforeach</tr>
    @endforeach
</table>

<h2>Per inovasi</h2>
<table>
    <tr><th>Inovasi</th><th>OPD</th><th>Jenis</th><th class="n">Total</th>@foreach ($status as $s)<th class="n">{{ $s }}</th>@endforeach<th class="n">Progres</th><th>Kelengkapan</th></tr>
    @forelse ($data['per_inovasi'] as $r)
        <tr>
            <td>{{ $r['nama'] }}</td><td>{{ $r['opd'] ?? '-' }}</td><td>{{ $r['jenis'] ?? 'Belum diisi' }}</td><td class="n">{{ $r['total'] }}</td>
            @foreach ($status as $s)<td class="n">{{ $r[$s] }}</td>@endforeach
            <td class="n">{{ $r['persen'] }}%</td>
            <td>
                @if ($r['tanpa_eviden'])Tanpa eviden: {{ implode(', ', $r['tanpa_eviden']) }}<br>@endif
                @if ($r['belum_diverifikasi'])Belum diverifikasi: {{ implode(', ', $r['belum_diverifikasi']) }}@endif
                @if (! $r['tanpa_eviden'] && ! $r['belum_diverifikasi']) Lengkap @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ 6 + count($status) }}">Belum ada klaim untuk filter ini.</td></tr>
    @endforelse
</table>

<h2>Per OPD</h2>
<table>
    <tr><th>OPD</th><th class="n">Inovasi</th><th class="n">Total klaim</th><th class="n">Selesai</th><th class="n">Sisa</th><th class="n">Menunggu Eviden</th></tr>
    @forelse ($data['per_opd'] as $r)
        <tr><td>{{ $r['nama'] }}</td><td class="n">{{ $r['jumlah_inovasi'] }}</td><td class="n">{{ $r['total'] }}</td><td class="n">{{ $r['selesai'] }}</td><td class="n">{{ $r['sisa'] }}</td><td class="n">{{ $r['Menunggu Eviden'] }}</td></tr>
    @empty
        <tr><td colspan="6">Belum ada klaim untuk filter ini.</td></tr>
    @endforelse
</table>

<p class="catatan">Rekapitulasi ini tidak menghitung skor IID atau kematangan inovasi; perhitungan tersebut kewenangan BRIDA/Kemendagri (SRS UC-11).</p>
</body>
</html>
