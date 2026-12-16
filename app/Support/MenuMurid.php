<?php

namespace App\Support;

/** Menu halaman murid, dipakai sidebar (desktop) dan navigasi bawah (HP). */
class MenuMurid
{
    /** @return array<int, array{route: string, label: string, ikon: array{active: string, inactive: string}}> */
    public static function daftar(): array
    {
        return [
            ['route' => 'murid.beranda', 'label' => 'Beranda', 'ikon' => ['active' => 'mdi:home-variant', 'inactive' => 'mdi:home-variant-outline']],
            ['route' => 'murid.kalender', 'label' => 'Kalender', 'ikon' => ['active' => 'mdi:calendar-month', 'inactive' => 'mdi:calendar-month-outline']],
            ['route' => 'murid.riwayat', 'label' => 'Riwayat', 'ikon' => ['active' => 'mdi:clipboard-text-clock', 'inactive' => 'mdi:clipboard-text-clock-outline']],
            ['route' => 'murid.profil', 'label' => 'Profil', 'ikon' => ['active' => 'mdi:account-circle', 'inactive' => 'mdi:account-circle-outline']],
        ];
    }
}
