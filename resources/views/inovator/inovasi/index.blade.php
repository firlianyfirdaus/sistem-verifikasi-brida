@extends('layouts.app')

@section('title', 'Daftar Inovasi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6">

    {{-- PAGE HEADER --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Daftar Inovasi</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola inovasi dari OPD Anda.</p>
        </div>
        <a href="{{ route('inovator.inovasi.create') }}" class="flex items-center gap-2 rounded-lg bg-[#8B2424] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] focus:outline-none focus:ring-2 focus:ring-[#8B2424]/30">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Inovasi
        </a>
    </div>

    {{-- NOTIFIKASI SUKSES --}}
    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3">
            <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <p class="text-sm font-medium text-red-700">{{ session('error') }}</p>
        </div>
    @endif

    {{-- TABEL INOVASI --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-medium">Nomor Registrasi</th>
                        <th scope="col" class="px-6 py-4 font-medium">Nama Inovasi</th>
                        <th scope="col" class="px-6 py-4 font-medium">Tahun Ukur</th>
                        <th scope="col" class="px-6 py-4 font-medium">Tahapan</th>
                        <th scope="col" class="px-6 py-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($inovasis as $inovasi)
                        @php
                            $bisaDihapusLangsung = $inovasi->klaimIndikators->every(fn($k) => in_array($k->status_klaim, ['draft', 'Menunggu Eviden']));
                        @endphp
                        <tr x-data="{ showDelete: false, showAjukanHapus: false, inputNoreg: '' }" class="transition hover:bg-slate-50">
                            <td class="whitespace-nowrap px-6 py-4 font-medium text-slate-900">
                                {{ $inovasi->nomor_registrasi }}
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900">{{ $inovasi->nama_inovasi }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $inovasi->opd?->nama_opd ?? $inovasi->opd_pengusul }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                {{ $inovasi->tahun_ukur }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($inovasi->tahapan === 'Inisiasi')
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">Inisiasi</span>
                                @elseif ($inovasi->tahapan === 'Uji Coba')
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-700/10">Uji Coba</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/10">Implementasi</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium space-x-2">
                                <a href="{{ route('inovator.inovasi.edit', $inovasi->id) }}" title="Edit" class="text-[#8B2424] hover:text-[#701C1C] transition-colors">
                                    <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                    </svg>
                                </a>
                                <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" title="Klaim Indikator" class="text-slate-500 hover:text-slate-800 transition-colors">
                                    <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
                                    </svg>
                                </a>
                                
                                @if ($inovasi->status_pengajuan_hapus === 'menunggu')
                                    <span class="inline-flex items-center gap-1 rounded-md bg-yellow-50 px-2 py-1 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20" title="Menunggu Persetujuan Hapus">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Menunggu Hapus
                                    </span>
                                @else
                                    <button type="button" @click="{{ $bisaDihapusLangsung ? 'showDelete = true' : 'showAjukanHapus = true' }}" title="Hapus" class="text-red-500 hover:text-red-700 transition-colors">
                                        <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                @endif

                                {{-- MODAL HAPUS --}}
                                <div x-show="showDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
                                    <div @click.away="showDelete = false" class="w-full max-w-md transform overflow-hidden rounded-2xl bg-white p-6 text-left align-middle shadow-xl transition-all whitespace-normal">
                                        <h3 class="text-lg font-medium leading-6 text-slate-900">Hapus Inovasi</h3>
                                        <div class="mt-2 text-sm text-slate-500">
                                            Anda akan menghapus inovasi <strong>{{ $inovasi->nama_inovasi }}</strong> ({{ $inovasi->nomor_registrasi }}).<br><br>
                                            @php 
                                                $jmlKlaim = $inovasi->klaimIndikators->count();
                                                $jmlBerkas = $inovasi->klaimIndikators->sum(fn($k) => $k->dokumenEvidens->count());
                                            @endphp
                                            Ini akan ikut menghapus secara permanen <strong>{{ $jmlKlaim }}</strong> klaim dan <strong>{{ $jmlBerkas }}</strong> berkas fisik. 
                                            Data yang sudah dihapus tidak dapat dikembalikan.<br><br>
                                            Ketik <strong>{{ $inovasi->nomor_registrasi }}</strong> untuk mengonfirmasi:
                                        </div>

                                        <form method="POST" action="{{ route('inovator.inovasi.destroy', $inovasi->id) }}" class="mt-4">
                                            @csrf
                                            @method('DELETE')
                                            
                                            <input type="text" name="nomor_registrasi" x-model="inputNoreg" placeholder="Ketik nomor registrasi di sini..." class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500" required>
                                            
                                            <div class="mt-6 flex justify-end gap-3">
                                                <button type="button" @click="showDelete = false" class="inline-flex justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                                    Batal
                                                </button>
                                                <button type="submit" :disabled="inputNoreg !== '{{ $inovasi->nomor_registrasi }}'" class="inline-flex justify-center rounded-md border border-transparent bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    Hapus Permanen
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- MODAL AJUKAN HAPUS --}}
                                <div x-show="showAjukanHapus" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
                                    <div @click.away="showAjukanHapus = false" class="w-full max-w-md transform overflow-hidden rounded-2xl bg-white p-6 text-left align-middle shadow-xl transition-all whitespace-normal">
                                        <h3 class="text-lg font-medium leading-6 text-slate-900">Ajukan Penghapusan Inovasi</h3>
                                        <div class="mt-2 text-sm text-slate-500">
                                            Inovasi <strong>{{ $inovasi->nama_inovasi }}</strong> sudah memiliki klaim yang diproses oleh verifikator, sehingga tidak dapat langsung dihapus.
                                            <br><br>
                                            Silakan tulis alasan pengajuan penghapusan kepada verifikator. Verifikator akan meninjau dan menyetujui penghapusan data ini.
                                        </div>

                                        <form method="POST" action="{{ route('inovator.inovasi.ajukan-hapus', $inovasi->id) }}" class="mt-4">
                                            @csrf
                                            
                                            <textarea name="alasan_pengajuan_hapus" rows="3" placeholder="Alasan penghapusan..." class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none focus:ring-1 focus:ring-red-500" required></textarea>
                                            
                                            <div class="mt-6 flex justify-end gap-3">
                                                <button type="button" @click="showAjukanHapus = false" class="inline-flex justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                                    Batal
                                                </button>
                                                <button type="submit" class="inline-flex justify-center rounded-md border border-transparent bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                                                    Kirim Pengajuan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                Belum ada inovasi yang didaftarkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection
