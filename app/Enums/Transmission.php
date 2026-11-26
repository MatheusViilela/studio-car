<?php

namespace App\Enums;

enum Transmission: string
{
    case Manual = 'manual';
    case Automatic = 'automatic';
    case Automated = 'automated';
    case Cvt = 'cvt';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Automatic => 'Automático',
            self::Automated => 'Automatizado',
            self::Cvt => 'CVT',
        };
    }
}
