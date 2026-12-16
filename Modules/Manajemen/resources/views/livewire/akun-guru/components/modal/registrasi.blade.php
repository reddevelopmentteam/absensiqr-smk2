<div x-show="$wire.showModal" @keydown.escape.window="$wire.showModal = false" style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-5">
    <form wire:submit="simpan" @click.outside="$wire.showModal = false" role="dialog" aria-modal="true"
        aria-labelledby="judul-registrasi-guru" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">

        <h2 id="judul-registrasi-guru" class="text-lg font-semibold text-gray-800">Registrasi akun guru</h2>
        <p class="mt-1 text-sm text-gray-600">
            Buat akun login untuk <span class="font-semibold capitalize">{{ $nama }}</span>.
        </p>

        <dl class="mt-5 divide-y divide-gray-200 rounded-2xl bg-blue-50 px-4 text-sm">
            <div class="flex justify-between gap-4 py-3">
                <dt class="text-gray-600">Wali kelas</dt>
                <dd class="text-right font-semibold">{{ $kelas ?: 'Belum ada kelas' }}</dd>
            </div>
            <div class="flex justify-between gap-4 py-3">
                <dt class="text-gray-600">Password awal (tanggal lahir)</dt>
                <dd class="text-right font-semibold tabular-nums">{{ $passwordAwal ?: 'Belum diisi' }}</dd>
            </div>
        </dl>

        <label for="email-guru" class="mb-2 mt-5 block text-sm font-semibold text-gray-700">Email login</label>
        <input id="email-guru" type="email" wire:model="email" autocomplete="off" placeholder="nama@contoh.com"
            class="w-full rounded-2xl border border-gray-300 bg-gray-50 px-4 py-3 text-sm focus:border-blue-main focus:outline-none focus:ring-4 focus:ring-blue-100">
        @error('email')
            <p role="alert" class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
        <p class="mt-2 text-xs text-gray-500">Guru juga bisa masuk dengan NUPTK atau NIP.</p>

        @error('akun')
            <p role="alert" class="mt-3 text-sm text-rose-600">{{ $message }}</p>
        @enderror

        <div class="mt-6 flex justify-end gap-3">
            <button type="button" @click="$wire.showModal = false" class="rounded-lg bg-gray-200 px-4 py-2 hover:bg-gray-300">Batal</button>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-blue-deep px-4 py-2 text-white hover:bg-blue-deep-solid disabled:opacity-70">Registrasi</button>
        </div>
    </form>
</div>
