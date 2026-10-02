@php
    $isLink = $dok->mime_type === 'link';
    $isPdf = in_array(strtolower($dok->mime_type), ['pdf', 'application/pdf']);
    $isImg = in_array(strtolower($dok->mime_type), ['jpg', 'jpeg', 'png', 'image/jpeg', 'image/png']);
    $isVideo = in_array(strtolower($dok->mime_type), ['mp4', 'video/mp4', 'video/quicktime']);
    
    $icon = match(true) {
        $isPdf   => '📄',
        $isImg   => '🖼️',
        $isVideo => '🎬',
        $isLink  => '🔗',
        default  => '📎',
    };
@endphp
<div class="flex items-start justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
    <div class="flex items-start gap-3 overflow-hidden flex-1">
        <span class="text-xl shrink-0 mt-0.5">{{ $icon }}</span>
        <div class="overflow-hidden">
            <p class="font-medium text-slate-800 truncate" title="{{ $dok->nama_berkas }}">{{ $dok->nama_berkas }}</p>
            <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500">
                @if(!$isLink)
                <span>{{ number_format($dok->ukuran_byte / 1024 / 1024, 2) }} MB</span>
                @endif
                @if($dok->tahun_eviden)
                <span>&bull; Tahun: {{ $dok->tahun_eviden }}</span>
                @endif
                @if($dok->keterangan)
                <span>&bull; {{ $dok->keterangan }}</span>
                @endif
                @if($dok->slot)
                <span>&bull; Slot: {{ $dok->slot }}</span>
                @endif
            </div>
        </div>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
        @if($isLink)
        <a href="{{ $dok->path_penyimpanan }}" target="_blank" rel="noopener noreferrer"
           class="flex items-center gap-1 rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
            Buka Tautan
        </a>
        @else
        <a href="{{ route('verifikator.berkas.pratinjau', $dok->id) }}" target="_blank"
           class="flex items-center gap-1 rounded border border-blue-300 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100 transition">
            Pratinjau
        </a>
        <a href="{{ route('verifikator.berkas.unduh', $dok->id) }}"
           class="flex items-center gap-1 rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
            Unduh
        </a>
        @endif
    </div>
</div>
