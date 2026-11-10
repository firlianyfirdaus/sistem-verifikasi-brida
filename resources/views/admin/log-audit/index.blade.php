@extends('layouts.app')

@section('title', 'Log Audit - Admin')

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('admin.master-data') }}" class="text-sm text-slate-500 hover:text-[#8B2424]">&larr; Master Data</a>
        <h1 class="mt-2 text-xl font-semibold text-slate-800">Log Audit</h1>
        <p class="mt-1 text-sm text-slate-500">Jejak seluruh aktivitas penting pada sistem. Data bersifat permanen.</p>
    </div>

    @include('admin.partials.flash')

    {{-- FILTER --}}
    <form method="GET" action="{{ route('admin.log-audit.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Entitas</label>
                <select name="entitas" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
                    <option value="">Semua</option>
                    @foreach ($daftarEntitas as $e)
                        <option value="{{ $e }}" @selected(request('entitas') === $e)>{{ $e }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Aksi</label>
                <input type="text" name="aksi" value="{{ request('aksi') }}" placeholder="mis. tambah, hapus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-[#8B2424] px-4 py-2 text-sm font-semibold text-white hover:bg-[#701C1C]">Filter</button>
                <a href="{{ route('admin.log-audit.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    {{-- TABEL --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5 font-medium">Waktu</th>
                        <th class="px-5 py-3.5 font-medium">Aktor</th>
                        <th class="px-5 py-3.5 font-medium">Entitas</th>
                        <th class="px-5 py-3.5 font-medium">Aksi</th>
                        <th class="px-5 py-3.5 font-medium">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($logs as $log)
                        <tr class="transition hover:bg-slate-50 align-top">
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $log->waktu?->translatedFormat('d M Y H:i') }}</td>
                            <td class="px-5 py-3.5">{{ $log->aktor?->name ?? 'Sistem' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $log->entitas }}#{{ $log->id_entitas }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-700">{{ $log->aksi }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                @if ($log->status_sebelum || $log->status_sesudah)
                                    <span>{{ $log->status_sebelum }} &rarr; {{ $log->status_sesudah }}</span><br>
                                @endif
                                @if (!empty($log->metadata))
                                    <span class="text-slate-400">{{ collect($log->metadata)->map(fn($v, $k) => "$k: " . (is_array($v) ? json_encode($v) : $v))->implode(', ') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada log yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $logs->links() }}</div>

</div>
@endsection
