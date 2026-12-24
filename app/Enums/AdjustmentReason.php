<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case Damage = 'DAMAGE';
    case ExpiredWriteoff = 'EXPIRED_WRITEOFF';
    case Lost = 'LOST';
    case Other = 'OTHER';

    public function label(): string
    {
        return $this === self::ExpiredWriteoff ? 'Expired write-off' : ucfirst(strtolower($this->value));
    }
}
