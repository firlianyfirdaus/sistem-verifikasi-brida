@extends('layouts.app')

@section('title', 'Pusat Notifikasi')

@section('content')

<div class="space-y-6 pb-20">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Pusat Notifikasi</h1>
            <p class="mt-0.5 text-sm text-slate-500">Pemberitahuan terkait status verifikasi dokumen inovasi Anda.</p>
        </div>
        @if($notifikasis->where('sudah_dibaca', false)->count() > 0)
        <form action="{{ route('inovator.notifikasi.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="text-sm font-medium text-[#8B2424] hover:underline">
                Tandai semua dibaca
            </button>
        </form>
        @endif
    </div>

    @if($notifikasis->isEmpty())
    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center">
        <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <h3 class="mt-4 text-sm font-semibold text-slate-900">Belum ada notifikasi</h3>
        <p class="mt-1 text-sm text-slate-500">Pemberitahuan terbaru akan muncul di sini.</p>
    </div>
    @else
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <ul class="divide-y divide-slate-100">
            @foreach($notifikasis as $notif)
            <li class="relative p-5 transition hover:bg-slate-50 {{ !$notif->sudah_dibaca ? 'bg-red-50/30' : '' }}">
                <div class="flex gap-4">
                    {{-- Ikon --}}
                    <div class="shrink-0 mt-1">
                        @if($notif->kanal === 'sistem_peringatan')
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-orange-100 text-orange-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                        @else
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        @endif
                    </div>
                    
                    {{-- Konten --}}
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-sm font-semibold {{ !$notif->sudah_dibaca ? 'text-slate-900' : 'text-slate-700' }}">
                                {{ $notif->isi }}
                            </p>
                            <span class="shrink-0 text-xs text-slate-500">{{ $notif->waktu->diffForHumans() }}</span>
                        </div>
                        
                        @if($notif->klaim)
                            @php
                                $notifIndikator = $notif->klaim->indikator ?? $notif->klaim->parameter?->indikator;
                            @endphp
                            <div class="mt-2 text-xs text-slate-600">
                                Terkait: <span class="font-medium text-slate-800">Indikator {{ $notifIndikator?->nomor_urut }}</span> 
                                pada Inovasi <span class="font-medium text-slate-800">{{ $notif->klaim->inovasi->nama_inovasi }}</span>
                            </div>
                            <div class="mt-3 flex gap-3">
                                <a href="{{ route('inovator.inovasi.show', $notif->klaim->id_inovasi) }}" class="inline-flex items-center text-xs font-medium text-[#8B2424] hover:underline">
                                    Lihat Detail &rarr;
                                </a>
                                @if(!$notif->sudah_dibaca)
                                <form action="{{ route('inovator.notifikasi.read', $notif->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-800 hover:underline">
                                        Tandai dibaca
                                    </button>
                                </form>
                                @endif
                            </div>
                        @else
                            @if(!$notif->sudah_dibaca)
                            <div class="mt-3">
                                <form action="{{ route('inovator.notifikasi.read', $notif->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex items-center text-xs font-medium text-slate-500 hover:text-slate-800 hover:underline">
                                        Tandai dibaca
                                    </button>
                                </form>
                            </div>
                            @endif
                        @endif
                    </div>
                    
                    @if(!$notif->sudah_dibaca)
                    <div class="absolute top-5 right-5 h-2 w-2 rounded-full bg-[#8B2424]"></div>
                    @endif
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    
    <div class="mt-4">
        {{ $notifikasis->links() }}
    </div>
    @endif

</div>

@endsection
