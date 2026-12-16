<div x-show="$wire.showModal" @keydown.escape.window="$wire.showModal = false" style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-5">
    <div @click.outside="$wire.showModal = false" role="dialog" aria-modal="true" aria-labelledby="judul-hapus-akun"
        class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">

        <h2 id="judul-hapus-akun" class="flex items-center gap-2 text-lg font-semibold text-gray-800">
            <span class="flex items-center justify-center rounded-lg bg-rose-100 p-2 text-rose-600">
                <iconify-icon icon="lineicons:trash-3" width="20" height="20"></iconify-icon>
            </span>
            Hapus akun murid
        </h2>

        <p class="mt-4 text-sm text-gray-600">
            Akun <span class="font-semibold capitalize">{{ $nama }}</span> akan dihapus dan murid tidak bisa masuk lagi.
            Data murid dan riwayat absennya tetap ada. Akun bisa dibuat lagi kapan saja.
        </p>

        <div class="mt-6 flex justify-end gap-3">
            <button type="button" @click="$wire.showModal = false" class="rounded-lg bg-gray-200 px-4 py-2 hover:bg-gray-300">Batal</button>
            <button type="button" wire:click="hapus" wire:loading.attr="disabled" class="rounded-lg bg-rose-500 px-4 py-2 text-white hover:bg-rose-600 disabled:opacity-70">Hapus</button>
        </div>
    </div>
</div>
