<div x-show="$wire.showModal" @keydown.escape.window="$wire.showModal = false" style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-5">
    <form wire:submit="simpan" @click.outside="$wire.showModal = false" role="dialog" aria-modal="true"
        aria-labelledby="judul-ganti-password-guru" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">

        <h2 id="judul-ganti-password-guru" class="text-lg font-semibold text-gray-800">Ganti password</h2>
        <p class="mt-1 text-sm text-gray-600">
            Password baru untuk <span class="font-semibold capitalize">{{ $nama }}</span>.
            Guru yang sedang masuk akan diminta login ulang.
        </p>

        <label for="password-guru" class="mb-2 mt-5 block text-sm font-semibold text-gray-700">Password baru</label>
        <input id="password-guru" type="text" wire:model="password" autocomplete="off" placeholder="Minimal 8 karakter"
            class="w-full rounded-2xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-blue-main focus:outline-none focus:ring-4 focus:ring-blue-100">
        @error('password')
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
