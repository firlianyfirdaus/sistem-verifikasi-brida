@extends('layouts.app')

@section('title', 'Pengajuan Hapus Inovasi - Sistem Verifikator Dokumen BRIDA')

@section('content')

<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Pengajuan Hapus Inovasi</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar inovasi yang diajukan untuk dihapus oleh inovator.</p>
        </div>
    </div>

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

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
            <ul class="list-disc pl-5 text-sm font-medium text-red-700">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-medium">No. Registrasi / OPD</th>
                        <th scope="col" class="px-6 py-4 font-medium">Inovasi</th>
                        <th scope="col" class="px-6 py-4 font-medium">Alasan Penghapusan</th>
                        <th scope="col" class="px-6 py-4 font-medium">Status</th>
                        <th scope="col" class="px-6 py-4 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($inovasis as $inovasi)
                        <tr x-data="{ showModal: false, keputusan: '', inputPesan: '' }" class="transition hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900">{{ $inovasi->nomor_registrasi }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $inovasi->opd?->nama_opd ?? $inovasi->opd_pengusul }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-900">{{ $inovasi->nama_inovasi }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-normal max-w-sm">
                                {{ $inovasi->alasan_pengajuan_hapus }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($inovasi->status_pengajuan_hapus === 'menunggu')
                                    <span class="inline-flex items-center rounded-full bg-yellow-50 px-2.5 py-0.5 text-xs font-medium text-yellow-800 ring-1 ring-inset ring-yellow-600/20">Menunggu</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-800 ring-1 ring-inset ring-red-600/20">Ditolak</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                @if ($inovasi->status_pengajuan_hapus === 'menunggu')
                                    <button type="button" @click="showModal = true" class="text-blue-600 hover:text-blue-900">Tinjau</button>
                                @endif

                                {{-- MODAL TINJAU --}}
                                <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm" style="display: none;">
                                    <div @click.away="showModal = false" class="w-full max-w-md transform overflow-hidden rounded-2xl bg-white p-6 text-left align-middle shadow-xl transition-all whitespace-normal">
                                        <h3 class="text-lg font-medium leading-6 text-slate-900">Tinjau Pengajuan Hapus</h3>
                                        <div class="mt-4 text-sm text-slate-500">
                                            <strong>Inovasi:</strong> {{ $inovasi->nama_inovasi }}<br>
                                            <strong>Alasan Inovator:</strong><br>
                                            <div class="p-3 bg-slate-50 border border-slate-200 rounded mt-1 mb-4">
                                                {{ $inovasi->alasan_pengajuan_hapus }}
                                            </div>
                                            Apakah Anda menyetujui penghapusan inovasi ini beserta seluruh klaim dan berkasnya secara permanen?
                                        </div>

                                        <form method="POST" action="{{ route('verifikator.pengajuan-hapus.putuskan', $inovasi->id) }}" class="mt-4">
                                            @csrf
                                            
                                            <div class="flex gap-4 mb-4">
                                                <label class="flex items-center gap-2">
                                                    <input type="radio" name="keputusan" value="setuju" x-model="keputusan" class="text-red-600 focus:ring-red-500">
                                                    <span class="text-sm font-medium text-red-700">Setuju Hapus Permanen</span>
                                                </label>
                                                <label class="flex items-center gap-2">
                                                    <input type="radio" name="keputusan" value="tolak" x-model="keputusan" class="text-slate-600 focus:ring-slate-500">
                                                    <span class="text-sm font-medium text-slate-700">Tolak Pengajuan</span>
                                                </label>
                                            </div>

                                            <div x-show="keputusan === 'tolak'" class="mb-4">
                                                <label class="block text-xs font-medium text-slate-700 mb-1">Pesan Penolakan (Wajib)</label>
                                                <textarea name="pesan_penolakan" rows="2" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500" :required="keputusan === 'tolak'"></textarea>
                                            </div>

                                            <div class="mt-6 flex justify-end gap-3">
                                                <button type="button" @click="showModal = false" class="inline-flex justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                                                    Batal
                                                </button>
                                                <button type="submit" :disabled="!keputusan" class="inline-flex justify-center rounded-md border border-transparent bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    Simpan Keputusan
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
                                Belum ada pengajuan penghapusan inovasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection
