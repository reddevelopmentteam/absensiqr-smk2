{{-- Navigasi bawah halaman murid (HP). Lengkungan putih bergeser ke menu aktif. --}}
@php
    $menuMurid = \App\Support\MenuMurid::daftar();
    $aktif = collect($menuMurid)->search(fn ($menu) => request()->routeIs($menu['route']));
    $aktif = $aktif === false ? 0 : $aktif;
    $alamat = array_map(fn ($menu) => route($menu['route'], absolute: false), $menuMurid);
    $gerak = 'duration-500 ease-[cubic-bezier(0.34,1.35,0.64,1)] motion-reduce:transition-none';
@endphp
{{-- @persist: elemennya sama di setiap halaman, jadi animasi tetap berjalan saat wire:navigate. --}}
@persist('navigasi-murid')
    <nav aria-label="Menu utama"
        x-data="{
            aktif: {{ $aktif }},
            alamat: @js($alamat),
            pindah(url) {
                const i = this.alamat.indexOf(new URL(url, location.origin).pathname)
                if (i >= 0) this.aktif = i
            },
            // Browser membatalkan transisi CSS saat elemen dipindah ke halaman baru,
            // jadi gerakannya disambung dari posisi terakhir yang terlihat.
            sambung(onSwap) {
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return

                const posisi = el => getComputedStyle(el).translate
                const awal = [...this.$root.querySelectorAll('[data-gerak]')].map(el => [el, posisi(el)])

                onSwap(() => queueMicrotask(() => awal.forEach(([el, dari]) => {
                    const ke = posisi(el)
                    if (dari !== ke) el.animate({ translate: [dari, ke] }, { duration: 450, easing: 'cubic-bezier(0.34, 1.35, 0.64, 1)' })
                })))
            },
        }"
        x-on:livewire:navigate.window="pindah($event.detail.url)"
        x-on:alpine:navigating.window="sambung($event.detail.onSwap)"
        x-on:livewire:navigated.window="pindah(location.href)"
        class="fixed inset-x-0 bottom-0 z-40 rounded-t-[1.25rem] bg-white pb-[env(safe-area-inset-bottom)] drop-shadow-[0_-3px_10px_rgba(5,38,89,0.14)] md:hidden">
        <div class="mx-auto max-w-lg px-4">
            <ul class="relative grid h-[4.5rem] grid-cols-4">

                <!-- lengkungan menu aktif -->
                <li aria-hidden="true" data-gerak class="pointer-events-none absolute inset-y-0 left-0 w-1/4 transition-transform {{ $gerak }}"
                    style="translate: {{ $aktif * 100 }}% 0" :style="{ translate: `${aktif * 100}% 0` }">
                    <svg viewBox="0 0 84 30" width="84" height="30" class="absolute -top-6 left-1/2 -translate-x-1/2 fill-white">
                        <path d="M0 24C16 24 18 0 42 0S68 24 84 24V30H0Z" />
                    </svg>
                    <span class="absolute -top-[1.1rem] left-1/2 h-11 w-11 -translate-x-1/2 rounded-full bg-white shadow-[0_2px_8px_rgba(5,38,89,0.18)]"></span>
                </li>

                @foreach ($menuMurid as $i => $menu)
                    <li>
                        <a href="{{ route($menu['route']) }}" wire:navigate
                            @if ($i === $aktif) aria-current="page" @endif :aria-current="aktif === {{ $i }} ? 'page' : null"
                            class="group relative flex h-full flex-col items-center justify-end gap-1 rounded-2xl pb-3 text-xs font-medium text-gray-600 transition-colors duration-300 aria-[current=page]:font-bold aria-[current=page]:text-blue-deep-solid focus-visible:outline-2 focus-visible:outline-blue-deep-solid">
                            <span data-gerak class="relative h-6 w-6 transition-transform {{ $gerak }} group-active:scale-90 group-aria-[current=page]:-translate-y-[1.45rem]">
                                <iconify-icon noobserver icon="{{ $menu['ikon']['inactive'] }}" width="24" height="24"
                                    class="absolute inset-0 transition-opacity duration-300 group-aria-[current=page]:opacity-0"></iconify-icon>
                                <iconify-icon noobserver icon="{{ $menu['ikon']['active'] }}" width="24" height="24"
                                    class="absolute inset-0 opacity-0 transition-opacity duration-300 group-aria-[current=page]:opacity-100"></iconify-icon>
                            </span>
                            {{ $menu['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
@endpersist
