<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Active = 'ACTIVE';
    case Expired = 'EXPIRED';
    case Blocked = 'BLOCKED';
    case Depleted = 'DEPLETED';
}
