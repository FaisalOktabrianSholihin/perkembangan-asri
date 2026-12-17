<?php

namespace App\Enums;

enum ModuleStatus: string
{
    case Used = 'Sering Digunakan';
    case RarelyUsed = 'Jarang Digunakan';
    case Unused = 'Tidak Digunakan';
    case NeedsUpdate = 'Butuh Update';
    case Inactive = 'Dinonaktifkan';

    /** Nilai lama sebelum "Digunakan" dipecah menjadi Sering / Jarang (masih ada di riwayat). */
    public const LEGACY_USED = 'Digunakan';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }

    /**
     * Sering & Jarang Digunakan sama-sama dihitung sebagai "digunakan".
     */
    public static function isUsed(?string $status): bool
    {
        return in_array($status, [self::Used->value, self::RarelyUsed->value, self::LEGACY_USED], true);
    }

    /**
     * Modul dinonaktifkan tidak ikut dihitung dalam total / persentase.
     */
    public static function isCounted(?string $status): bool
    {
        return in_array($status, [self::Used->value, self::RarelyUsed->value, self::Unused->value, self::NeedsUpdate->value, self::LEGACY_USED], true);
    }

    /**
     * Kelas warna singkat yang dipakai di tampilan.
     */
    public static function cssClass(?string $status): string
    {
        return match ($status) {
            self::Used->value, self::LEGACY_USED => 'ok',
            self::RarelyUsed->value => 'rare',
            self::NeedsUpdate->value => 'up',
            self::Inactive->value => 'off',
            'Baru' => 'new',
            'Dihapus' => 'del',
            default => 'no',
        };
    }
}
