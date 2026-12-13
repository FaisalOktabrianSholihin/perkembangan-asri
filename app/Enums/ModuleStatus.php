<?php

namespace App\Enums;

enum ModuleStatus: string
{
    case Used = 'Digunakan';
    case Unused = 'Tidak Digunakan';
    case NeedsUpdate = 'Butuh Update';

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
}
