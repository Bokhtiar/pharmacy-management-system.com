<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
}
