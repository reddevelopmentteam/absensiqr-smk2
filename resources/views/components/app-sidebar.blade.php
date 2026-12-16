{{-- Kerangka sidebar, dipakai halaman admin dan halaman murid. Isi menu lewat slot.
     pencarian: kotak cari menu. laci: tampil sebagai laci di HP; false = disembunyikan. --}}
@props(['pencarian' => true, 'laci' => true])

@php
    $siteSettings = $siteSettings ?? [];
    $siteLogo = \App\Models\Setting::resolveAssetUrl(
        $siteSettings['logo'] ?? null,
        asset('assets/img/logo_smkn_2.png'),
    );
    $siteName = $siteSettings['nama_website'] ?? 'ICT Absensi';
    $siteCopyright = $siteSettings['copyright'] ?? 'SMKN 2 Banjarmasin © 2026';
    // Server-readable sidebar state (mirror of the client localStorage key,
    // written by Alpine $watch on every toggle). Lets Blade render the correct
    // collapsed class BEFORE any client JS runs, so neither full loads nor
    // wire:navigate swaps ever paint the wrong state first.
    $isSidebarCollapsed = request()->cookie('sidebar-collapsed') === '1';
@endphp
<aside id="app-sidebar" x-cloak aria-label="Sidebar navigasi utama"
    x-data="{
        cariMenu: '',
        daftarMenu: [],
        init() {
            const teks = el => el.textContent.trim().replace(/\s+/g, ' ')

            // Diambil dari menu yang dirender, jadi hak akses user otomatis ikut berlaku.
            this.daftarMenu = [...this.$el.querySelectorAll('a.sidebar-leaf')].map(link => {
                const grup = []
                for (let el = link.closest('.sidebar-group-wrap'); el; el = el.parentElement.closest('.sidebar-group-wrap')) {
                    grup.unshift(teks(el.querySelector('.sidebar-label')))
                }

                return {
                    href: link.href,
                    nama: teks(link.querySelector('.sidebar-label')),
                    grup: grup.join(' / '),
                    ikon: link.querySelector('iconify-icon')?.getAttribute('icon'),
                    aktif: link.hasAttribute('aria-current'),
                }
            })

            this.$watch('isSidebarCollapsed', ciut => { if (ciut) this.cariMenu = '' })
        },
        get hasilMenu() {
            const kata = this.cariMenu.toLowerCase().split(/\s+/).filter(Boolean)
            const cocok = teks => kata.every(k => teks.toLowerCase().includes(k))

            // Yang cocok di nama menu didahulukan dari yang hanya cocok di nama grupnya.
            return this.daftarMenu
                .filter(m => cocok(m.grup + ' ' + m.nama))
                .sort((a, b) => cocok(b.nama) - cocok(a.nama))
        },
        bukaPencarian() {
            if (window.matchMedia('(min-width: 768px)').matches) this.isSidebarCollapsed = false
        },
    }"
    class="{{ $laci ? '' : 'max-md:hidden ' }}fixed md:sticky top-0 right-0 md:right-auto md:left-0
        z-50 flex h-screen w-64 sm:w-72 md:w-72 lg:w-80
        max-w-[85vw] shrink-0 flex-col p-1
        rounded-tl-4xl md:rounded-tl-none md:rounded-tr-4xl
        border-l md:border-l-0 md:border-r border-white/10
        bg-gradient-to-b from-blue-deep to-[#03152d]
        shadow-[8px_0_30px_rgba(0,0,0,0.15)]
        {{ $isSidebarCollapsed ? 'sidebar-collapsed' : '' }}"
    :class="{
        'translate-x-0': openside,
        'translate-x-full md:translate-x-0': !openside,
        'sidebar-collapsed': isSidebarCollapsed
    }"
    @click="if ($event.target.closest('a[href]')) openside = false">
    <div class="sidebar-header flex items-center justify-start px-2 gap-4 pt-4">
        <img src="{{ $siteLogo }}" @unless ($laci) loading="lazy" @endunless class="sidebar-logo w-10 shrink-0" alt="">

        <div class="sidebar-header-text sidebar-label min-w-0">
            <h1 class="text-start text-sm font-semibold uppercase text-white text-shadow-2xs truncate">
                {{ $siteName }}
            </h1>

            <p class="hidden text-[10px] uppercase text-gray-400 md:block">
                smkn 2 banjarmasin
            </p>
        </div>

        <!-- close drawer (mobile only) -->
        <button type="button" @click="openside = false" aria-label="Tutup menu navigasi"
            aria-controls="app-sidebar"
            class="sidebar-close ml-auto flex shrink-0 items-center justify-center rounded-lg p-2 text-gray-200 transition-colors hover:bg-blue-deep-solid hover:text-white focus-visible:outline-2 focus-visible:outline-white md:hidden">
            <iconify-icon icon="lineicons:xmark" width="24" height="24"></iconify-icon>
        </button>

        <!-- toggle collapse (tablet/desktop only, mobile uses drawer) -->
        <button type="button" @click="isSidebarCollapsed = !isSidebarCollapsed"
            :aria-expanded="(!isSidebarCollapsed).toString()"
            :aria-label="isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :title="isSidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'" aria-controls="app-sidebar"
            class="sidebar-toggle ml-auto mr-2 hidden shrink-0 items-center justify-center rounded-lg p-2 text-gray-200 transition-colors hover:bg-blue-deep-solid hover:text-white focus-visible:outline-2 focus-visible:outline-white md:flex">
            <iconify-icon :icon="isSidebarCollapsed ? 'lucide:panel-left-open' : 'lucide:panel-left-close'"
                width="24" height="24"></iconify-icon>
        </button>
    </div>

    <hr class="mt-5 text-white">

    @if ($pencarian)
    <!-- cari menu -->
    <div class="sidebar-search relative mx-2 mt-4 shrink-0" title="Cari menu" @click="$refs.cariMenu.focus()">
        <iconify-icon icon="mdi:magnify" width="22" height="22"
            class="sidebar-search-icon pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-300"></iconify-icon>

        <input type="text" x-ref="cariMenu" x-model="cariMenu" @focus="bukaPencarian()"
            @keydown.enter.prevent="cariMenu.trim() && $refs.hasil.querySelector('a')?.click()"
            @keydown.escape="if (cariMenu) { cariMenu = ''; $event.stopPropagation() }"
            placeholder="Cari menu..." aria-label="Cari menu" autocomplete="off" enterkeyhint="go"
            class="w-full rounded-xl border border-white/15 bg-white/10 py-2.5 pl-11 pr-10 text-sm text-white placeholder:text-gray-300 focus:border-white/50 focus:outline-none focus:ring-2 focus:ring-white/20">

        <button type="button" x-show="cariMenu" @click="cariMenu = ''" aria-label="Hapus pencarian"
            style="display: none;"
            class="absolute right-2 top-1/2 flex -translate-y-1/2 items-center justify-center rounded-lg p-1 text-gray-300 hover:text-white focus-visible:outline-2 focus-visible:outline-white">
            <iconify-icon icon="lineicons:xmark" width="18" height="18"></iconify-icon>
        </button>
    </div>

    <!-- hasil pencarian menu -->
    <ul x-ref="hasil" x-show="cariMenu.trim()" style="display: none;"
        class="mt-4 flex-1 space-y-1 overflow-y-auto pb-40 scroll-thin md:pb-20">
        <template x-for="menu in hasilMenu" :key="menu.href">
            <li>
                <a :href="menu.href" wire:navigate :aria-current="menu.aktif ? 'page' : null"
                    :class="menu.aktif ? 'bg-blue-deep-solid text-white' : 'text-gray-200'"
                    class="mx-2 flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-blue-deep-solid focus-visible:outline-2 focus-visible:outline-white">
                    {{-- noobserver: tanpa ini ikon bisa kosong saat urutan hasil berubah --}}
                    <iconify-icon noobserver :icon="menu.ikon" width="24" height="24" class="shrink-0"></iconify-icon>
                    <span class="min-w-0">
                        <span class="block truncate font-semibold capitalize" x-text="menu.nama"></span>
                        <span class="block truncate text-xs capitalize text-gray-300" x-show="menu.grup" x-text="menu.grup"></span>
                    </span>
                </a>
            </li>
        </template>
        <li x-show="! hasilMenu.length" role="status" class="px-5 py-3 text-sm text-gray-300">
            Menu tidak ditemukan.
        </li>
    </ul>
    @endif

    <!-- menu: wire:navigate merender ulang sidebar, jadi posisi scroll terakhir
         dipulihkan lalu digeser seperlunya supaya menu aktif terlihat. Microtask:
         setelah submenu terbuka, tetapi sebelum layar digambar (tanpa kedipan). -->
    <ul x-show="! cariMenu.trim()" x-data="{
            restoreScroll() {
                this.$el.scrollTop = Number(sessionStorage.getItem('sidebar-scroll')) || 0

                const active = this.$el.querySelector('[aria-current=page]')
                if (! active?.offsetParent) return

                const menu = this.$el.getBoundingClientRect()
                const item = active.getBoundingClientRect()
                // Footer sidebar menutupi bagian bawah daftar menu.
                const bottom = Math.min(menu.bottom, this.$el.parentElement.querySelector('.sidebar-footer').getBoundingClientRect().top)

                if (item.top < menu.top) this.$el.scrollTop -= menu.top - item.top + 8
                else if (item.bottom > bottom) this.$el.scrollTop += item.bottom - bottom + 8
            }
        }"
        x-init="queueMicrotask(() => restoreScroll())"
        @scroll.passive="sessionStorage.setItem('sidebar-scroll', $el.scrollTop)"
        class="mt-5 md:pb-20 pb-40 flex-1 overflow-y-auto pr-0 md:pr-2 scroll-thin space-y-2">
        {{ $slot }}
    </ul>

    <!-- footer -->
    <div class="sidebar-footer absolute bottom-0 inset-x-0 bg-[#03152E] shrink-0 border-t border-white/10 py-2">
        {{ $footer ?? '' }}

        <p class="sidebar-footer-text mt-4 text-center text-[8px] uppercase text-white">
            {{ $siteCopyright }}
        </p>
    </div>
</aside>
