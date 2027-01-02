@extends('layouts.app')

@php
    $indikator = $klaim->indikator ?? $klaim->parameter?->indikator;
@endphp

@section('title', 'Verifikasi Klaim - ' . ($indikator?->nama ?? 'Indikator'))

@section('content')
<div class="space-y-6 pb-20">

    {{-- HEADER --}}
    <div class="flex items-center gap-4">
        <a href="{{ route('verifikator.inovasi.show', $klaim->id_inovasi) }}" aria-label="Kembali ke daftar indikator inovasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        </a>
        <div>
            <h1 class="text-xl font-semibold text-slate-800">Verifikasi Klaim</h1>
            <p class="mt-0.5 text-sm text-slate-500">
                {{ $klaim->inovasi->nama_inovasi }} &bull; Indikator {{ $indikator?->nomor_urut ?? '-' }}
            </p>
        </div>
        @php
            $statusMap = [
                'Dalam Verifikasi' => ['color' => 'blue',   'label' => 'Menunggu Verifikasi'],
                'Sesuai'           => ['color' => 'green',  'label' => $klaim->labelKeputusanKlaim()],
                'Tidak Sesuai'     => ['color' => 'red',    'label' => 'Ditolak (Tidak Sesuai)'],
                'Perlu Revisi'     => ['color' => 'orange', 'label' => 'Perlu Revisi'],
            ];
            $s = $statusMap[$klaim->status_klaim] ?? ['color' => 'slate', 'label' => $klaim->status_klaim];
        @endphp
        <span class="ml-auto inline-flex items-center rounded-full bg-{{ $s['color'] }}-50 px-3 py-1 text-sm font-medium text-{{ $s['color'] }}-700 ring-1 ring-inset ring-{{ $s['color'] }}-600/20">
            {{ $s['label'] }}
        </span>
    </div>

    {{-- BODY: 3 KOLOM (sesuai SRS §2.2.2 "berdampingan") --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- =============================================
            KOLOM KIRI: Info Klaim & Indikator
        ============================================== --}}
        <div class="xl:col-span-3 space-y-4">

            {{-- Info Inovasi --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-800 mb-4">Informasi Inovasi</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Nama Inovasi</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">{{ $klaim->inovasi->nama_inovasi }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">OPD Pengusul</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $klaim->inovasi->opd?->nama_opd ?? $klaim->inovasi->opd_pengusul }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Inovator</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $klaim->inovasi->pengguna?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Tahun Ukur</dt>
                        <dd class="mt-0.5 text-slate-700">IID {{ $klaim->inovasi->tahun_ukur }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Tahapan</dt>
                        <dd class="mt-0.5"><span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $klaim->inovasi->tahapan }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Jenis Inovasi</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $klaim->inovasi->jenis_inovasi ?? 'Belum diisi' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Info Indikator --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-800 mb-4">Indikator yang Diklaim</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Indikator</dt>
                        <dd class="mt-0.5 font-medium text-slate-800 flex items-start gap-2">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold">{{ $indikator?->nomor_urut ?? '-' }}</span>
                            {{ $indikator?->nama ?? 'Indikator' }}
                        </dd>
                    </div>
                    <div class="flex gap-2">
                        @if($indikator?->wajib)
                        <span class="inline-flex rounded-md bg-[#8B2424]/10 px-2 py-0.5 text-xs font-semibold text-[#8B2424]">WAJIB</span>
                        @endif
                        <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Bobot: {{ $indikator?->bobot ?? '-' }}</span>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Bintang Diklaim</dt>
                        <dd class="mt-0.5 font-bold text-amber-700 text-lg">★ {{ $klaim->parameter ? 'Bintang ' . $klaim->parameter->level_bintang : 'Bintang Belum Dipilih' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Kriteria</dt>
                        <dd class="mt-0.5 text-slate-700 text-xs leading-relaxed">{{ $klaim->parameter?->kriteria_teks ?? 'Kriteria belum dipilih.' }}</dd>
                    </div>
                    @if($klaim->varian_dipilih)
                    <div>
                        <dt class="text-xs text-slate-400 font-medium uppercase tracking-wide">Varian Dipilih</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $klaim->varian_dipilih }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            {{-- Riwayat Keputusan --}}
            @if($riwayatKeputusan->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-800 mb-3">Riwayat Keputusan</h2>
                <div class="space-y-3">
                    @foreach($riwayatKeputusan as $r)
                    @php
                        $rc = match($r->keputusan) {
                            'Sesuai' => 'green', 'Tidak Sesuai' => 'red', 'Perlu Revisi' => 'orange', default => 'slate'
                        };
                    @endphp
                    <div class="rounded-lg bg-slate-50 p-3 border border-slate-100">
                        <div class="flex items-center justify-between mb-1">
                            <span class="inline-flex rounded-full bg-{{ $rc }}-50 px-2 py-0.5 text-xs font-semibold text-{{ $rc }}-700 ring-1 ring-{{ $rc }}-600/20">{{ \App\Models\KlaimIndikator::labelKeputusan($r->keputusan, $r->bintang_disetujui, $klaim->parameter?->level_bintang ? (int) $klaim->parameter->level_bintang : null) }}</span>
                            <span class="text-[11px] text-slate-400">{{ $r->waktu_keputusan->locale('id')->translatedFormat('d M Y H:i') }}</span>
                        </div>
                        @if($r->catatan)
                        <p class="text-xs text-slate-600 mt-1">{{ $r->catatan }}</p>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>

        {{-- =============================================
            KOLOM TENGAH: Syarat Bintang, Screening, & Berkas Eviden
        ============================================== --}}
        <div class="xl:col-span-5 space-y-4">

            {{-- Syarat Bintang --}}
            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-amber-900 flex items-center gap-1.5">
                        <span>⭐</span> Syarat bintang
                    </h3>
                    <span class="text-xs font-bold text-amber-800">
                        {{ $klaim->parameter ? 'Bintang ' . $klaim->parameter->level_bintang : 'Bintang belum dipilih' }}
                    </span>
                </div>
                <div class="text-xs text-amber-950 leading-relaxed">
                    @if($klaim->parameter)
                        <p class="font-medium text-slate-800">{{ $klaim->parameter->kriteria_teks }}</p>
                        @if(!empty($klaim->parameter->slot_eviden))
                            <div class="mt-2 pt-2 border-t border-amber-200/60 text-[11px] text-amber-900">
                                <span class="font-semibold">Ketentuan berkas:</span> Min. {{ $klaim->parameter->jumlah_eviden_minimum ?? 1 }} dokumen
                                @if(is_array($klaim->parameter->slot_eviden))
                                    ({{ count($klaim->parameter->slot_eviden) }} slot bukti)
                                @endif
                            </div>
                        @endif
                    @else
                        <p class="text-slate-500 italic">Bintang belum dipilih.</p>
                    @endif
                </div>
            </div>

            {{-- Panel Hasil Screening Otomatis (hanya untuk verifikator) --}}
            @php
                $hs = $klaim->screeningTerbaru;
                $warnaPanel = [
                    \App\Models\HasilScreening::COCOK                  => 'bg-green-50 text-green-700 ring-green-600/20',
                    \App\Models\HasilScreening::TIDAK_COCOK            => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                    \App\Models\HasilScreening::TIDAK_SESUAI           => 'bg-red-50 text-red-700 ring-red-600/20',
                    \App\Models\HasilScreening::TIDAK_SESUAI_KETENTUAN => 'bg-red-100 text-red-800 ring-red-700/30',
                    \App\Models\HasilScreening::PERLU_TINJAU_MANUAL    => 'bg-slate-100 text-slate-700 ring-slate-500/20',
                ];
                $ikonAturan = ['lulus' => ['✓', 'text-green-600'], 'gagal' => ['✗', 'text-red-600'], 'peringatan' => ['!', 'text-amber-600'], 'tidak_dapat_diperiksa' => ['?', 'text-slate-500']];
            @endphp
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-slate-800 flex items-center gap-2">
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Hasil screening otomatis
                    </h3>
                    @if($hs)
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $warnaPanel[$hs->status_screening] ?? 'bg-slate-100 text-slate-600 ring-slate-300' }}">{{ $hs->labelStatus() }}</span>
                    @elseif($screeningMenunggu)
                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">Diproses</span>
                    @else
                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Manual</span>
                    @endif
                </div>

                @if($screeningMenunggu)
                <div class="mb-3 flex items-start gap-2 rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs leading-relaxed text-blue-800" data-penanda-antrean>
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    <span>{{ $hs ? 'Screening ulang sedang diproses. Hasil di bawah adalah hasil sebelumnya; hasil baru akan muncul otomatis.' : 'Sedang diproses. Hasil screening akan muncul otomatis di sini; Anda tetap bisa memeriksa berkas sambil menunggu.' }}</span>
                </div>
                @endif
                <div id="banner-screening-baru" class="mb-3 hidden items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 p-3 text-xs text-green-800">
                    <span>Hasil screening baru sudah tersedia.</span>
                    <button type="button" onclick="window.location.reload()" class="shrink-0 rounded-md bg-green-700 px-2.5 py-1 font-medium text-white hover:bg-green-800">Tampilkan</button>
                </div>

                @if(! $hs && ! $screeningMenunggu)
                <div class="rounded-lg bg-slate-50 p-3 border border-slate-200 text-xs text-slate-600 leading-relaxed">
                    Belum tersedia. Klaim ini belum diperiksa otomatis; tinjau berkas secara manual atau jalankan ulang screening dari halaman inovasi.
                </div>
                @elseif(! $hs)
                @else
                <div class="grid grid-cols-2 gap-3 mb-3">
                    <div class="rounded-lg border border-slate-200 p-2.5 text-center">
                        <p class="text-[11px] text-slate-500">Bintang diklaim</p>
                        <p class="text-lg font-bold text-amber-700">{{ $hs->bintang_klaim ?? '-' }}</p>
                    </div>
                    <div class="rounded-lg border border-[#8B2424]/20 bg-[#8B2424]/5 p-2.5 text-center">
                        <p class="text-[11px] text-slate-500">Usulan sistem</p>
                        <p class="text-lg font-bold text-[#8B2424]">{{ $hs->bintang_sistem ?? '-' }}</p>
                    </div>
                </div>
                <p class="text-sm text-slate-700 leading-relaxed">{{ $hs->alasan }}</p>

                @if(! empty($hs->aturan))
                <ul class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-xs">
                    @foreach($hs->aturan as $a)
                        @php [$ikon, $warnaIkon] = $ikonAturan[$a['hasil'] ?? ''] ?? ['•', 'text-slate-500']; @endphp
                        <li class="flex gap-2">
                            <span class="w-3 shrink-0 font-bold {{ $warnaIkon }}">{{ $ikon }}</span>
                            <span class="text-slate-700"><span class="font-medium">{{ $a['label'] ?? '' }}</span>@if(! empty($a['catatan'])) <span class="text-slate-500">— {{ $a['catatan'] }}</span>@endif</span>
                        </li>
                    @endforeach
                </ul>
                @endif

                @if(! empty($hs->kutipan))
                <details class="mt-3 border-t border-slate-100 pt-3">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-700">Kutipan dari bukti ({{ count($hs->kutipan) }})</summary>
                    <ul class="mt-2 space-y-2">
                        @foreach($hs->kutipan as $k)
                        <li class="rounded-md bg-slate-50 p-2 text-xs">
                            <p class="text-slate-700">&ldquo;{{ Str::limit($k['teks'] ?? '', 300) }}&rdquo;</p>
                            <p class="mt-1 text-[11px] text-slate-500">{{ $k['nama_berkas'] ?? 'Berkas' }}@if(! empty($k['halaman'])), hal. {{ $k['halaman'] }}@endif</p>
                        </li>
                        @endforeach
                    </ul>
                </details>
                @endif

                <p class="mt-3 text-[11px] text-slate-400">
                    {{ $hs->jumlah_dokumen }} dokumen diperiksa{{ $hs->dokumen_gagal ? ', ' . $hs->dokumen_gagal . ' tidak terbaca' : '' }} &bull; aturan {{ $hs->versi_aturan }} &bull; {{ $hs->created_at?->locale('id')->diffForHumans() }}.
                    Usulan sistem; keputusan tetap pada verifikator dan tidak ditampilkan ke inovator.
                </p>
                @endif
            </div>

            <h2 class="text-base font-semibold text-slate-800">Berkas Eviden</h2>

            @php
                $pengelompokan = $klaim->kelompokkanDokumenPerSlot();
                $slots = $pengelompokan['slots'];
                $berkasPerSlot = $pengelompokan['per_slot'];
                $berkasLainnya = $pengelompokan['lainnya'];
                $totalBerkas = $klaim->dokumenEvidens->count();
            @endphp

            @if($totalBerkas === 0)
            <div class="rounded-xl border border-slate-200 bg-white p-10 text-center shadow-sm">
                <svg class="mx-auto h-10 w-10 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <p class="text-sm font-medium text-slate-600">Belum ada berkas yang diunggah.</p>
            </div>
            @else

            {{-- Jika ada slot definition, tampilkan per-slot --}}
            @if(!empty($slots))
                @foreach($slots as $slot)
                @php
                    $kodeSlot = $slot['kode'] ?? '';
                    $berkasSlot = $berkasPerSlot[$kodeSlot] ?? collect();
                    $slotMin = (int) ($slot['min'] ?? 1);
                    $terpenuhi = $slotMin === 0 ? true : ($berkasSlot->count() >= $slotMin);
                @endphp
                <div class="rounded-xl border {{ $terpenuhi ? 'border-green-200' : 'border-orange-200' }} bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-semibold text-slate-800">{{ $slot['label'] ?? $slot['kode'] }}</h3>
                        <span class="inline-flex items-center rounded-full {{ $terpenuhi ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-orange-50 text-orange-700 ring-orange-600/20' }} px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset">
                            @if($slotMin === 0)
                                {{ $berkasSlot->count() }} berkas
                            @else
                                {{ $berkasSlot->count() }}/{{ $slotMin }} berkas
                            @endif
                        </span>
                    </div>

                    @if($berkasSlot->isEmpty())
                    <p class="text-xs text-slate-400 italic">Belum ada berkas di slot ini.</p>
                    @else
                    <div class="space-y-2">
                        @foreach($berkasSlot as $dok)
                        @if($dok->slot !== $kodeSlot)
                        <p class="text-[11px] text-emerald-700">Berkas gabungan (menurut inovator juga memuat bukti slot ini); berkas utama di slot lain.</p>
                        @endif
                        @include('verifikator.klaim._berkas-item', ['dok' => $dok])
                        @endforeach
                    </div>
                    @endif
                </div>
                @endforeach

                {{-- Berkas tanpa slot (Berkas Lainnya) --}}
                @if($berkasLainnya->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-800 mb-3">Berkas Lainnya</h3>
                    <div class="space-y-2">
                        @foreach($berkasLainnya as $dok)
                        @include('verifikator.klaim._berkas-item', ['dok' => $dok])
                        @endforeach
                    </div>
                </div>
                @endif

            @else
                {{-- Tanpa slot definition, tampilkan semua berkas --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="space-y-2">
                        @foreach($klaim->dokumenEvidens as $dok)
                        @include('verifikator.klaim._berkas-item', ['dok' => $dok])
                        @endforeach
                    </div>
                </div>
            @endif

            @endif
        </div>

        {{-- =============================================
            KOLOM KANAN: Form Keputusan
        ============================================== --}}
        <div class="xl:col-span-4">
            <div class="sticky top-24 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @unlessrole('Verifikator')
                <h2 class="text-base font-semibold text-slate-800 mb-1">Keputusan</h2>
                <p class="text-sm text-slate-600">Halaman ini dibuka dalam mode lihat saja. Keputusan akhir hanya dapat ditetapkan verifikator (SRS Tabel 21).</p>
                @else
                <h2 class="text-base font-semibold text-slate-800 mb-1">Buat Keputusan</h2>
                <p class="text-xs text-slate-500 mb-5">Periksa seluruh berkas eviden sebelum membuat keputusan akhir.</p>

                @if($klaim->status_klaim !== 'Dalam Verifikasi')
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 mb-4 text-sm text-blue-800">
                    <strong>Status klaim ini sudah diputuskan ({{ $klaim->status_klaim }}).</strong><br>
                    Anda masih dapat membuat keputusan baru untuk memperbarui status.
                </div>
                @endif

                <form id="form-keputusan" action="{{ route('verifikator.klaim.putuskan', $klaim->id) }}" method="POST" x-data="{
                          keputusan: @js(old('keputusan', '')),
                          screening: @js($klaim->screeningTerbaru?->status_screening),
                          bintangKlaim: @js($klaim->parameter?->level_bintang ? (int) $klaim->parameter->level_bintang : null),
                          bintangSistem: @js($klaim->screeningTerbaru?->bintang_sistem !== null ? (int) $klaim->screeningTerbaru->bintang_sistem : null),
                          bintang: @js(old('bintang_disetujui') !== null ? (int) old('bintang_disetujui') : ($klaim->parameter?->level_bintang ? (int) $klaim->parameter->level_bintang : null)),
                          get berbeda() {
                              if (! this.screening || this.screening === 'perlu_tinjau_manual' || ! this.keputusan) return false;
                              if (this.keputusan === 'Sesuai') {
                                  if (this.bintangSistem === null) return ['tidak_cocok', 'tidak_sesuai', 'tidak_sesuai_ketentuan'].includes(this.screening);
                                  return Number(this.bintang) !== this.bintangSistem;
                              }
                              return this.screening === 'cocok';
                          },
                          get diturunkan() { return this.keputusan === 'Sesuai' && this.bintangKlaim && Number(this.bintang) < this.bintangKlaim; },
                          unsurVideo: @js(array_values(old('unsur_video', []))),
                          get bintangVideo() {
                              const n = this.unsurVideo.length;
                              return n >= 5 ? 3 : (n >= 3 ? 2 : (n >= 1 ? 1 : null));
                          }
                      }">
                    @csrf

                    {{-- Pilih Keputusan --}}
                    <div class="space-y-2 mb-5">
                        <label class="text-xs font-semibold text-slate-700 uppercase tracking-wide">Keputusan <span class="text-red-500">*</span></label>

                        <label class="flex items-center gap-3 rounded-lg border-2 cursor-pointer p-3.5 transition"
                               :class="keputusan === 'Sesuai' ? 'border-green-500 bg-green-50' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="keputusan" value="Sesuai" x-model="keputusan" class="text-green-600">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Disetujui</p>
                                <p class="text-xs text-slate-500">Eviden memenuhi kriteria bintang yang disetujui (sama dengan atau lebih rendah dari klaim).</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 rounded-lg border-2 cursor-pointer p-3.5 transition"
                               :class="keputusan === 'Perlu Revisi' ? 'border-orange-400 bg-orange-50' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="keputusan" value="Perlu Revisi" x-model="keputusan" class="text-orange-500">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Perlu Revisi</p>
                                <p class="text-xs text-slate-500">Klaim dikembalikan ke inovator untuk diperbaiki atau dilengkapi.</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 rounded-lg border-2 cursor-pointer p-3.5 transition"
                               :class="keputusan === 'Tidak Sesuai' ? 'border-red-400 bg-red-50' : 'border-slate-200 hover:border-slate-300'">
                            <input type="radio" name="keputusan" value="Tidak Sesuai" x-model="keputusan" class="text-red-600">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">Ditolak (Tidak Sesuai)</p>
                                <p class="text-xs text-slate-500">Eviden tidak memenuhi kriteria bintang mana pun. Indikator bernilai 0 dan klaim tidak dapat diubah lagi.</p>
                            </div>
                        </label>

                        @error('keputusan')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Indikator 20 (video): daftar periksa lima unsur; bintang mengikuti jumlah unsur yang dicentang --}}
                    @if((int) ($indikator?->nomor_urut) === 20)
                    <div class="mb-5 rounded-lg border border-slate-200 p-3" x-show="keputusan === 'Sesuai'" x-cloak
                         x-effect="if (bintangVideo !== null) bintang = Math.min(bintangVideo, bintangKlaim || 3)">
                        <p class="text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1">Daftar periksa video <span class="text-red-500">*</span></p>
                        <p class="text-[11px] text-slate-500 mb-2">Lampiran II: 5 unsur = bintang 3, 3–4 unsur = bintang 2, 1–2 unsur = bintang 1.</p>
                        @foreach(config('screening_aturan.video.unsur', []) as $kode => $label)
                        <label class="flex items-center gap-2 py-0.5 text-sm text-slate-700">
                            <input type="checkbox" name="unsur_video[]" value="{{ $kode }}" x-model="unsurVideo" class="rounded text-[#8B2424]">
                            {{ $label }}
                        </label>
                        @endforeach
                        <p class="mt-2 text-[11px] font-medium text-slate-600">Syarat teknis (dicatat, tidak menentukan bintang):</p>
                        @foreach(config('screening_aturan.video.teknis', []) as $kode => $label)
                        <label class="flex items-center gap-2 py-0.5 text-sm text-slate-700">
                            <input type="checkbox" name="teknis_video[]" value="{{ $kode }}" class="rounded text-slate-500" @checked(in_array($kode, old('teknis_video', []), true))>
                            {{ $label }}
                        </label>
                        @endforeach
                        <p class="mt-2 text-[11px] text-slate-600" x-show="bintangVideo !== null">
                            <span x-text="unsurVideo.length"></span> unsur terpenuhi: bintang <span x-text="bintangVideo"></span>.
                        </p>
                        @error('unsur_video')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                    {{-- Bintang yang disetujui (hanya untuk Sesuai; maksimal bintang yang diklaim) --}}
                    @if($klaim->parameter?->level_bintang)
                    @php
                        $maksBintang = (int) $klaim->parameter->level_bintang;
                        $usulanSistem = $klaim->screeningTerbaru?->bintang_sistem !== null ? (int) $klaim->screeningTerbaru->bintang_sistem : null;
                    @endphp
                    <div class="mb-5" x-show="keputusan === 'Sesuai'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">Bintang yang disetujui <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-3 gap-2">
                            @for($b = 1; $b <= 3; $b++)
                            <label class="relative flex cursor-pointer flex-col items-center rounded-lg border-2 p-2.5 text-center transition {{ $b > $maksBintang ? 'cursor-not-allowed opacity-40' : '' }}"
                                   :class="Number(bintang) === {{ $b }} ? 'border-amber-500 bg-amber-50' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="bintang_disetujui" value="{{ $b }}" x-model="bintang" class="sr-only" @disabled($b > $maksBintang)>
                                <span class="text-base font-bold text-amber-600">{{ str_repeat('★', $b) }}</span>
                                <span class="text-[11px] text-slate-600">Bintang {{ $b }}</span>
                                @if($b === $maksBintang)<span class="mt-0.5 text-[10px] font-medium text-slate-500">diklaim</span>@endif
                                @if($usulanSistem === $b)<span class="mt-0.5 rounded bg-[#8B2424]/10 px-1 text-[10px] font-semibold text-[#8B2424]">usulan sistem</span>@endif
                            </label>
                            @endfor
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-500">Boleh lebih rendah dari klaim, tidak boleh melebihi bintang yang diklaim.</p>
                        <p class="mt-1 text-[11px] font-medium text-orange-700" x-show="diturunkan">Bintang diturunkan: catatan untuk inovator wajib diisi.</p>
                        @error('bintang_disetujui')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                    {{-- Catatan --}}
                    <div class="mb-5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Catatan untuk Inovator
                            <span x-show="keputusan !== 'Sesuai' || diturunkan" class="text-red-500">*</span>
                        </label>
                        <textarea
                            name="catatan"
                            rows="5"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#8B2424] resize-none"
                            placeholder="Jelaskan alasan keputusan dan apa yang perlu diperbaiki (jika ada)..."
                        >{{ old('catatan') }}</textarea>

                        {{-- PERINGATAN ATURAN BISNIS --}}
                        <div class="mt-2 rounded bg-amber-50 border border-amber-200 p-2.5 text-xs text-amber-800">
                            ⚠️ <strong>Perhatian:</strong> Catatan ini akan dilihat oleh inovator. Jangan cantumkan penilaian otomatis atau istilah teknis sistem.
                        </div>

                        @error('catatan')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Alasan bila keputusan berbeda dari usulan sistem (catatan internal) --}}
                    <div class="mb-5"
                         x-show="berbeda"
                         x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Alasan berbeda dari screening <span class="text-red-500">*</span>
                        </label>
                        <textarea name="alasan_beda_sistem" rows="3"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-[#8B2424] resize-none"
                            placeholder="Mengapa keputusan Anda berbeda dari usulan sistem? (catatan internal, tidak dikirim ke inovator)">{{ old('alasan_beda_sistem') }}</textarea>
                        @error('alasan_beda_sistem')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button
                        type="button"
                        id="btn-submit-keputusan"
                        class="w-full rounded-lg bg-[#8B2424] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] disabled:opacity-50"
                        :disabled="!keputusan"
                    >
                        Kirim Keputusan
                    </button>
                </form>
                @endunlessrole
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnSubmit = document.getElementById('btn-submit-keputusan');
        const formKeputusan = document.getElementById('form-keputusan');

        if (btnSubmit && formKeputusan) {
            btnSubmit.addEventListener('click', function () {
                const dipilih = formKeputusan.querySelector('input[name="keputusan"]:checked');
                const tolak = dipilih && dipilih.value === 'Tidak Sesuai';
                Swal.fire({
                    title: tolak ? 'Tolak klaim ini?' : 'Kirim Keputusan?',
                    text: tolak
                        ? 'Keputusan Ditolak bersifat final: indikator bernilai 0 dan inovator tidak dapat memperbaiki klaim ini. Bila bukti masih bisa dilengkapi, pilih Perlu Revisi.'
                        : 'Tindakan ini akan langsung diberitahukan ke inovator.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#8B2424',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: tolak ? 'Ya, Tolak' : 'Ya, Kirim!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        formKeputusan.submit();
                    }
                });
            });
        }
    });
</script>
@endpush

@if($screeningMenunggu)
@push('scripts')
<script>
    // Tunggu hasil screening dari antrean (baca-saja, tanpa Gemini). Bila verifikator belum mulai
    // mengisi keputusan, halaman dimuat ulang sendiri; bila sudah, tampilkan tombol agar isian tidak hilang.
    (function () {
        const url = @json(route('verifikator.inovasi.status-screening', $klaim->id_inovasi));
        const idKlaim = @json((string) $klaim->id);
        const awal = @json($klaim->screeningTerbaru?->id);
        const mulai = Date.now();

        function sedangMengisi() {
            const f = document.getElementById('form-keputusan');
            if (!f) return false;
            if (f.querySelector('input[type=radio]:checked, input[type=checkbox]:checked')) return true;
            return Array.from(f.querySelectorAll('textarea')).some(t => t.value.trim() !== '');
        }

        async function cek() {
            if (Date.now() - mulai > 30 * 60 * 1000) return;
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (r.ok) {
                    const d = await r.json();
                    const masihAntre = d.menunggu.map(String).includes(idKlaim);
                    const baru = (d.terbaru[idKlaim] ?? null) !== awal;
                    if (baru || !masihAntre) {
                        if (!sedangMengisi()) { window.location.reload(); return; }
                        const b = document.getElementById('banner-screening-baru');
                        b.classList.remove('hidden'); b.classList.add('flex');
                        document.querySelectorAll('[data-penanda-antrean]').forEach(el => el.remove());
                        return;
                    }
                }
            } catch (e) { /* coba lagi */ }
            setTimeout(cek, 8000);
        }
        setTimeout(cek, 4000);
    })();
</script>
@endpush
@endif

@endsection
