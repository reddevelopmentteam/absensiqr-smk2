<div x-show="$wire.showModal" @keydown.escape.window="$wire.showModal = false" style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-5">
    <form wire:submit="simpan" @click.outside="$wire.showModal = false" role="dialog" aria-modal="true"
        aria-labelledby="judul-kelas-guru" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">

        <h2 id="judul-kelas-guru" class="text-lg font-semibold text-gray-800">Kelas guru</h2>
        <p class="mt-1 text-sm text-gray-600">
            Pilih kelas yang dipegang <span class="font-semibold capitalize">{{ $nama }}</span> sebagai wali kelas.
            Memilih kelas lain berarti pindah dari kelas sebelumnya.
        </p>

        <div class="mt-5">
            @if ($showModal)
                <livewire:components.searchable-select wire:model="rombel_id" wire:key="kelas-guru-{{ $guruId }}"
                    :options="$listRombel" value-key="id" label-key="nama" label="Kelas" placeholder="Cari kelas..."
                    all-label="Belum ada kelas" not-found-text="Kelas tidak ditemukan." />
            @endif
        </div>
        @error('rombel_id')
            <p role="alert" class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror

        @error('akun')
            <p role="alert" class="mt-3 text-sm text-rose-600">{{ $message }}</p>
        @enderror

        <div class="mt-6 flex justify-end gap-3">
            <button type="button" @click="$wire.showModal = false" class="rounded-lg bg-gray-200 px-4 py-2 hover:bg-gray-300">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-blue-deep px-4 py-2 text-white hover:bg-blue-deep-solid disabled:opacity-70">Simpan</button>
        </div>
    </form>
</div>
