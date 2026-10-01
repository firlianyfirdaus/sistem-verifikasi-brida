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

                @if($indikator->nomor_urut == 16)
                <div class="mt-8 border-t border-slate-100 pt-6">
                    <label class="mb-2 block text-sm font-semibold text-slate-800">Definisi Operasional Kemanfaatan <span class="text-red-500">*</span></label>
                    <p class="text-xs text-slate-500 mb-3">Sesuai manual IID, Indikator Kemanfaatan mewajibkan pemilihan satu dari 5 definisi di bawah ini.</p>
                    <select name="definisi_operasional_dipilih" x-model="defOps" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-[#8B2424]">
                        <option value="">-- Pilih Definisi --</option>
                        <option value="Jumlah Penerima Manfaat">Jumlah Penerima Manfaat</option>
                        <option value="% Peningkatan Jumlah Unit">% Peningkatan Jumlah Unit</option>
                        <option value="Efisiensi Belanja">Efisiensi Belanja</option>
                        <option value="Peningkatan Pendapatan">Peningkatan Pendapatan</option>
                        <option value="Jumlah Produk">Jumlah Produk</option>
                    </select>
                </div>
                @endif

                <div class="mt-8 flex justify-end gap-3">
                    <button type="button" @click="nextStep(1)" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] disabled:opacity-50" :disabled="!canGoStep2()">
                        Lanjutkan
                    </button>
                </div>
            </div>
        </div>

        {{-- STEP 2: KETENTUAN EVIDEN --}}
        <div x-show="step === 2" x-transition.opacity style="display: none;">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-800 mb-4">Langkah 2: Pahami Syarat Eviden</h2>
                
                <div class="rounded-lg bg-blue-50 border border-blue-100 p-5 mb-6">
                    <p class="text-sm font-semibold text-blue-900 mb-2">Eviden yang dibutuhkan:</p>
                    <p class="text-base text-blue-800 mb-4" x-text="paramData ? paramData.jenis_eviden : ''"></p>
                    
                    <ul class="grid grid-cols-2 gap-3 text-sm text-blue-800">
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Minimal <span class="font-bold" x-text="paramData ? paramData.jumlah_eviden_minimum : 0"></span> Berkas
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Maksimal <span class="font-bold" x-text="ukuranMaks"></span> MB
                        </li>
                        <li class="flex items-center gap-2 col-span-2">
                            <svg class="h-4 w-4 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            Format Diizinkan: <span class="font-bold uppercase" x-text="formatDiizinkan"></span>
                        </li>
                    </ul>
                </div>

                {{-- Checklist/Catatan Khusus --}}
                @if(in_array($indikator->nomor_urut, [3, 4, 5]))
                <div class="rounded-lg border border-orange-200 bg-orange-50 p-4 mb-6">
                    <p class="text-sm font-semibold text-orange-900 mb-1">Perhatian Khusus Indikator {{ $indikator->nomor_urut }}</p>
                    <p class="text-sm text-orange-800">
                        Indikator ini membutuhkan bukti per tahun anggaran. Jika Anda memilih Bintang 2 atau 3, 
                        pastikan Anda mengunggah <strong>1 dokumen per tahun yang diklaim</strong> secara terpisah pada langkah berikutnya.
                    </p>
                </div>
                @endif

                <div class="flex justify-between gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="step = 1" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Kembali
                    </button>
                    <button type="button" @click="nextStep(2)" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C]">
                        Saya Mengerti, Lanjut Unggah
                    </button>
                </div>
            </div>
        </div>

        {{-- STEP 3: UNGGAH --}}
        <div x-show="step === 3" x-transition.opacity style="display: none;">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-800 mb-2">Langkah 3: Unggah Eviden</h2>
                <p class="text-sm text-slate-500 mb-6">Pilih satu atau beberapa berkas yang relevan. Sistem akan mengecek duplikasi (SHA-256) otomatis.</p>
                
                {{-- Dropzone Input --}}
                <div class="relative mb-6">
                    <div class="flex justify-center rounded-xl border-2 border-dashed border-slate-300 px-6 py-10 transition hover:border-[#8B2424]/50 hover:bg-slate-50">
                        <div class="text-center">
                            <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="mt-4 flex text-sm text-slate-600 justify-center">
                                <label for="file-upload" class="relative cursor-pointer rounded-md bg-white font-medium text-[#8B2424] focus-within:outline-none focus-within:ring-2 focus-within:ring-[#8B2424] hover:text-[#701C1C]">
                                    <span>Pilih berkas dari perangkat</span>
                                    <input id="file-upload" name="files[]" type="file" multiple class="sr-only" @change="handleFiles" :accept="acceptString">
                                </label>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Maks <span x-text="ukuranMaks"></span>MB per file</p>
                        </div>
                    </div>
                </div>

                {{-- Tautan Khusus Video --}}
                <div x-show="terimaTautan" class="mb-6 rounded-lg bg-slate-50 p-4 border border-slate-200">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tautan Google Drive / YouTube (Opsional)</label>
                    <input type="url" name="tautan_eviden" x-model="tautan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#8B2424]" placeholder="https://...">
                </div>

                {{-- Preview Berkas --}}
                <div x-show="files.length > 0" class="mb-6 space-y-3">
                    <h4 class="text-sm font-semibold text-slate-800">Berkas yang akan diunggah:</h4>
                    <template x-for="(file, index) in files" :key="index">
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                            <div class="flex items-center gap-3 overflow-hidden">
                                <div class="h-10 w-10 shrink-0 rounded bg-slate-100 flex items-center justify-center text-slate-500">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </div>
                                <div class="truncate">
                                    <p class="truncate text-sm font-medium text-slate-800" x-text="file.name"></p>
                                    <p class="text-xs text-slate-500" x-text="(file.size / 1024 / 1024).toFixed(2) + ' MB'"></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                @if(in_array($indikator->nomor_urut, [3, 4, 5]))
                                <input type="number" :name="'tahun_eviden[' + index + ']'" placeholder="Tahun (T-0)" class="w-24 rounded border border-slate-300 px-2 py-1 text-xs outline-none focus:border-[#8B2424]" required>
                                @endif
                                <button type="button" @click="removeFile(index)" class="text-red-500 hover:text-red-700 p-1">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Status Message --}}
                <div x-show="errorMessage" class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700 border border-red-200" x-text="errorMessage"></div>

                <div class="flex justify-between gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="step = 2" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Kembali
                    </button>
                    <div class="flex gap-2">
                        <button type="button" @click="saveDraft" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Simpan Draft (Keluar)
                        </button>
                        <button type="submit" class="rounded-lg bg-[#8B2424] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701C1C] disabled:opacity-50" :disabled="!canSubmit()">
                            Unggah & Kirim
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- Membutuhkan Alpine.js & SweetAlert2 --}}
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('stepperData', () => ({
        step: 1,
        selectedParamId: '{{ $klaim->id_parameter ?? "" }}',
        paramData: null,
        defOps: '{{ $klaim->definisi_operasional_dipilih ?? "" }}',
        
        // Aturan
        formatDiizinkan: '',
        ukuranMaks: 0,
        terimaTautan: false,
        acceptString: '',
        
        // Files
        files: [],
        tautan: '',
        simpanDraft: 0,
        errorMessage: '',
        minEviden: 0,

        init() {
            if(this.selectedParamId) {
                const param = @json($indikator->parameters).find(p => p.id == this.selectedParamId);
                if(param) this.setParam(param);
            }
        },

        setParam(param) {
            this.paramData = param;
            let aturan = typeof param.aturan_keras === 'string' ? JSON.parse(param.aturan_keras) : param.aturan_keras;
            
            this.formatDiizinkan = aturan.format_diizinkan.join(', ');
            this.ukuranMaks = aturan.ukuran_maks_mb;
            this.terimaTautan = aturan.terima_tautan || false;
            this.minEviden = param.jumlah_eviden_minimum;
            
            let accepts = [];
            if(aturan.format_diizinkan.includes('pdf')) accepts.push('application/pdf');
            if(aturan.format_diizinkan.includes('jpg')) accepts.push('image/jpeg', 'image/png');
            if(aturan.format_diizinkan.includes('mp4')) accepts.push('video/mp4', 'video/quicktime');
            this.acceptString = accepts.join(',');
        },

        canGoStep2() {
            if (!this.selectedParamId) return false;
            @if($indikator->nomor_urut == 16)
                if (!this.defOps) return false;
            @endif
            return true;
        },

        nextStep(current) {
            if (current === 1) {
                // Draft call (AJAX) to save Step 1 in DB immediately
                this.simpanDraft = 1;
                let fd = new FormData(document.getElementById('formKlaim'));
                fetch(document.getElementById('formKlaim').action, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(r => r.json()).then(data => {
                    this.simpanDraft = 0; // reset
                    this.step = 2;
                });
            } else if (current === 2) {
                this.step = 3;
            }
        },

        handleFiles(e) {
            this.errorMessage = '';
            let newFiles = Array.from(e.target.files);
            
            // Validasi Max Size
            let hasError = false;
            newFiles.forEach(f => {
                if(f.size > (this.ukuranMaks * 1024 * 1024)) {
                    this.errorMessage = `Ukuran file ${f.name} melebihi batas ${this.ukuranMaks}MB.`;
                    hasError = true;
                }
            });
            
            if(!hasError) {
                this.files = [...this.files, ...newFiles];
            }
            e.target.value = ''; // reset input
        },

        removeFile(index) {
            this.files.splice(index, 1);
        },

        canSubmit() {
            let total = this.files.length + (this.tautan ? 1 : 0);
            return total >= this.minEviden;
        },

        saveDraft() {
            window.location.href = "{{ route('inovator.inovasi.show', $inovasi->id) }}";
        },

        submitForm(e) {
            if(!this.canSubmit()) {
                this.errorMessage = `Minimal butuh ${this.minEviden} berkas/tautan.`;
                return;
            }
            
            let btn = e.target.querySelector('button[type="submit"]');
            btn.innerHTML = 'Mengunggah...';
            btn.disabled = true;
            
            // Inject files manually since we are managing state
            let fd = new FormData(e.target);
            fd.delete('files[]');
            this.files.forEach((f, i) => {
                fd.append(`files[${i}]`, f);
                // Also append tahun_eviden if it exists
                let inputYear = e.target.querySelector(`input[name="tahun_eviden[${i}]"]`);
                if(inputYear) {
                    fd.append(`tahun_eviden[${i}]`, inputYear.value);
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
                        text: data.message || 'Berkas berhasil dikirim dan masuk antrean proses.',
                        icon: 'success',
                        confirmButtonColor: '#8B2424',
                        confirmButtonText: 'Kembali ke Detail'
                    }).then(() => {
                        window.location.href = "{{ route('inovator.inovasi.show', $inovasi->id) }}";
                    });
                } else if(data.message) {
                    this.errorMessage = data.message;
                    btn.innerHTML = 'Unggah & Kirim';
                    btn.disabled = false;
                }
            }).catch(err => {
                this.errorMessage = 'Terjadi kesalahan sistem.';
                btn.innerHTML = 'Unggah & Kirim';
                btn.disabled = false;
            });
        }
    }));
});
</script>

@endsection
