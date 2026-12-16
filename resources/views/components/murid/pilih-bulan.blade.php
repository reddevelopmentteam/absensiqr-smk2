@props(['label', 'bisaMaju'])
<nav aria-label="Pilih bulan" class="flex items-center justify-between gap-3 rounded-3xl border border-gray-200 bg-white p-3 shadow-sm">
    <button type="button" wire:click="bulanSebelumnya" aria-label="Bulan sebelumnya"
        class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-deep transition hover:bg-blue-100 enabled:active:scale-95 motion-reduce:active:scale-100">
        <iconify-icon icon="mdi:chevron-left" width="24" height="24"></iconify-icon>
    </button>
    <h2 class="text-lg font-bold text-gray-800 sm:text-xl" aria-live="polite">{{ $label }}</h2>
    <button type="button" wire:click="bulanBerikutnya" aria-label="Bulan berikutnya" @disabled(! $bisaMaju)
        class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-deep transition hover:bg-blue-100 enabled:active:scale-95 motion-reduce:active:scale-100 disabled:cursor-not-allowed disabled:opacity-40">
        <iconify-icon icon="mdi:chevron-right" width="24" height="24"></iconify-icon>
    </button>
</nav>
