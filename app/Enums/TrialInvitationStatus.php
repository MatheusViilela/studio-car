<?php

namespace App\Enums;

/**
 * Derived from the invitation dates, never stored.
 */
enum TrialInvitationStatus: string
{
    case Pending = 'pending';
    case Used = 'used';
    case Expired = 'expired';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando cadastro',
            self::Used => 'Usado',
            self::Expired => 'Expirado',
            self::Revoked => 'Revogado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'blue',
            self::Used => 'green',
            self::Expired, self::Revoked => 'zinc',
        };
    }
}
