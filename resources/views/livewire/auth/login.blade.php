@php
    $siteSettings = $siteSettings ?? [];
    $siteLogo = \App\Models\Setting::resolveAssetUrl($siteSettings['logo'] ?? null, asset('assets/img/logo_smkn_2.png'));
    $siteLoginImage = \App\Models\Setting::resolveAssetUrl($siteSettings['login_image'] ?? null, asset('assets/img/skenda-profil.jpeg'));
    $siteName = $siteSettings['nama_website'] ?? 'ICT Absensi';
    $siteCopyright = $siteSettings['copyright'] ?? 'SMKN 2 Banjarmasin © 2026';
@endphp
<div class="relative h-dvh overflow-hidden bg-gradient-to-br from-blue-deep via-blue-main to-blue-light">

    <!-- background ornaments -->
    <div class="absolute -top-24 -right-24 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
    <div class="absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-cyan-300/20 blur-3xl"></div>
    <div class="absolute left-1/2 top-1/2 h-80 w-80 -translate-x-1/2 -translate-y-1/2 rounded-full bg-blue-950/20 blur-3xl"></div>

    <!-- Body halaman auth tidak bisa discroll, jadi area ini yang discroll di layar pendek. -->
    <div class="scroll-hidden relative z-10 h-full overflow-y-auto p-4">
    <div class="flex min-h-full items-center justify-center">

        <!-- CARD -->
        <div
            class="w-full max-w-5xl overflow-hidden rounded-[2rem] border border-white/20 bg-white/95 shadow-2xl backdrop-blur">

            <div class="grid grid-cols-1 lg:grid-cols-2">

                <!-- FORM SECTION -->
                <div class="flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-14">

                    <!-- logo & title -->
                    <div class="mb-10 text-center">

                        <div
                            class="mx-auto mb-5 flex h-20 w-20 items-center justify-center">

                            <img
                                src="{{ $siteLogo }}"
                                class="w-20"
                                alt="Logo SMKN 2 Banjarmasin">

                        </div>

                        <h1 class="text-3xl font-bold capitalize text-blue-deep font-heading">
                            Selamat Datang
                        </h1>

                        <p class="mt-2 text-sm text-gray-500">
                            Masuk ke sistem {{ $siteName }} SMKN 2 Banjarmasin
                        </p>

                    </div>

                    @if (session('pesan'))
                        <p role="status" class="mb-5 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            {{ session('pesan') }}
                        </p>
                    @endif

                    <!-- form -->
                    <form
                        wire:submit.prevent="login"
                        class="space-y-5">

                        @csrf

                        <!-- email (staf), NUPTK/NIP (guru), atau NIPD (murid) -->
                        <div>

                            <label for="identitas" class="mb-2 block text-sm font-semibold text-gray-700">
                                Email, NUPTK/NIP, atau NIPD
                            </label>

                            <div class="relative">

                                <input
                                    id="identitas"
                                    type="text"
                                    wire:model="identitas"
                                    autocomplete="username"
                                    autocapitalize="none"
                                    placeholder="Masukkan salah satu"
                                    class="w-full rounded-2xl border border-gray-300 bg-gray-50 px-4 py-3 pr-12 text-sm transition placeholder:text-gray-400 hover:border-blue-main focus:border-blue-main focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">

                                <div
                                    class="absolute inset-y-0 right-4 flex items-center text-gray-400">

                                    <iconify-icon
                                        icon="lineicons:user-4"
                                        width="22"
                                        height="22">
                                    </iconify-icon>

                                </div>

                            </div>

                            @error('identitas')
                                <p class="mt-2 text-sm text-rose-500">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                        <!-- password -->
                        <div x-data="{ showPassword: false }">

                            <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">
                                Password
                            </label>

                            <div class="relative">

                                <input
                                    id="password"
                                    wire:model="password"
                                    type="password"
                                    autocomplete="current-password"
                                    :type="showPassword ? 'text' : 'password'"
                                    placeholder="Masukkan password"
                                    class="w-full rounded-2xl border border-gray-300 bg-gray-50 px-4 py-3 pr-12 text-sm transition placeholder:text-gray-400 hover:border-blue-main focus:border-blue-main focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">

                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-4 flex items-center text-gray-400 transition hover:text-blue-main">

                                    <iconify-icon
                                        :icon="showPassword ? 'ri:eye-fill' : 'iconoir:eye-closed'"
                                        width="22"
                                        height="22">
                                    </iconify-icon>

                                </button>

                            </div>

                            @error('password')
                                <p class="mt-2 text-sm text-rose-500">
                                    {{ $message }}
                                </p>
                            @enderror

                            <p class="mt-2 text-xs text-gray-500">
                                Guru dan murid: password awal adalah tanggal lahir, contoh 20090117.
                            </p>

                        </div>

                        <!-- remember me: hanya untuk staf, disembunyikan saat yang diketik NIPD
                             (NIPD pendek; NUPTK 16 digit dan NIP 18 digit) -->
                        <div class="flex items-center justify-end"
                            x-data
                            :class="{ 'invisible': $wire.identitas && ! $wire.identitas.includes('@') && $wire.identitas.trim().length < 16 }">

                            <label class="group flex cursor-pointer items-center gap-3 select-none">

                                <span
                                    class="text-sm font-medium text-gray-600 transition-colors group-hover:text-gray-800">
                                    Ingat saya
                                </span>

                                <input
                                    type="checkbox"
                                    wire:model="remember"
                                    class="peer sr-only">

                                <span
                                    class="flex h-5 w-5 items-center justify-center rounded-md border-2 border-gray-300 bg-white text-transparent transition-all duration-200 group-hover:border-blue-main peer-checked:border-blue-main peer-checked:bg-blue-main peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100">

                                    <iconify-icon
                                        icon="solar:check-read-bold"
                                        width="14"
                                        height="14">
                                    </iconify-icon>

                                </span>

                            </label>

                        </div>
                        
                        <!-- submit -->
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="login"
                            class="group flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-blue-main to-blue-deep px-5 py-3 font-semibold text-white shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl active:scale-95 disabled:cursor-not-allowed disabled:opacity-70">

                            <iconify-icon
                                wire:loading.remove
                                wire:target="login"
                                icon="solar:login-2-bold"
                                width="20"
                                height="20"
                                class="transition group-hover:translate-x-0.5">
                            </iconify-icon>

                            <iconify-icon
                                wire:loading
                                wire:target="login"
                                icon="line-md:loading-twotone-loop"
                                width="20"
                                height="20">
                            </iconify-icon>

                            <span
                                wire:loading.remove
                                wire:target="login">
                                Masuk
                            </span>

                            <span
                                wire:loading
                                wire:target="login">
                                Memproses...
                            </span>

                        </button>

                    </form>

                    <!-- footer -->
                    <div class="mt-8 text-center">

                        <p class="text-xs text-gray-400">
                            {{ $siteCopyright }}. All rights reserved.
                        </p>

                    </div>

                </div>

                <!-- IMAGE SECTION -->
                <div class="relative hidden min-h-[560px] overflow-hidden lg:block">

                    <img
                        src="{{ $siteLoginImage }}"
                        alt="SMKN 2 Banjarmasin"
                        class="h-full w-full object-cover">

                    <!-- overlay -->
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-blue-deep via-blue-deep/50 to-transparent">
                    </div>

                    <!-- content -->
                    <div class="absolute bottom-0 left-0 right-0 p-8 text-white">

                        <div
                            class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold backdrop-blur">

                            <iconify-icon
                                icon="solar:shield-check-bold"
                                width="18"
                                height="18">
                            </iconify-icon>

                            Sistem Absensi Digital

                        </div>

                        <h2 class="text-3xl font-bold leading-tight">
                            {{ $siteName }}
                            <br>
                            SMKN 2 Banjarmasin
                        </h2>

                        <p class="mt-3 max-w-md text-sm leading-relaxed text-blue-100">
                            Absensi murid dan guru yang lebih cepat, rapi, dan terintegrasi.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

</div>
