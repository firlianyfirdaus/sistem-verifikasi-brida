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

    $isImpor = (bool) ($dok->is_diimpor || $dok->id_impor_baris || $dok->sumber_eviden === 'impor_laporan');
    $asalBerkas = $isImpor ? 'Impor laporan BSKDN' : 'Unggah manual';

    $urlSumber = $dok->url_sumber ?? $dok->imporBukti?->url_bukti;

    // Cek apakah tautan YouTube atau Google Drive yang memang disimpan sebagai tautan
    $pathLower = strtolower((string)$dok->path_penyimpanan);
    $urlLower = strtolower((string)$urlSumber);
    $isSafeExternalLink = $isLink && (
        str_contains($pathLower, 'youtube.com') ||
        str_contains($pathLower, 'youtu.be') ||
        str_contains($pathLower, 'drive.google.com') ||
        str_contains($urlLower, 'youtube.com') ||
        str_contains($urlLower, 'youtu.be') ||
        str_contains($urlLower, 'drive.google.com')
    );

    $jenisLabel = match(true) {
        $isPdf   => 'PDF',
        $isImg   => strtoupper(str_replace('image/', '', $dok->mime_type ?: 'JPG/PNG')),
        $isVideo => 'Video (MP4)',
        $isLink  => 'Tautan',
        default  => strtoupper($dok->mime_type ?: 'Berkas'),
    };

    $tglUnggah = $dok->waktu_unggah ?? $dok->created_at;
@endphp

<div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm space-y-2">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 overflow-hidden flex-1">
            <span class="text-xl shrink-0 mt-0.5">{{ $icon }}</span>
            <div class="overflow-hidden flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <p class="font-medium text-slate-800 truncate" title="{{ $dok->nama_berkas }}">{{ $dok->nama_berkas }}</p>
                    
                    {{-- Asal berkas: "Unggah manual" atau "Impor laporan BSKDN" --}}
                    @if($isImpor)
                        <span class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-medium text-purple-700 ring-1 ring-inset ring-purple-600/20">
                            Impor laporan BSKDN
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-inset ring-slate-600/20">
                            Unggah manual
                        </span>
                    @endif

                    <span class="inline-flex items-center rounded bg-slate-200/60 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 uppercase">
                        {{ $jenisLabel }}
                    </span>
                </div>

                {{-- Detail Metadata: Ukuran, Jenis Berkas, Tanggal Unggah, Tahun Eviden, Slot --}}
                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500">
                    @if(!$isLink && $dok->ukuran_byte)
                        <span>{{ $dok->ukuran_byte >= 1048576 ? number_format($dok->ukuran_byte / 1048576, 2) . ' MB' : number_format($dok->ukuran_byte / 1024, 1) . ' KB' }}</span>
                    @endif
                    @if($tglUnggah)
                        <span>&bull; Unggah: {{ \Carbon\Carbon::parse($tglUnggah)->format('d/m/Y H:i') }}</span>
                    @endif
                    @if($dok->tahun_eviden)
                        <span>&bull; Tahun: {{ $dok->tahun_eviden }}</span>
                    @endif
                    @if($dok->slot)
                        <span>&bull; Slot: {{ $dok->slot }}</span>
                    @endif
                    @if($dok->keterangan)
                        <span>&bull; {{ $dok->keterangan }}</span>
                    @endif
                </div>

                {{-- SHA-256 (12 karakter pertama, penuh saat hover/salin) --}}
                @if($dok->hash_sha256)
                <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-600">
                    <span class="font-semibold text-slate-500">SHA-256:</span>
                    <span class="cursor-pointer font-mono bg-white px-2 py-0.5 rounded border border-slate-200 select-all hover:bg-slate-100 transition"
                          title="{{ $dok->hash_sha256 }} (Klik untuk menyalin)"
                          onclick="navigator.clipboard?.writeText('{{ $dok->hash_sha256 }}')">
                        {{ substr($dok->hash_sha256, 0, 12) }}...
                    </span>
                </div>
                @endif

                {{-- Tautan Sumber Asli (Teks yang bisa disalin, JANGAN dijadikan <a href> kecuali YouTube/Drive) --}}
                @if($isImpor && $urlSumber)
                <div class="mt-2 rounded bg-slate-100/80 p-2.5 border border-slate-200 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-700 text-[11px]">Tautan Sumber Asli:</span>
                        @if($isSafeExternalLink)
                        <a href="{{ $urlSumber }}" target="_blank" rel="noopener noreferrer"
                           class="text-[11px] text-blue-600 hover:underline font-medium flex items-center gap-1">
                            Buka Tautan (YouTube/Drive) ↗
                        </a>
                        @endif
                    </div>
                    <div class="mt-1 font-mono text-[11px] text-slate-700 bg-white p-1.5 rounded border border-slate-200 select-all break-all"
                         title="Tautan sumber asli laporan (teks untuk disalin, tidak diunduh server)">
                        {{ $urlSumber }}
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Aksi Berkas: Pratinjau & Unduh (atau Buka Tautan YouTube/Drive) --}}
        <div class="flex items-center gap-1.5 shrink-0">
            @if($isLink)
                @if($isSafeExternalLink)
                <a href="{{ $dok->path_penyimpanan }}" target="_blank" rel="noopener noreferrer"
                   class="flex items-center gap-1 rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                    Buka Tautan
                </a>
                @endif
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
</div>
