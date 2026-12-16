@php
    $alamat = collect([
        $murid->alamat,
        $murid->rt ? 'RT '.$murid->rt : null,
        $murid->rw ? 'RW '.$murid->rw : null,
        $murid->kelurahan,
        $murid->kecamatan,
        $murid->kode_pos,
    ])->filter()->implode(', ');

    $bagian = [
        'Data diri' => [
            ['mdi:card-account-details-outline', 'NIPD', $murid->nipd],
            ['mdi:identifier', 'NISN', $murid->nisn],
            ['mdi:gender-male-female', 'Jenis kelamin', ['L' => 'Laki-laki', 'P' => 'Perempuan'][$murid->jk] ?? $murid->jk],
            ['mdi:cake-variant-outline', 'Tempat, tanggal lahir', collect([$murid->tempat_lahir, $murid->tanggal_lahir?->locale('id')->translatedFormat('j F Y')])->filter()->implode(', ')],
            ['mdi:hands-pray', 'Agama', $murid->agama],
        ],
        'Kontak' => [
            ['mdi:phone-outline', 'Nomor HP', $murid->hp],
            ['mdi:email-outline', 'Email', $murid->email],
            ['mdi:map-marker-outline', 'Alamat', $alamat],
        ],
        'Orang tua dan wali' => [
            ['mdi:account-outline', 'Ayah', $murid->nama_ayah],
            ['mdi:account-outline', 'Ibu', $murid->nama_ibu],
            ['mdi:account-supervisor-outline', 'Wali', $murid->nama_wali],
        ],
    ];

    $isian = [
        'passwordLama' => ['Password lama', 'current-password', 'Password awal: tanggal lahir, contoh 20090117'],
        'passwordBaru' => ['Password baru', 'new-password', 'Minimal 8 karakter'],
        'passwordBaru_confirmation' => ['Ulangi password baru', 'new-password', ''],
    ];
@endphp
<div class="grid items-start gap-4 sm:gap-5 lg:grid-cols-12">

    <!-- KARTU PROFIL: di HP menyatu dengan bar atas -->
    <section class="bg-gradient-to-b from-blue-deep to-blue-deep-solid p-6 text-center text-white max-md:-mx-4 max-md:-mt-4 max-md:rounded-b-[2rem] max-md:pt-3 md:rounded-3xl md:shadow-lg lg:col-span-4">
        <x-murid-avatar :murid="$murid" class="mx-auto h-24 w-24 rounded-full border-4 border-white/20 bg-white/20 text-4xl font-bold lg:h-32 lg:w-32" />
        <h2 class="mt-4 break-words text-xl font-bold capitalize leading-snug lg:text-2xl">{{ $murid->nama }}</h2>
        <p class="mt-1 text-sm text-blue-50">{{ $murid->rombel?->nama_lengkap ?: 'Belum ada kelas' }}</p>
    </section>

    <div class="space-y-4 sm:space-y-5 lg:col-span-8">
        @foreach ($bagian as $judul => $baris)
            <section class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
                <h3 class="px-5 pb-2 pt-5 text-lg font-bold text-gray-800 sm:px-6">{{ $judul }}</h3>
                <dl class="divide-y divide-gray-100 pb-2">
                    @foreach ($baris as [$ikon, $nama, $nilai])
                        <div class="flex items-center gap-4 px-5 py-3 sm:px-6">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-blue-deep-solid" aria-hidden="true">
                                <iconify-icon icon="{{ $ikon }}" width="22" height="22"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs text-gray-600">{{ $nama }}</dt>
                                <dd class="break-words font-medium text-gray-800">{{ $nilai ?: 'Belum diisi' }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach

        <p class="px-1 text-sm text-gray-600">Ada data yang salah? Hubungi admin sekolah untuk memperbaikinya.</p>

        <!-- GANTI PASSWORD -->
        <section aria-labelledby="judul-password" class="rounded-3xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 id="judul-password" class="text-lg font-bold text-gray-800">Ganti password</h3>
            <p class="mt-1 text-sm text-gray-600">Setelah diganti, perangkat lain yang masih masuk harus login ulang.</p>

            <form wire:submit="gantiPassword" x-data="{ lihat: false }" class="mt-5 space-y-4">
                <input type="text" autocomplete="username" value="{{ $murid->nipd }}" hidden readonly>
                @foreach ($isian as $nama => [$label, $autocomplete, $petunjuk])
                    <div>
                        <label for="{{ $nama }}" class="mb-1.5 block text-sm font-semibold text-gray-700">{{ $label }}</label>
                        <input id="{{ $nama }}" type="password" :type="lihat ? 'text' : 'password'" wire:model="{{ $nama }}" autocomplete="{{ $autocomplete }}"
                            @error($nama) aria-invalid="true" @enderror aria-describedby="{{ $nama }}-ket"
                            class="h-12 w-full rounded-2xl border border-gray-300 bg-gray-50 px-4 text-base transition hover:border-blue-main focus:border-blue-main focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <p id="{{ $nama }}-ket" class="mt-1.5 text-sm empty:hidden @error($nama) text-rose-700 @else text-gray-600 @enderror">@error($nama){{ $message }}@else{{ $petunjuk }}@enderror</p>
                    </div>
                @endforeach

                <label class="flex min-h-12 w-fit cursor-pointer items-center gap-3 text-sm text-gray-700">
                    <input type="checkbox" x-model="lihat" class="h-5 w-5 accent-blue-deep-solid">
                    Tampilkan password
                </label>

                <button type="submit" wire:loading.attr="disabled" wire:target="gantiPassword"
                    class="h-12 w-full rounded-2xl bg-blue-deep px-6 font-semibold text-white transition hover:bg-blue-deep-solid focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-deep-solid active:scale-[0.98] disabled:opacity-60 motion-reduce:active:scale-100 sm:w-auto">
                    Simpan password
                </button>
            </form>
        </section>

        <!-- KELUAR (di desktop ada di sidebar) -->
        <form method="POST" action="{{ route('murid.keluar') }}" class="md:hidden">
            @csrf
            <button type="submit"
                class="flex h-14 w-full items-center justify-center gap-2 rounded-3xl border border-rose-200 bg-white font-semibold text-rose-700 shadow-sm transition active:scale-[0.98] active:bg-rose-50 motion-reduce:active:scale-100">
                <iconify-icon icon="lineicons:exit" width="22" height="22"></iconify-icon>
                Keluar
            </button>
        </form>
    </div>
</div>
