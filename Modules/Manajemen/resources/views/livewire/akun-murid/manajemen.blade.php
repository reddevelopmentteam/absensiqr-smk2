<div class="space-y-6">

    <!-- HEADER -->
    <div class="rounded-3xl bg-gradient-to-r from-blue-main via-blue-deep to-[#07162f] p-6 shadow-lg">
        <h1 class="text-3xl font-bold text-white">Akun Murid</h1>
        <p class="mt-1 text-sm text-blue-100">
            Murid masuk dengan NIPD. Password awalnya tanggal lahir.
        </p>
    </div>

    <!-- FILTER -->
    <div class="rounded-3xl border border-gray-200 bg-white p-5 shadow-sm">

        <!-- top -->
        <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div>
                <h2 class="text-lg font-bold text-gray-800">
                    Filter Data
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Filter berdasarkan tingkat, jurusan, kelas, dan status akun.
                </p>
            </div>

            <!-- search -->
            <div class="relative w-full lg:w-80">

                <input type="search" name="search" wire:model.live.debounce.500ms="search"
                    placeholder="Cari nama atau NIPD..." aria-label="Cari nama atau NIPD"
                    class="w-full rounded-2xl border border-gray-300 bg-gray-50 py-3 pl-4 pr-12 text-sm transition placeholder:text-gray-400 hover:border-blue-main focus:border-blue-main focus:outline-none focus:ring-4 focus:ring-blue-100" />

                <div class="absolute inset-y-0 right-4 flex items-center text-gray-400">
                    <iconify-icon icon="mdi:account-search-outline" width="22" height="22">
                    </iconify-icon>
                </div>

            </div>

        </div>

        <!-- dropdown -->
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">

            <!-- tingkat -->
            <livewire:components.searchable-select wire:model.live="filterTingkat" label="Tingkat"
                placeholder="Cari tingkat..." :options="$listTingkat" value-key="id" label-key="nama"
                all-label="Semua Tingkat" not-found-text="Tingkat tidak ditemukan." input-size="md" width="full"
                icon="mdi:magnify" icon-size="22" icon-position="right" icon-offset="4" icon-class="text-gray-500"
                dropdown-height="md" input-class="bg-white" dropdown-class="shadow-2xl" option-class="font-medium"
                check-icon="mdi:check" check-icon-size="20" check-icon-class="text-black-500" />

            <!-- jurusan -->
            <livewire:components.searchable-select wire:model.live="filterJurusan" label="Jurusan"
                placeholder="Cari jurusan..." :options="$listJurusan" value-key="id" label-key="nama"
                all-label="Semua Jurusan" not-found-text="Jurusan tidak ditemukan." input-size="md" width="full"
                icon="mdi:magnify" icon-size="22" icon-position="right" icon-offset="4" icon-class="text-gray-500"
                dropdown-height="md" input-class="bg-white" dropdown-class="shadow-2xl" option-class="font-medium"
                check-icon="mdi:check" check-icon-size="20" check-icon-class="text-black-500" />

            <!-- kelas -->
            <livewire:components.searchable-select wire:model.live="filterIndeks" label="Kelas"
                placeholder="Cari kelas..." :options="$listIndeks" value-key="id" label-key="nama"
                all-label="Semua Kelas" not-found-text="Kelas tidak ditemukan." input-size="md" width="full"
                icon="mdi:magnify" icon-size="22" icon-position="right" icon-offset="4" icon-class="text-gray-500"
                dropdown-height="md" input-class="bg-white" dropdown-class="shadow-2xl" option-class="font-medium"
                check-icon="mdi:check" check-icon-size="20" check-icon-class="text-black-500" />

            <!-- status akun -->
            <livewire:components.searchable-select wire:model.live="filterStatus" label="Status Akun"
                placeholder="Cari status akun..." :options="$listStatus" value-key="id" label-key="nama"
                all-label="Semua Status" not-found-text="Status tidak ditemukan." input-size="md" width="full"
                icon="mdi:magnify" icon-size="22" icon-position="right" icon-offset="4" icon-class="text-gray-500"
                dropdown-height="md" input-class="bg-white" dropdown-class="shadow-2xl" option-class="font-medium"
                check-icon="mdi:check" check-icon-size="20" check-icon-class="text-black-500" />

        </div>

    </div>

    <!-- TABLE -->
    <div class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto" wire:loading.class="opacity-60">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-100 text-left text-gray-700">
                    <tr>
                        <th class="px-5 py-4 font-semibold">Murid</th>
                        <th class="px-5 py-4 font-semibold">NIPD</th>
                        <th class="px-5 py-4 font-semibold">Password</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                        <th class="px-5 py-4 font-semibold">Login terakhir</th>
                        <th class="px-5 py-4 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($listMurid as $murid)
                        @php
                            $dihapus = $murid->akun?->trashed() ?? false;
                            $aktif = $murid->akun?->is_active ?? true;
                            $passwordKhusus = filled($murid->akun?->password);
                        @endphp
                        <tr wire:key="akun-{{ $murid->id }}" class="border-t border-gray-100 hover:bg-gray-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold capitalize text-gray-800">{{ $murid->nama }}</p>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $murid->rombel?->nama_lengkap ?: 'Belum ada kelas' }}</p>
                            </td>
                            <td class="px-5 py-4 tabular-nums">{{ $murid->nipd }}</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($dihapus)
                                    <span class="text-gray-500">-</span>
                                @elseif ($passwordKhusus)
                                    <span class="text-gray-600">Sudah diganti</span>
                                @else
                                    <span class="tabular-nums">{{ $akunMurid->passwordBawaan($murid) }}</span>
                                    <span class="block text-xs text-gray-500">Tanggal lahir</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($dihapus)
                                    <span class="rounded-full bg-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">Dihapus</span>
                                @else
                                    <span class="{{ $aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }} rounded-full px-3 py-1 text-xs font-semibold">
                                        {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                {{ $murid->akun?->login_terakhir_at?->locale('id')->translatedFormat('j M Y, H:i') ?? ($dihapus ? '-' : 'Belum pernah') }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-center gap-2">

                                    @if ($dihapus)
                                        {{-- buat akun lagi --}}
                                        <button type="button" wire:click="buatAkun({{ $murid->id }})"
                                            title="Buat akun lagi" aria-label="Buat akun lagi {{ $murid->nama }}"
                                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-500 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-600">

                                            <iconify-icon icon="lineicons:plus" width="20" height="20">
                                            </iconify-icon>

                                        </button>
                                    @else
                                        {{-- ganti password --}}
                                        <button type="button" wire:click="$dispatch('buka-ganti-password-murid', { id: {{ $murid->id }} })"
                                            title="Ganti password" aria-label="Ganti password {{ $murid->nama }}"
                                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-amber-400 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-amber-500">

                                            <iconify-icon icon="lineicons:key-1" width="20" height="20">
                                            </iconify-icon>

                                        </button>

                                        {{-- reset password --}}
                                        <button type="button" wire:click="resetPassword({{ $murid->id }})"
                                            wire:confirm="Kembalikan password murid ini ke tanggal lahir?"
                                            title="Reset password ke tanggal lahir" aria-label="Reset password ke tanggal lahir {{ $murid->nama }}"
                                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-blue-main text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-blue-deep">

                                            <iconify-icon icon="lineicons:refresh-circle-1-clockwise" width="20" height="20">
                                            </iconify-icon>

                                        </button>

                                        {{-- status akun --}}
                                        @if ($aktif)
                                            <button type="button" wire:click="aturStatus({{ $murid->id }}, false)"
                                                wire:confirm="Nonaktifkan akun ini? Murid tidak bisa masuk sampai diaktifkan lagi."
                                                title="Nonaktifkan akun" aria-label="Nonaktifkan akun {{ $murid->nama }}"
                                                class="flex h-10 w-10 items-center justify-center rounded-2xl bg-gray-500 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-gray-600">

                                                <iconify-icon icon="lineicons:locked-2" width="20" height="20">
                                                </iconify-icon>

                                            </button>
                                        @else
                                            <button type="button" wire:click="aturStatus({{ $murid->id }}, true)"
                                                title="Aktifkan akun" aria-label="Aktifkan akun {{ $murid->nama }}"
                                                class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-500 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-600">

                                                <iconify-icon icon="lineicons:unlocked-2" width="20" height="20">
                                                </iconify-icon>

                                            </button>
                                        @endif

                                        {{-- hapus akun --}}
                                        <button type="button" wire:click="$dispatch('buka-hapus-akun-murid', { id: {{ $murid->id }} })"
                                            title="Hapus akun" aria-label="Hapus akun {{ $murid->nama }}"
                                            class="flex h-10 w-10 items-center justify-center rounded-2xl bg-rose-500 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-rose-600">

                                            <iconify-icon icon="lineicons:trash-3" width="20" height="20">
                                            </iconify-icon>

                                        </button>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state icon="mdi:account-key-outline" title="Murid tidak ditemukan"
                            description="Coba ubah pencarian atau filter." :colspan="6"></x-empty-state>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-200 bg-gray-50 px-6 py-4">
            <p class="text-sm text-gray-600">Total {{ $listMurid->total() }} murid</p>
            {{ $listMurid->links('livewire.components.pagination') }}
        </div>
    </div>

    <livewire:manajemen.akun-murid.components.modal.ganti-password />
    <livewire:manajemen.akun-murid.components.modal.hapus />
</div>
