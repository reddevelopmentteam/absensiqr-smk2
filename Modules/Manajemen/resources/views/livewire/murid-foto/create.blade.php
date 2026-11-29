<div class="mb-20 space-y-6">

    @php
        $labelClass = 'mb-2 block text-sm font-semibold text-gray-700';
        $errorClass = 'mt-2 text-sm text-rose-500';
    @endphp

    <!-- BACK -->
    <div>
        <a href="{{ route('manajemen-foto-murid') }}" wire:navigate>
            <button
                class="group flex items-center gap-2 rounded-2xl border border-gray-200 bg-white px-5 py-3 text-sm font-semibold text-gray-700 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-main hover:text-blue-main hover:shadow-md">

                <iconify-icon
                    icon="lineicons:chevron-left"
                    width="20"
                    height="20"
                    class="transition group-hover:-translate-x-1">
                </iconify-icon>

                Kembali

            </button>
        </a>
    </div>

    <!-- HERO -->
    <div
        class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-main via-blue-deep to-[#07162f] p-6 shadow-lg">

        <div class="absolute -right-16 -top-16 h-60 w-60 rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute bottom-0 left-0 h-40 w-40 rounded-full bg-cyan-400/10 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">

            <div class="flex items-center gap-5">

                <div
                    class="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/10 bg-white/10 backdrop-blur">

                    <iconify-icon
                        icon="solar:gallery-add-bold"
                        width="34"
                        height="34"
                        class="text-white">
                    </iconify-icon>

                </div>

                <div>
                    <h1 class="text-3xl font-bold text-white">
                        Tambah Foto Murid
                    </h1>

                    <p class="mt-1 text-sm text-blue-100">
                        Pilih nama murid lalu upload foto untuk data profil murid.
                    </p>
                </div>

            </div>

            <div
                class="rounded-2xl border border-white/15 bg-white/10 px-5 py-4 backdrop-blur">

                <p class="text-xs uppercase tracking-[0.2em] text-blue-100">
                    Form
                </p>

                <h2 class="mt-1 text-lg font-bold text-white">
                    Upload Foto
                </h2>

            </div>

        </div>

    </div>

    <!-- FORM CARD -->
    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">

        <!-- CARD HEADER -->
        <div
            class="flex flex-col gap-4 border-b border-gray-200 bg-gray-50 px-6 py-5 md:flex-row md:items-center md:justify-between">

            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    Form Foto Murid
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Pilih murid dan tambahkan gambar yang jelas.
                </p>
            </div>

            <div
                class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-main">

                <iconify-icon
                    icon="solar:shield-check-bold"
                    width="18"
                    height="18">
                </iconify-icon>

                Data Aman

            </div>

        </div>

        <!-- FORM -->
        <form
            wire:submit.prevent="store"
            class="space-y-8 p-6">

            <!-- SEARCH MURID -->
            @php
                $muridSuggestions = collect($listMurid ?? [])->map(fn ($murid) => [
                    'id' => (int) $murid->id,
                    'nama' => $murid->nama,
                    'nipd' => $murid->nipd,
                    'label' => trim($murid->nama . ' - ' . $murid->nipd),
                ])->values();
            @endphp

            <div
                x-data="{
                    open: false,
                    query: @js($selectedLabel ?? ''),
                    selectedId: @entangle('murid_id').live,
                    students: @js($muridSuggestions),
                    activeIndex: -1,

                    get suggestions() {
                        const term = this.query.trim().toLocaleLowerCase()
                        return this.students.filter(student =>
                            student.label.toLocaleLowerCase().includes(term)
                        ).slice(0, 20)
                    },

                    search() {
                        this.selectedId = null
                        this.open = true
                        this.activeIndex = -1
                    },

                    select(student) {
                        this.query = student.label
                        this.selectedId = student.id
                        this.open = false
                        this.activeIndex = -1
                    },

                    move(direction) {
                        this.open = true
                        const count = this.suggestions.length
                        if (!count) return
                        this.activeIndex = (this.activeIndex + direction + count) % count
                        this.$nextTick(() => {
                            document.getElementById('murid-option-' + this.activeIndex)?.scrollIntoView({ block: 'nearest' })
                        })
                    },

                    chooseActive() {
                        if (this.open && this.activeIndex >= 0) {
                            this.select(this.suggestions[this.activeIndex])
                        }
                    }
                }"
                @click.outside="open = false"
                @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                class="relative">

                <label for="murid-search" class="{{ $labelClass }}">
                    Nama Murid
                </label>

                <div class="flex items-center gap-3 rounded-2xl border border-gray-300 bg-gray-50 px-4 py-3 transition focus-within:border-blue-main focus-within:bg-white">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-main">
                        <iconify-icon icon="solar:user-bold" width="22" height="22"></iconify-icon>
                    </div>

                    <input
                        id="murid-search"
                        type="text"
                        x-model="query"
                        @input="search()"
                        @focus="open = true"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="chooseActive()"
                        @keydown.escape.prevent.stop="open = false"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="murid-suggestions"
                        :aria-expanded="open"
                        :aria-activedescendant="open && activeIndex >= 0 ? 'murid-option-' + activeIndex : null"
                        aria-describedby="murid-search-help"
                        autocomplete="off"
                        placeholder="Cari nama atau NIPD murid..."
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-gray-700 outline-none focus:ring-0">

                    <iconify-icon icon="solar:magnifer-linear" width="20" height="20" class="text-gray-400"></iconify-icon>
                </div>

                <p id="murid-search-help" class="mt-2 text-xs text-gray-500">
                    Ketik nama atau NIPD, lalu pilih murid dari saran yang muncul. Maksimal 20 saran ditampilkan.
                </p>

                <div
                    x-show="open"
                    x-transition
                    style="display:none"
                    class="absolute z-50 mt-2 max-h-64 w-full overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-xl scroll-thin">
                    <ul id="murid-suggestions" role="listbox" aria-label="Saran murid">
                        <template x-for="(student, index) in suggestions" :key="student.id">
                            <li
                                :id="'murid-option-' + index"
                                role="option"
                                :aria-selected="selectedId === student.id"
                                @mousedown.prevent
                                @click="select(student)"
                                @mouseenter="activeIndex = index"
                                :class="activeIndex === index ? 'bg-blue-main text-white' : 'text-gray-700'"
                                class="flex cursor-pointer items-center justify-between gap-4 px-4 py-3 transition">
                                <div>
                                    <h4 class="font-semibold capitalize" x-text="student.nama"></h4>
                                    <p class="text-xs opacity-70" x-text="'NIPD : ' + (student.nipd ?? '-')"></p>
                                </div>
                                <iconify-icon
                                    x-show="selectedId === student.id"
                                    icon="lineicons:check"
                                    width="18"
                                    height="18">
                                </iconify-icon>
                            </li>
                        </template>
                    </ul>
                    <p x-show="suggestions.length === 0" role="status" class="px-4 py-4 text-sm text-gray-500">
                        Murid tidak ditemukan.
                    </p>
                </div>

                @error('murid_id')
                    <p class="{{ $errorClass }}">
                        {{ $message }}
                    </p>
                @enderror

            </div>

            <!-- UPLOAD FOTO -->
            <div
                x-data="{
                    preview: null,
                    fileName: null,
                    originalSize: 0,
                    resultSize: null,
                    resultFormat: null,
                    compressed: false,
                    compressing: false,
                    uploading: false,
                    progress: 0,
                    error: null,
                    dragging: false,
                    dragDepth: 0,
                    existingImage: @entangle('selectedImagePath'),

                    formatSize(bytes) {
                        const value = Number(bytes) || 0
                        if (value <= 0) return '0 KB'
                        if (value < 1024 * 1024) return (value / 1024).toFixed(0) + ' KB'
                        return (value / 1024 / 1024).toFixed(2) + ' MB'
                    },

                    async handleFile(event) {
                        const file = event.target.files && event.target.files[0]

                        await this.processFile(file)
                    },

                    async handleDrop(event) {
                        this.dragging = false
                        this.dragDepth = 0

                        const files = event.dataTransfer ? event.dataTransfer.files : null
                        const file = files && files.length ? files[0] : null

                        await this.processFile(file)
                    },

                    async processFile(file) {
                        if (!file) return

                        const input = this.$refs.imageInput

                        this.error = null
                        this.progress = 0
                        this.compressed = false
                        this.resultSize = null
                        this.resultFormat = null
                        this.fileName = file.name
                        this.originalSize = file.size
                        this.revokePreview()
                        this.preview = URL.createObjectURL(file)

                        if (!window.MuridPhotoCompressor && window.loadMuridPhotoCompressor) {
                            try {
                                await window.loadMuridPhotoCompressor()
                            } catch (loadError) {
                                // ditangani di bawah
                            }
                        }

                        if (!window.MuridPhotoCompressor) {
                            this.error = 'Modul kompresi gambar gagal dimuat. Muat ulang halaman lalu coba lagi.'
                            this.resetSelection(input)
                            return
                        }

                        this.compressing = true

                        try {
                            const result = await window.MuridPhotoCompressor.prepare(file, (value) => {
                                this.progress = Math.min(99, Math.round(value))
                            })

                            this.compressing = false
                            this.compressed = result.compressed
                            this.resultSize = result.finalSize
                            this.resultFormat = result.formatLabel
                            this.fileName = result.file.name
                            this.revokePreview()
                            this.preview = URL.createObjectURL(result.file)
                            this.upload(result.file)
                        } catch (err) {
                            this.compressing = false
                            this.error = err && err.message ? err.message : 'Kompresi gambar gagal.'
                            this.resetSelection(input)
                        }
                    },

                    upload(file) {
                        this.uploading = true
                        this.progress = 0

                        $wire.upload('image', file,
                            () => {
                                this.uploading = false
                                this.progress = 100
                            },
                            (message) => {
                                this.uploading = false
                                this.error = message || 'Upload foto gagal. Foto lama tetap dipertahankan.'
                                this.resetSelection(this.$refs.imageInput)
                            },
                            (value) => {
                                this.progress = Math.round(value)
                            }
                        )
                    },

                    revokePreview() {
                        if (this.preview) URL.revokeObjectURL(this.preview)
                    },

                    resetSelection(input) {
                        this.revokePreview()
                        this.preview = null
                        this.fileName = null
                        this.originalSize = 0
                        this.resultSize = null
                        this.resultFormat = null
                        this.compressed = false
                        this.compressing = false
                        this.uploading = false

                        if (input) input.value = null
                        $wire.set('image', null)
                    },

                    clearPreview() {
                        this.error = null
                        this.resetSelection(this.$refs.imageInput)
                    }
                }"
                @dragenter.prevent="dragDepth++; dragging = true"
                @dragover.prevent
                @dragleave.prevent="dragDepth--; if (dragDepth <= 0) { dragDepth = 0; dragging = false }"
                @drop.prevent="handleDrop($event)">

                <label class="{{ $labelClass }}">
                    Gambar Murid
                </label>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-[18rem_1fr]">

                    <!-- PREVIEW -->
                    <div
                        class="flex items-center justify-center rounded-3xl border-2 border-dashed p-5 transition"
                        :class="dragging ? 'border-blue-main bg-blue-100 ring-4 ring-blue-main/20' : 'border-blue-300 bg-blue-50'">

                        <div
                            class="relative h-72 w-56 overflow-hidden rounded-[2rem] border border-white bg-white shadow-sm">

                            <!-- preview -->
                            <img
                                x-show="preview"
                                :src="preview"
                                class="h-full w-full object-cover"
                                alt="Preview Foto Murid">

                            <img
                                x-show="!preview && existingImage"
                                :src="existingImage"
                                class="h-full w-full object-cover"
                                alt="Foto Murid Saat Ini">

                            <!-- empty -->
                            <div
                                x-show="!preview && !existingImage"
                                class="flex h-full w-full flex-col items-center justify-center gap-3 bg-gray-50 text-center">

                                <div
                                    class="flex h-16 w-16 items-center justify-center rounded-3xl bg-blue-100 text-blue-main">

                                    <iconify-icon
                                        icon="solar:user-bold"
                                        width="34"
                                        height="34">
                                    </iconify-icon>

                                </div>

                                <div>
                                    <p class="text-sm font-semibold text-gray-700">
                                        Belum ada foto
                                    </p>

                                    <p class="mt-1 text-xs text-gray-400">
                                        Preview akan tampil di sini
                                    </p>
                                </div>

                            </div>

                            <!-- drop overlay -->
                            <div
                                x-show="dragging"
                                x-cloak
                                class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 bg-blue-main/90 p-4 text-center text-white">

                                <iconify-icon icon="solar:gallery-download-bold" width="38" height="38"></iconify-icon>

                                <p class="text-sm font-semibold">
                                    Lepaskan foto di sini
                                </p>

                                <p class="text-xs text-blue-100">
                                    Preview & kompresi otomatis
                                </p>

                            </div>

                            <!-- loading -->
                            <div
                                x-show="compressing || uploading"
                                x-cloak
                                class="absolute inset-0 flex items-center justify-center bg-white/80 backdrop-blur-sm">

                                <div class="flex flex-col items-center gap-2 text-blue-main">

                                    <iconify-icon
                                        icon="line-md:loading-twotone-loop"
                                        width="32"
                                        height="32">
                                    </iconify-icon>

                                    <p class="text-xs font-semibold" x-text="compressing ? 'Mengompres...' : 'Mengupload...'">
                                        Mengupload...
                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                    <!-- INPUT -->
                    <div
                        class="flex flex-col justify-center rounded-3xl border border-gray-200 bg-gray-50 p-5">

                        <div class="mb-5">

                            <h4 class="font-bold text-gray-800">
                                Upload Foto Murid
                            </h4>

                            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                                Klik untuk memilih gambar, atau tarik &amp; lepas (drag &amp; drop) foto
                                ke area preview di samping. Gunakan foto yang jelas dengan format JPG, PNG,
                                atau WEBP. Foto lebih dari 2 MB akan dikompres otomatis menjadi WEBP
                                (maksimal 2 MB) langsung di browser.
                            </p>

                        </div>

                        <label
                            class="group flex cursor-pointer items-center justify-center gap-2 rounded-2xl border border-dashed border-blue-300 bg-blue-50 px-5 py-5 text-sm font-semibold text-blue-main transition hover:bg-blue-main hover:text-white">

                            <iconify-icon
                                icon="solar:upload-bold"
                                width="20"
                                height="20"
                                class="transition group-hover:-translate-y-0.5">
                            </iconify-icon>

                            Pilih / Tarik Gambar Murid

                            <input
                                x-ref="imageInput"
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="handleFile($event)">

                        </label>

                        <!-- FILE INFO -->
                        <div
                            x-show="fileName"
                            x-transition
                            class="mt-4 rounded-2xl border border-gray-200 bg-white p-4">

                            <div class="flex items-center justify-between gap-3">

                                <div class="flex min-w-0 items-center gap-3">

                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">

                                        <iconify-icon
                                            icon="solar:gallery-check-bold"
                                            width="20"
                                            height="20">
                                        </iconify-icon>

                                    </div>

                                    <div class="min-w-0">
                                        <p class="text-xs text-gray-400">
                                            File dipilih
                                        </p>

                                        <p
                                            x-text="fileName"
                                            class="truncate text-sm font-semibold text-gray-700">
                                        </p>

                                        <p
                                            x-text="'Ukuran asli: ' + formatSize(originalSize)"
                                            class="mt-0.5 text-xs text-gray-400">
                                        </p>
                                    </div>

                                </div>

                                <button
                                    type="button"
                                    @click="clearPreview()"
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 transition hover:bg-rose-500 hover:text-white">

                                    <iconify-icon
                                        icon="lineicons:xmark-circle"
                                        width="20"
                                        height="20">
                                    </iconify-icon>

                                </button>

                            </div>

                            <!-- STATUS KOMPRESI -->
                            <dl
                                x-show="resultSize !== null"
                                x-transition
                                class="mt-3 grid grid-cols-2 gap-y-1.5 border-t border-gray-100 pt-3 text-xs">

                                <dt class="text-gray-400">Status kompresi</dt>
                                <dd
                                    class="text-right font-semibold"
                                    :class="compressed ? 'text-emerald-600' : 'text-gray-600'"
                                    x-text="compressed ? 'Dikompres otomatis' : 'Tanpa kompresi'">
                                </dd>

                                <dt class="text-gray-400">Ukuran hasil</dt>
                                <dd
                                    class="text-right font-semibold text-gray-700"
                                    x-text="formatSize(resultSize)">
                                </dd>

                                <dt class="text-gray-400">Format hasil</dt>
                                <dd
                                    class="text-right font-semibold text-gray-700"
                                    x-text="resultFormat">
                                </dd>

                            </dl>

                            <!-- PROGRESS -->
                            <div
                                x-show="compressing || uploading"
                                x-cloak
                                class="mt-3">

                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span x-text="compressing ? 'Mengompres gambar...' : 'Mengunggah gambar...'"></span>
                                    <span x-text="progress + '%'"></span>
                                </div>

                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-gray-200">
                                    <div
                                        class="h-full rounded-full bg-blue-main transition-all"
                                        :style="'width: ' + progress + '%'">
                                    </div>
                                </div>

                            </div>

                        </div>

                        <p
                            x-show="error"
                            x-text="error"
                            class="mt-3 text-sm text-rose-500">
                        </p>

                        @error('image')
                            <p class="{{ $errorClass }}">
                                {{ $message }}
                            </p>
                        @enderror

                    </div>

                </div>

            </div>

            <!-- INFO -->
            <div
                class="rounded-3xl border border-blue-100 bg-blue-50 p-5">

                <div class="flex gap-4">

                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-main text-white">

                        <iconify-icon
                            icon="solar:info-circle-bold"
                            width="24"
                            height="24">
                        </iconify-icon>

                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-800">
                            Catatan
                        </h3>

                        <p class="mt-1 text-sm leading-relaxed text-gray-500">
                            Foto akan disimpan berdasarkan murid yang dipilih. Pastikan nama murid dan gambar sudah benar sebelum menyimpan data.
                        </p>
                    </div>

                </div>

            </div>

            <!-- ACTION -->
            <div
                class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">

                <a href="{{ route('manajemen-foto-murid') }}" wire:navigate>
                    <button
                        type="button"
                        class="w-full rounded-2xl border border-gray-300 bg-white px-6 py-3 font-semibold text-gray-700 transition hover:bg-gray-100 sm:w-auto">

                        Batal

                    </button>
                </a>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="store,image"
                    class="group flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-blue-main to-blue-deep px-6 py-3 font-semibold text-white shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl active:scale-95 disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto">

                    <iconify-icon
                        wire:loading.remove
                        wire:target="store,image"
                        icon="lineicons:save"
                        width="20"
                        height="20"
                        class="transition group-hover:scale-110">
                    </iconify-icon>

                    <iconify-icon
                        wire:loading
                        wire:target="store,image"
                        icon="line-md:loading-twotone-loop"
                        width="20"
                        height="20">
                    </iconify-icon>

                    <span wire:loading.remove wire:target="store,image">
                        Simpan Foto
                    </span>

                    <span wire:loading wire:target="store,image">
                        Menyimpan...
                    </span>

                </button>

            </div>

        </form>

    </div>

</div>