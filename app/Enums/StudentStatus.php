<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Lulus = 'lulus';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Tidak Aktif',
            self::Lulus => 'Lulus',
        };
    }
}
