<?php

declare(strict_types=1);

namespace App\Enums;

enum MemberAvailability: string
{
    case AVAILABLE = 'available';
    case SICK = 'sick';
    case UNAVAILABLE = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Siap Bekerja',
            self::SICK => 'Sedang Sakit',
            self::UNAVAILABLE => 'Tidak Bisa Bekerja',
        };
    }

    public function isAvailable(): bool
    {
        return $this === self::AVAILABLE;
    }
}
