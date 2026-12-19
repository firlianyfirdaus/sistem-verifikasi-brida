@extends('layouts.app')

@section('title', 'Klaim & Unggah - ' . $indikator->nama)

@section('content')

<div class="space-y-8 pb-20" x-data="stepperData()">

    {{-- HEADER --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('inovator.inovasi.show', $inovasi->id) }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-semibold text-slate-800">Klaim Indikator {{ $indikator->nomor_urut }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $indikator->nama }}</p>
            </div>
        </div>
        
        {{-- STEP INDICATOR --}}
        <div class="flex items-center gap-2 text-sm font-medium">
            <span class="flex h-6 w-6 items-center justify-center rounded-full" :class="step >= 1 ? 'bg-[#8B2424] text-white' : 'bg-slate-200 text-slate-500'">1</span>
            <div class="h-px w-4 bg-slate-300"></div>
            <span class="flex h-6 w-6 items-center justify-center rounded-full" :class="step >= 2 ? 'bg-[#8B2424] text-white' : 'bg-slate-200 text-slate-500'">2</span>
            <div class="h-px w-4 bg-slate-300"></div>
            <span class="flex h-6 w-6 items-center justify-center rounded-full" :class="step >= 3 ? 'bg-[#8B2424] text-white' : 'bg-slate-200 text-slate-500'">3</span>
        </div>
    </div>

    {{-- FORM --}}
    <form id="formKlaim" action="{{ route('inovator.inovasi.klaim.simpan', [$inovasi->id, $indikator->id]) }}" method="POST" enctype="multipart/form-data" @submit.prevent="submitForm">
        @csrf
        <input type="hidden" name="simpan_draft" x-model="simpanDraft">
        <input type="hidden" name="id_parameter" x-model="selectedParamId">
        
        {{-- STEP 1: PILIH BINTANG --}}
        <div x-show="step === 1" x-transition.opacity>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">Langkah 1: Pilih Level Bintang</h2>
                <p class="text-sm text-slate-600 mb-6">Pilih kriteria yang sesuai dengan kondisi inovasi Anda saat ini.</p>
                
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach($indikator->parameters as $param)
                    <label class="relative cursor-pointer rounded-xl border-2 p-4 transition" :class="selectedParamId == {{ $param->id }} ? 'border-[#8B2424] bg-red-50/50' : 'border-slate-200 hover:border-slate-300'">
                        <input type="radio" name="id_parameter_radio" value="{{ $param->id }}" x-model="selectedParamId" class="sr-only" @change="setParam({{ $param->toJson() }})">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">Bintang {{ $param->level_bintang }}</span>
                            <div x-show="selectedParamId == {{ $param->id }}" class="h-5 w-5 rounded-full bg-[#8B2424] text-white flex items-center justify-center">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                        </div>
                        <p class="mt-3 text-sm text-slate-600">{{ $param->kriteria_teks }}</p>
                    </label>
                    @endforeach
                </div>

                {{-- VARIANS (DINAMIS DARI DB) --}}
                <div class="mt-8 border-t border-slate-100 pt-6" x-show="hasVarian" style="display: none;">
                    <label class="mb-2 block text-sm font-semibold text-slate-800">Varian / Definisi Operasional <span class="text-red-500">*</span></label>
                    <p class="text-xs text-slate-500 mb-3">Sesuai manual IID, Indikator ini mewajibkan pemilihan salah satu varian.</p>
                    <select name="varian_dipilih" x-model="defOps" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-[#8B2424]" @change="updateSlots()">
                        <option value="">-- Pilih Varian --</option>
                        <template x-for="v in Object.keys(varianData)" :key="v">
                            <option :value="v" x-text="v"></option>
                        </template>
                    </select>
                </div>

                <div class="mt-8 flex justify-end gap-3">
                    <button type="button" @click="nextStep(1)" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] disabled:opacity-50" :disabled="!canGoStep2()">
                        Lanjutkan
                    </button>
                </div>
            </div>
        </div>

        {{-- STEP 2: LENGKAPI SLOT (UI BARU) --}}
        <div x-show="step === 2" x-transition.opacity style="display: none;">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">Langkah 2: Lengkapi Slot & Bukti Eviden</h2>
                
                {{-- TAMPILAN DAFTAR BERKAS: indikator yang slotnya berupa pilihan jenis media (semua slot opsional).
                     Satu berkas boleh memuat beberapa jenis sekaligus, jadi inovator mencentang isi tiap berkas. --}}
                <template x-if="modeDaftar()">
                    <div class="space-y-4">
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                            <p>Unggah bukti dukung, lalu centang jenis yang <strong>dimuat</strong> setiap berkas. Satu berkas boleh memuat beberapa jenis sekaligus.</p>
                            <p class="mt-2 font-semibold">
                                Terpenuhi: <span x-text="jenisTerpenuhi().length"></span> dari <span x-text="slots.length"></span> jenis
                                <template x-if="paramData && paramData.jumlah_eviden_minimum">
                                    <span class="font-normal" x-text="'(minimal ' + paramData.jumlah_eviden_minimum + ' untuk Bintang ' + paramData.level_bintang + ')'"></span>
                                </template>
                            </p>
                            <p class="mt-1 text-xs" x-show="jenisTerpenuhi().length > 0" x-text="jenisTerpenuhi().map(k => labelSlot(k)).join(' • ')"></p>
                        </div>

                        {{-- Berkas tersimpan / hasil impor --}}
                        <template x-for="(doc, dIdx) in existingDocs" :key="'d' + doc.id">
                            <div class="rounded-lg border bg-white p-4 text-sm" :class="slotDokumen(doc).length ? 'border-slate-200' : 'border-amber-300 bg-amber-50/40'">
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700" x-text="'Dokumen ' + (dIdx + 1)"></span>
                                    <span class="font-medium text-slate-800 truncate" x-text="doc.nama_berkas"></span>
                                    <template x-if="doc.is_diimpor">
                                        <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800">Impor</span>
                                    </template>
                                </div>
                                <p class="text-xs font-medium text-slate-600 mb-1.5">Berkas ini memuat:</p>
                                <div class="flex flex-wrap gap-x-5 gap-y-1.5">
                                    <template x-for="s in slots" :key="s.kode">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-[#8B2424] focus:ring-[#8B2424]"
                                                :checked="slotDokumen(doc).includes(s.kode)"
                                                @change="aturSlotBerkas(doc, s.kode, $event.target.checked)">
                                            <span x-text="s.label"></span>
                                        </label>
                                    </template>
                                </div>
                                <p class="mt-2 text-[11px] text-amber-700" x-show="!slotDokumen(doc).length">Belum ada yang dicentang; berkas ini belum dihitung.</p>
                            </div>
                        </template>

                        {{-- Berkas baru yang akan diunggah --}}
                        <template x-for="(f, fIdx) in berkasBaru" :key="'b' + fIdx">
                            <div class="rounded-lg border border-dashed border-[#8B2424]/40 bg-white p-4 text-sm">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="rounded bg-red-50 px-2 py-0.5 text-xs font-semibold text-[#8B2424]" x-text="'Dokumen ' + (existingDocs.length + fIdx + 1) + ' (baru)'"></span>
                                        <span class="font-medium text-slate-800 truncate" x-text="f.file.name"></span>
                                        <span class="text-[10px] text-slate-500" x-text="(f.file.size / 1024 / 1024).toFixed(2) + ' MB'"></span>
                                    </div>
                                    <button type="button" @click="berkasBaru.splice(fIdx, 1)" class="text-red-500 hover:text-red-700 shrink-0"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                </div>
                                <p class="text-xs font-medium text-slate-600 mb-1.5">Berkas ini memuat: <span class="text-red-500">*</span></p>
                                <div class="flex flex-wrap gap-x-5 gap-y-1.5">
                                    <template x-for="s in slots" :key="s.kode">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" :value="s.kode" x-model="f.slots" class="h-4 w-4 rounded border-slate-300 text-[#8B2424] focus:ring-[#8B2424]">
                                            <span x-text="s.label"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div class="relative rounded border-2 border-dashed border-slate-300 bg-white px-4 py-6 transition hover:border-[#8B2424]/50 text-center">
                            <svg class="mx-auto h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <label for="file-daftar" class="mt-2 inline-block cursor-pointer text-sm font-medium text-[#8B2424] hover:text-[#701C1C]">
                                Tambah berkas
                                <input id="file-daftar" type="file" multiple class="sr-only" @change="tambahBerkasDaftar($event)" :accept="getAccept(slots[0] ? slots[0].format : [])">
                            </label>
                            <p class="mt-1 text-xs text-slate-500">Format: <span class="uppercase" x-text="slots[0] ? slots[0].format.join(', ') : ''"></span> &bull; Maks: <span x-text="slots[0] ? getMaxSize(slots[0].format) : ''"></span>MB</p>
                        </div>
                    </div>
                </template>

                <div class="space-y-6" x-show="!modeDaftar()">
                    <template x-for="(slot, idx) in slots" :key="idx">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-5">
                            <h3 class="text-sm font-bold text-slate-800 mb-1" x-text="slot.label"></h3>
                            <p class="text-xs text-slate-500 mb-4">
                                <template x-if="slot.min > 0">
                                    <span class="font-medium text-blue-600">Min. <span x-text="slot.min"></span> berkas &bull; </span>
                                </template>
                                Format: <span class="uppercase" x-text="slot.format.join(', ')"></span> &bull; Maks: <span x-text="getMaxSize(slot.format)"></span>MB
                            </p>
                            
                            {{-- Input Keterangan Khusus --}}
                            <template x-if="needsKeterangan()">
                                <div class="mb-4">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan / Nama Daerah / Nama Kegiatan <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="slot.keterangan" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-[#8B2424]" placeholder="Contoh: Bimbingan Teknis Inovasi Daerah 2026">
                                </div>
                            </template>

                            {{-- Dropzone Area --}}
                            <div class="relative rounded border-2 border-dashed border-slate-300 bg-white px-4 py-6 transition hover:border-[#8B2424]/50">
                                <div class="text-center">
                                    <svg class="mx-auto h-8 w-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                    <div class="mt-2 text-sm text-slate-600">
                                        <label :for="'file-' + idx" class="cursor-pointer font-medium text-[#8B2424] hover:text-[#701C1C]">
                                            Pilih berkas
                                            <input :id="'file-' + idx" type="file" multiple class="sr-only" @change="handleFiles($event, idx)" :accept="getAccept(slot.format)">
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            {{-- Tautan Khusus Video --}}
                            <template x-if="slot.format.includes('mp4')">
                                <div class="mt-4">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Tautan YouTube / GDrive (Opsional)</label>
                                    <input type="url" x-model="slot.tautan" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-[#8B2424]" placeholder="https://...">
                                </div>
                            </template>

                            {{-- Preview Files in Slot --}}
                            <div class="mt-3 space-y-2" x-show="slot.files && slot.files.length > 0">
                                <template x-for="(f, fIdx) in slot.files" :key="fIdx">
                                    <div class="flex items-center justify-between rounded bg-white p-2 border border-slate-200 text-sm">
                                        <div class="flex flex-col truncate flex-1 mr-3">
                                            <span class="truncate font-medium text-slate-700" x-text="f.file.name"></span>
                                            <span class="text-[10px] text-slate-500" x-text="(f.file.size / 1024 / 1024).toFixed(2) + ' MB'"></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <template x-if="slot.per_tahun">
                                                <select x-model="f.tahun" class="w-24 rounded border border-slate-300 px-1 py-1 text-xs outline-none focus:border-[#8B2424]">
                                                    <option value="">Tahun...</option>
                                                    <template x-for="thn in parseTahun(slot.tahun_syarat)" :key="thn">
                                                        <option :value="thn" x-text="thn"></option>
                                                    </template>
                                                </select>
                                            </template>
                                            <button type="button" @click="removeFile(idx, fIdx)" class="text-red-500 hover:text-red-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Slot yang terpenuhi oleh berkas gabungan dari slot lain --}}
                            <template x-if="getSharedDocsForSlot(slot.kode).length > 0">
                                <div class="mt-4 rounded border border-emerald-200 bg-emerald-50 p-3">
                                    <h4 class="text-xs font-semibold text-emerald-800 mb-1.5">Terpenuhi oleh berkas gabungan:</h4>
                                    <template x-for="doc in getSharedDocsForSlot(slot.kode)" :key="'g' + doc.id">
                                        <p class="text-xs text-emerald-900">
                                            <span class="font-medium" x-text="doc.nama_berkas"></span>
                                            <span class="text-emerald-700" x-text="'(berkas utama di slot ' + labelSlot(doc.slot) + ')'"></span>
                                        </p>
                                    </template>
                                </div>
                            </template>

                            {{-- Berkas yang Sudah Tersimpan / Diimpor di Slot Ini --}}
                            <template x-if="getExistingDocsForSlot(slot.kode).length > 0">
                                <div class="mt-4 border-t border-slate-200 pt-3">
                                    <h4 class="text-xs font-semibold text-slate-700 mb-2">Berkas Tersimpan pada Slot Ini:</h4>
                                    <div class="space-y-2">
                                        <template x-for="doc in getExistingDocsForSlot(slot.kode)" :key="doc.id">
                                            <div class="rounded bg-white border border-slate-200 text-xs">
                                            <div class="flex items-center justify-between p-2.5">
                                                <div class="flex items-center gap-2 truncate flex-1 mr-3">
                                                    <span class="font-medium text-slate-800 truncate" x-text="doc.nama_berkas"></span>
                                                    <span class="text-[11px] text-slate-500" x-text="'Tahun: ' + (doc.tahun_eviden || '-')"></span>
                                                    <template x-if="doc.is_diimpor">
                                                        <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800">Impor</span>
                                                    </template>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <select @change="pindahSlot(doc.id, $event.target.value)" class="rounded border border-slate-300 px-2 py-1 text-xs outline-none focus:border-[#8B2424]">
                                                        <option value="">Pindah slot...</option>
                                                        <template x-for="s in slots" :key="s.kode">
                                                            <option :value="s.kode" x-text="s.label" :selected="s.kode === doc.slot"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                            {{-- Berkas gabungan: satu berkas memuat bukti untuk beberapa slot --}}
                                            <template x-if="slots.length > 1">
                                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 bg-slate-50/60 px-2.5 py-2">
                                                    <span class="text-[11px] font-medium text-slate-600">Berkas ini juga memuat:</span>
                                                    <template x-for="s in slots.filter(s => s.kode !== doc.slot)" :key="s.kode">
                                                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-700 cursor-pointer">
                                                            <input type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-[#8B2424] focus:ring-[#8B2424]"
                                                                :checked="(doc.slot_tambahan || []).includes(s.kode)"
                                                                @change="ubahSlotTambahan(doc, s.kode, $event.target.checked)">
                                                            <span x-text="s.label"></span>
                                                        </label>
                                                    </template>
                                                </div>
                                            </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                        </div>
                    </template>
                </div>

                {{-- Berkas Belum Masuk Slot / Perlu Ditempatkan --}}
                <template x-if="!modeDaftar() && getUnslottedDocs().length > 0">
                    <div class="mt-6 rounded-lg border-2 border-amber-300 bg-amber-50 p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="h-5 w-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <h3 class="text-sm font-bold text-amber-800">Berkas Hasil Impor Perlu Penempatan Slot</h3>
                        </div>
                        <p class="text-xs text-amber-700 mb-3">Berkas berikut tersimpan tetapi belum dicocokkan ke slot eviden. Silakan pilih slot tujuan di bawah ini sebelum mengirim ke verifikator.</p>
                        <div class="space-y-2">
                            <template x-for="doc in getUnslottedDocs()" :key="doc.id">
                                <div class="flex items-center justify-between rounded bg-white p-3 border border-amber-200 text-xs shadow-sm">
                                    <div class="truncate mr-3">
                                        <span class="font-medium text-slate-800 block truncate" x-text="doc.nama_berkas"></span>
                                        <span class="text-[10px] text-slate-500" x-text="'Tahun: ' + (doc.tahun_eviden || '-') + ' • Berkas hasil impor laporan'"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <select @change="pindahSlot(doc.id, $event.target.value)" class="rounded border border-amber-300 bg-amber-50/50 px-2.5 py-1.5 text-xs text-slate-800 focus:border-[#8B2424]">
                                            <option value="">-- Tempatkan ke Slot --</option>
                                            <template x-for="s in slots" :key="s.kode">
                                                <option :value="s.kode" x-text="s.label"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Status Message --}}
                <div x-show="errorMessage" class="mt-4 rounded bg-red-50 p-3 text-sm text-red-700 border border-red-200" x-text="errorMessage"></div>

                <div class="flex justify-between gap-3 pt-6 mt-6 border-t border-slate-100">
                    <button type="button" @click="step = 1" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Kembali
                    </button>
                    <div class="flex gap-2">
                        <button type="button" @click="saveDraft" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Simpan Draft
                        </button>
                        <button type="button" @click="nextStep(2)" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]" :disabled="!canGoStep3()">
                            Lanjut Konfirmasi
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- STEP 3: KONFIRMASI --}}
        <div x-show="step === 3" x-transition.opacity style="display: none;">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm text-center">
                <svg class="mx-auto h-12 w-12 text-[#8B2424]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <h2 class="mt-4 text-xl font-bold text-slate-800">Konfirmasi Pengiriman Klaim</h2>
                <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">Anda akan mengirimkan klaim Bintang <span x-text="paramData ? paramData.level_bintang : ''" class="font-bold"></span> untuk diperiksa oleh verifikator BRIDA.</p>
                <p class="text-xs text-slate-500 mt-1">Sistem tidak akan menampilkan penilaian otomatis. Keputusan sepenuhnya ada pada verifikator.</p>

                <div class="mt-8 flex justify-center gap-3">
                    <button type="button" @click="step = 2" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Periksa Lagi
                    </button>
                    <button type="submit" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                        Unggah & Kirim
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('stepperData', () => ({
        step: 1,
        selectedParamId: '{{ $klaim->id_parameter ?? "" }}',
        paramData: null,
        defOps: '{{ $klaim->varian_dipilih ?? "" }}',
        hasVarian: false,
        varianData: {},
        
        slots: [],
        errorMessage: '',
        tahunUkur: parseInt('{{ $inovasi->tahun_ukur }}'),
        existingDocs: @json($klaim ? $klaim->dokumenEvidens : []),
        berkasBaru: [],

        init() {
            if(this.selectedParamId) {
                const param = @json($indikator->parameters).find(p => p.id == this.selectedParamId);
                if(param) {
                    this.setParam(param);
                    if (this.defOps) {
                        this.step = 2; // Auto-resume if they come back to upload
                    }
                }
            }
        },

        setParam(param) {
            this.paramData = param;
            this.varianData = typeof param.varian === 'string' ? JSON.parse(param.varian) : (param.varian || {});
            this.hasVarian = Object.keys(this.varianData).length > 0;
            
            if(!this.hasVarian) {
                this.defOps = '';
                this.updateSlots();
            } else if (this.defOps) {
                this.updateSlots();
            }
        },

        updateSlots() {
            this.slots = [];
            let slotSource = [];

            if (this.hasVarian && this.defOps && this.varianData[this.defOps]) {
                slotSource = this.varianData[this.defOps].slots || this.varianData[this.defOps];
            }
            if ((!slotSource || !slotSource.length) && this.paramData && this.paramData.slot_eviden) {
                let parsed = typeof this.paramData.slot_eviden === 'string' ? JSON.parse(this.paramData.slot_eviden) : this.paramData.slot_eviden;
                if (Array.isArray(parsed) && parsed.length > 0) {
                    slotSource = parsed;
                }
            }

            if(slotSource && Array.isArray(slotSource) && slotSource.length > 0) {
                this.slots = slotSource.map(s => ({
                    ...s,
                    keterangan: '',
                    tautan: '',
                    files: []
                }));
            } else if (this.paramData) {
                // Fallback: parameter belum punya slot_eviden terkonfigurasi,
                // buat satu slot default dari jenis & jumlah eviden minimumnya.
                let fmt = ['pdf', 'jpg', 'jpeg', 'png'];
                let ak = this.paramData.aturan_keras;
                if (ak) {
                    if (typeof ak === 'string') { try { ak = JSON.parse(ak); } catch (e) { ak = null; } }
                    if (ak && Array.isArray(ak.format_diizinkan) && ak.format_diizinkan.length) {
                        fmt = ak.format_diizinkan;
                    }
                }
                this.slots = [{
                    kode: 'utama',
                    label: this.paramData.jenis_eviden || 'Bukti Dukung',
                    min: this.paramData.jumlah_eviden_minimum || 1,
                    format: fmt,
                    keterangan: '',
                    tautan: '',
                    files: []
                }];
            }
        },

        canGoStep2() {
            if (!this.selectedParamId) return false;
            if (this.hasVarian && !this.defOps) return false;
            return true;
        },

        needsKeterangan() {
            return {{ in_array($indikator->nomor_urut, [4, 14]) ? 'true' : 'false' }};
        },

        getMaxSize(formats) {
            if(!formats) return 25;
            return formats.includes('mp4') ? 200 : 25;
        },

        getAccept(formats) {
            if(!formats) return '*/*';
            let accepts = [];
            if(formats.includes('pdf')) accepts.push('application/pdf');
            if(formats.includes('jpg')) accepts.push('image/jpeg', 'image/png');
            if(formats.includes('mp4')) accepts.push('video/mp4', 'video/quicktime');
            return accepts.join(',');
        },

        parseTahun(syarat) {
            if(!syarat) return [this.tahunUkur];
            // Format syarat: "T-0,T-1" atau "T-1/T-2"
            let options = [];
            if(syarat.includes('T-0')) options.push(this.tahunUkur);
            if(syarat.includes('T-1')) options.push(this.tahunUkur - 1);
            if(syarat.includes('T-2')) options.push(this.tahunUkur - 2);
            return options.length ? options : [this.tahunUkur];
        },

        handleFiles(e, slotIdx) {
            this.errorMessage = '';
            let newFiles = Array.from(e.target.files);
            let slot = this.slots[slotIdx];
            let maxMb = this.getMaxSize(slot.format);
            
            let validFiles = [];
            newFiles.forEach(f => {
                if(f.size > (maxMb * 1024 * 1024)) {
                    this.errorMessage = `File ${f.name} kebesaran. Maks ${maxMb}MB.`;
                } else {
                    validFiles.push({ file: f, tahun: '' });
                }
            });
            
            slot.files = [...slot.files, ...validFiles];
            e.target.value = '';
        },

        removeFile(slotIdx, fIdx) {
            this.slots[slotIdx].files.splice(fIdx, 1);
        },

        nextStep(current) {
            if (current === 1) {
                this.simpanDraft = 1;
                let fd = new FormData(document.getElementById('formKlaim'));
                fetch(document.getElementById('formKlaim').action, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(r => r.json()).then(data => {
                    this.simpanDraft = 0;
                    this.step = 2;
                });
            } else if (current === 2) {
                if (this.modeDaftar()) {
                    const kosong = this.berkasBaru.find(f => !f.slots.length);
                    if (kosong) {
                        this.errorMessage = `Centang isi berkas "${kosong.file.name}" terlebih dahulu.`;
                        return;
                    }
                    this.errorMessage = '';
                    this.step = 3;
                    return;
                }
                // Check if all slots met minimum requirements
                let ready = true;
                this.slots.forEach(s => {
                    let total = s.files.length + (s.tautan ? 1 : 0);
                    if (s.min > 0 && total < s.min) {
                        this.errorMessage = `Slot "${s.label}" membutuhkan minimal ${s.min} berkas.`;
                        ready = false;
                    }
                    if (this.needsKeterangan() && !s.keterangan && total > 0) {
                        this.errorMessage = `Keterangan pada "${s.label}" wajib diisi.`;
                        ready = false;
                    }
                    if (s.per_tahun && total > 0) {
                        s.files.forEach(f => {
                            if (!f.tahun) {
                                this.errorMessage = `Tahun untuk berkas ${f.file.name} belum dipilih.`;
                                ready = false;
                            }
                        });
                    }
                });
                if(ready) {
                    this.errorMessage = '';
                    this.step = 3;
                }
            }
        },

        canGoStep3() {
            return true; 
        },

        saveDraft() {
            window.location.href = "{{ route('inovator.inovasi.show', $inovasi->id) }}";
        },

        submitForm(e) {
            let btn = e.target.querySelector('button[type="submit"]');
            btn.innerHTML = 'Mengunggah...';
            btn.disabled = true;
            
            let fd = new FormData(e.target);
            
            // Clean up and append grouped files
            let globalFileIdx = 0;
            if (this.modeDaftar()) {
                const urutan = this.slots.map(s => s.kode);
                this.berkasBaru.forEach(f => {
                    const dimuat = urutan.filter(k => f.slots.includes(k));
                    fd.append(`files[${globalFileIdx}]`, f.file);
                    fd.append(`slot[${globalFileIdx}]`, dimuat[0] || '');
                    dimuat.slice(1).forEach(k => fd.append(`slot_tambahan[${globalFileIdx}][]`, k));
                    globalFileIdx++;
                });
            }
            this.slots.forEach((s, sIdx) => {
                s.files.forEach((f) => {
                    fd.append(`files[${globalFileIdx}]`, f.file);
                    fd.append(`slot[${globalFileIdx}]`, s.kode);
                    if(s.keterangan) fd.append(`keterangan[${globalFileIdx}]`, s.keterangan);
                    if(f.tahun) fd.append(`tahun_eviden[${globalFileIdx}]`, f.tahun);
                    globalFileIdx++;
                });
                
                if (s.tautan) {
                    fd.append(`tautan_eviden[${sIdx}]`, s.tautan);
                    fd.append(`tautan_slot[${sIdx}]`, s.kode);
                }
            });

            fetch(e.target.action, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(r => r.json()).then(data => {
                if(data.status === 'success') {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: 'Klaim dan Eviden berhasil dikirim.',
                        icon: 'success',
                        confirmButtonColor: '#8B2424',
                        confirmButtonText: 'Kembali'
                    }).then(() => {
                        window.location.href = "{{ route('inovator.inovasi.show', $inovasi->id) }}";
                    });
                } else if(data.message) {
                    this.errorMessage = data.message;
                    this.step = 2; // go back to show error
                    btn.innerHTML = 'Unggah & Kirim';
                    btn.disabled = false;
                }
            }).catch(err => {
                this.errorMessage = 'Terjadi kesalahan sistem.';
                this.step = 2;
                btn.innerHTML = 'Unggah & Kirim';
                btn.disabled = false;
            });
        },

        getExistingDocsForSlot(slotCode) {
            return this.existingDocs.filter(d => d.slot === slotCode);
        },

        // Tampilan daftar berkas: semua slot opsional, lebih dari satu, tanpa tahun/keterangan/video.
        modeDaftar() {
            return this.slots.length > 1
                && this.slots.every(s => !(s.min > 0) && !s.per_tahun && !(s.format || []).includes('mp4'))
                && !this.needsKeterangan();
        },

        slotDokumen(doc) {
            return [doc.slot, ...(doc.slot_tambahan || [])].filter(Boolean);
        },

        jenisTerpenuhi() {
            const kode = this.slots.map(s => s.kode);
            const semua = [
                ...this.existingDocs.flatMap(d => this.slotDokumen(d)),
                ...this.berkasBaru.flatMap(f => f.slots),
            ];
            return kode.filter(k => semua.includes(k));
        },

        tambahBerkasDaftar(e) {
            const maxMb = this.getMaxSize(this.slots[0] ? this.slots[0].format : []);
            Array.from(e.target.files).forEach(f => {
                if (f.size > maxMb * 1024 * 1024) {
                    this.errorMessage = `File ${f.name} kebesaran. Maks ${maxMb}MB.`;
                } else {
                    this.berkasBaru.push({ file: f, slots: [] });
                }
            });
            e.target.value = '';
        },

        aturSlotBerkas(doc, kode, aktif) {
            const klaimId = '{{ $klaim->id ?? "" }}';
            if (!klaimId) return;
            const urutan = this.slots.map(s => s.kode);
            const sebelum = { slot: doc.slot, slot_tambahan: [...(doc.slot_tambahan || [])] };
            const kini = this.slotDokumen(doc);
            const baru = urutan.filter(k => k === kode ? aktif : kini.includes(k));
            doc.slot = baru[0] || null;
            doc.slot_tambahan = baru.slice(1);

            fetch(`/inovator/klaim/${klaimId}/atur-slot-berkas`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ id_dokumen: doc.id, slot_dimuat: baru })
            }).then(async r => {
                const res = await r.json();
                if (!r.ok || res.status !== 'success') throw new Error(res.message || 'Gagal');
                doc.slot = res.slot;
                doc.slot_tambahan = res.slot_tambahan || [];
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1500 });
            }).catch(err => {
                doc.slot = sebelum.slot;
                doc.slot_tambahan = sebelum.slot_tambahan;
                Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.message });
            });
        },

        getSharedDocsForSlot(slotCode) {
            return this.existingDocs.filter(d => d.slot !== slotCode && (d.slot_tambahan || []).includes(slotCode));
        },

        labelSlot(kode) {
            const s = this.slots.find(s => s.kode === kode);
            return s ? s.label : (kode || '-');
        },

        ubahSlotTambahan(doc, kode, aktif) {
            const klaimId = '{{ $klaim->id ?? "" }}';
            if (!klaimId) return;
            const sebelum = [...(doc.slot_tambahan || [])];
            const baru = aktif ? [...new Set([...sebelum, kode])] : sebelum.filter(k => k !== kode);
            doc.slot_tambahan = baru;

            fetch(`/inovator/klaim/${klaimId}/slot-tambahan`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ id_dokumen: doc.id, slot_tambahan: baru })
            }).then(async r => {
                const res = await r.json();
                if (!r.ok || res.status !== 'success') throw new Error(res.message || 'Gagal');
                doc.slot_tambahan = res.slot_tambahan;
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2000 });
            }).catch(err => {
                doc.slot_tambahan = sebelum;
                Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.message });
            });
        },

        getUnslottedDocs() {
            const slotCodes = this.slots.map(s => s.kode);
            return this.existingDocs.filter(d => !d.slot || !slotCodes.includes(d.slot));
        },

        pindahSlot(docId, slotTujuan) {
            if (!slotTujuan) return;
            const klaimId = '{{ $klaim->id ?? "" }}';
            if (!klaimId) return;

            fetch(`/inovator/klaim/${klaimId}/pindah-slot`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ id_dokumen: docId, slot_tujuan: slotTujuan })
            }).then(r => r.json()).then(res => {
                if (res.status === 'success') {
                    const doc = this.existingDocs.find(d => d.id === docId);
                    if (doc) {
                        doc.slot = slotTujuan;
                        doc.slot_tambahan = (doc.slot_tambahan || []).filter(k => k !== slotTujuan);
                    }
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2000
                    });
                }
            }).catch(err => {
                Swal.fire({ icon: 'error', title: 'Gagal memindahkan berkas' });
            });
        }
    }));
});
</script>

@endsection
