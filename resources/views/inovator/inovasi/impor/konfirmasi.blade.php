@extends('layouts.app')

@section('title', 'Konfirmasi Impor - ' . $imporLaporan->inovasi->nama_inovasi)

@section('content')
<div class="space-y-6 pb-20">
    <div class="flex items-center gap-4">
        <a href="{{ route('inovator.inovasi.show', $imporLaporan->id_inovasi) }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Konfirmasi Ekstraksi Laporan</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ $imporLaporan->nama_berkas }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-blue-800">Periksa Hasil Pemetaan</h3>
                <div class="mt-2 text-sm text-blue-700">
                    <p>Sistem telah mencoba memetakan indikator dari PDF ke indikator sistem. Centang baris yang ingin diimpor. Anda dapat mengedit pemetaan jika kurang tepat.</p>
                </div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <h3 class="text-sm font-medium text-red-800">Terdapat kesalahan pengisian:</h3>
            <ul class="mt-2 list-disc pl-5 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (!empty($nomorBerbeda) && $nomorBerbeda)
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
            <h3 class="text-sm font-medium text-yellow-800">Nomor Registrasi Berbeda</h3>
            <div class="mt-2 text-sm text-yellow-700">
                <p>Nomor registrasi pada laporan (<strong>{{ $nomorLaporan }}</strong>) berbeda dengan yang tersimpan (<strong>{{ $nomorTersimpan }}</strong>).</p>
                <label class="mt-2 inline-flex items-center">
                    <input type="checkbox" name="ganti_nomor_registrasi" value="1" form="form-konfirmasi" class="h-4 w-4 rounded border-yellow-300 text-yellow-600 focus:ring-yellow-500">
                    <span class="ml-2 text-sm text-yellow-700">Ganti nomor registrasi sistem dengan nomor dari laporan ini</span>
                </label>
            </div>
        </div>
    @endif

    @if (!empty($pemdaBerbeda))
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
            <h3 class="text-sm font-medium text-yellow-800">Laporan dari Pemerintah Daerah Lain</h3>
            <div class="mt-2 text-sm text-yellow-700">
                <p>Laporan ini milik <strong>{{ $pemdaLaporan }}</strong>, sedangkan aplikasi ini untuk <strong>{{ $pemdaAplikasi }}</strong>. Impor tetap bisa dilanjutkan; aturan replikasi memakai {{ $pemdaLaporan }} sebagai daerah asal.</p>
            </div>
        </div>
    @endif

    @if (!empty($tahunUkurBerbeda))
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
            <h3 class="text-sm font-medium text-yellow-800">Tahun Ukur Berbeda dengan Tahun Penilaian</h3>
            <div class="mt-2 text-sm text-yellow-700">
                <p>Tahun ukur inovasi ini <strong>{{ $tahunUkur ?: '-' }}</strong>, sedangkan penilaian yang berjalan adalah IID <strong>{{ $tahunIga }}</strong>. Rentang tahun bukti (T-0, T-1, T-2) dihitung dari tahun ukur; periksa isian Tahun Ukur sebelum melanjutkan.</p>
            </div>
        </div>
    @endif

    {{-- PERINGATAN BATAS TAUTAN --}}
    @if ($totalTautan > $maksTautan)
        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
            <h3 class="text-sm font-medium text-red-800">Perhatian: Laporan Melebihi Batas Tautan</h3>
            <div class="mt-2 text-sm text-red-700">
                <p>Laporan ini memuat <strong>{{ $totalTautan }}</strong> tautan bukti. Sistem dibatasi hanya akan memproses <strong>{{ $maksTautan }} tautan pertama</strong> ({{ $totalTautan - $maksTautan }} sisanya akan otomatis ditolak). Anda dapat menambahkan bukti yang tertinggal secara manual nantinya.</p>
            </div>
        </div>
    @endif

    <form id="form-konfirmasi" action="{{ route('inovator.impor-laporan.proses', $imporLaporan->id) }}" method="POST">
        @csrf
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            Pilih
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            Terbaca dari PDF
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            Pemetaan Sistem
                        </th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            Bukti Dukung
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach($imporLaporan->barises as $index => $baris)
                        @php
                            $isTidakTersedia = $baris->status_pemetaan === 'tidak_tersedia';
                            $isMapped = !empty($baris->id_indikator_terpetakan);
                            $isSelesai = $isMapped && in_array($baris->indikator->nomor_urut ?? null, $indikatorSelesaiNomorUrut ?? []);
                            $nomorUrutTerpetakan = $baris->indikator->nomor_urut ?? null;
                        @endphp
                        <tr class="{{ $isTidakTersedia ? 'bg-slate-200 opacity-60' : ($isSelesai ? 'bg-slate-50 opacity-60' : ($isMapped ? '' : 'bg-orange-50/50')) }}">
                            <td class="whitespace-nowrap px-4 py-4 align-top">
                                <input type="hidden" name="baris[{{ $index }}][id]" value="{{ $baris->id }}">
                                @if($isTidakTersedia)
                                    <span class="inline-block h-4 w-4 text-slate-400 bg-slate-300 rounded cursor-not-allowed text-center text-xs pt-[1px]" title="Tidak tersedia di laporan">-</span>
                                @elseif($isSelesai)
                                    <span class="inline-block h-4 w-4 text-slate-400 bg-slate-200 rounded cursor-not-allowed text-center text-xs pt-[1px]" title="Indikator ini sudah diverifikasi">✓</span>
                                @else
                                    <input type="checkbox" name="baris[{{ $index }}][pilih]" value="1" {{ (old('baris') !== null ? ! empty(old("baris.$index.pilih")) : $isMapped) ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-[#8B2424] focus:ring-[#8B2424]">
                                @endif
                            </td>
                            <td class="px-4 py-4 text-sm text-slate-900 align-top max-w-xs">
                                <div class="font-medium text-slate-800 mb-1">{{ $baris->nama_indikator_laporan }}</div>
                                <div class="text-xs text-slate-500 whitespace-pre-wrap">{{ Str::limit($baris->teks_informasi, 250) }}</div>
                                <div class="mt-2 text-[10px] font-medium text-slate-400">Hal: {{ $baris->buktis->pluck('halaman')->filter()->unique()->join(', ') ?: '-' }}</div>
                                @if($isTidakTersedia)
                                    <div class="mt-1 text-xs text-slate-600 font-medium italic">Tidak Tersedia di Laporan</div>
                                @elseif($isSelesai)
                                    <div class="mt-1 text-xs text-blue-600 font-medium">Indikator sudah diklaim & diperiksa</div>
                                @elseif(!$isMapped)
                                    <div class="mt-2 text-xs text-orange-700 font-bold bg-orange-100 border border-orange-200 rounded px-2 py-1 inline-flex items-center gap-1 shadow-sm">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        Belum Terpetakan! Tautan tidak akan diunduh jika tidak dipetakan.
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-top">
                                <select name="baris[{{ $index }}][indikator_id_terpetakan]" class="block w-full rounded-md border-slate-300 text-sm focus:border-[#8B2424] focus:ring-[#8B2424]" {{ $isSelesai || $isTidakTersedia ? 'disabled' : '' }}>
                                    <option value="">-- Pilih Indikator --</option>
                                    @foreach($indikators as $nomorUrut => $indikator)
                                        <option value="{{ $nomorUrut }}" {{ (string) old("baris.$index.indikator_id_terpetakan", $nomorUrutTerpetakan) === (string) $nomorUrut ? 'selected' : '' }}>
                                            {{ $nomorUrut }}. {{ Str::limit($indikator->nama, 40) }}
                                        </option>
                                    @endforeach
                                </select>
                                
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <div>
                                        @php $bintangLama = old("baris.$index.parameter_bintang_terpetakan"); @endphp
                                        <label class="block text-[10px] font-medium text-slate-500">Bintang klaim</label>
                                        <select name="baris[{{ $index }}][parameter_bintang_terpetakan]" class="mt-1 block w-full rounded-md border-slate-300 text-xs focus:border-[#8B2424] focus:ring-[#8B2424]">
                                            <option value="">-- Pilih --</option>
                                            @for($i=1; $i<=3; $i++)
                                                <option value="{{ $i }}" {{ (string) $bintangLama === (string) $i ? 'selected' : '' }}>Bintang {{ $i }}</option>
                                            @endfor
                                        </select>
                                        @if($isMapped && !$isTidakTersedia && !$isSelesai && blank($bintangLama))
                                            <span class="mt-1 block text-[10px] text-amber-600 font-medium">Pilih bintang sesuai bukti yang Anda miliki</span>
                                        @endif
                                    </div>
                                    @if($nomorUrutTerpetakan == '16' || $nomorUrutTerpetakan == '13')
                                    <div>
                                        <label class="block text-[10px] font-medium text-slate-500">Varian</label>
                                        <input type="text" name="baris[{{ $index }}][varian_terpetakan]" value="{{ $baris->varian_terdeteksi }}" class="mt-1 block w-full rounded-md border-slate-300 text-xs focus:border-[#8B2424] focus:ring-[#8B2424]" placeholder="Varian">
                                    </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-slate-900 align-top">
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach($baris->buktis as $bukti)
                                        <li class="text-xs text-slate-700">
                                            <span class="block truncate max-w-[200px]" title="{{ $bukti->label_bukti }}">{{ $bukti->label_bukti }}</span>
                                            @if($bukti->url_bukti)
                                                <a href="{{ $bukti->url_bukti }}" target="_blank" class="text-blue-600 hover:underline inline-flex items-center gap-1">
                                                    Lihat
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                            @else
                                                <span class="text-red-500 text-[10px]">Tautan tidak terbaca</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('inovator.inovasi.show', $imporLaporan->id_inovasi) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                Batal Impor
            </a>
            <button type="submit" class="rounded-lg bg-[#8B2424] px-6 py-2 text-sm font-medium text-white shadow-sm hover:bg-[#701C1C] transition">
                Proses Terpilih & Unduh Bukti
            </button>
        </div>
    </form>
</div>
@endsection
