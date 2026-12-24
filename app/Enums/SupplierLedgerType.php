<?php

namespace App\Enums;

enum SupplierLedgerType: string
{
    case Opening = 'OPENING';
    case Purchase = 'PURCHASE';
    case Payment = 'PAYMENT';
    case PurchaseReturn = 'PURCHASE_RETURN';
    case Adjustment = 'ADJUSTMENT';
}
