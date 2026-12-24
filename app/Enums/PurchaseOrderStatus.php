<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Draft = 'DRAFT';
    case Sent = 'SENT';
    case Partial = 'PARTIAL';
    case Received = 'RECEIVED';
    case Cancelled = 'CANCELLED';
}
