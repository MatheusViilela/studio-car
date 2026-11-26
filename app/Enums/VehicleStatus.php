<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Draft = 'draft';
    case Processing = 'processing';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Processing => 'Processando',
            self::Ready => 'Pronto',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'zinc',
            self::Processing => 'amber',
            self::Ready => 'green',
        };
    }
}
