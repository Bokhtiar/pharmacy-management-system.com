<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Purchase = 'PURCHASE';
    case Sale = 'SALE';
    case SaleReturn = 'SALE_RETURN';
    case PurchaseReturn = 'PURCHASE_RETURN';
    case AdjustmentIn = 'ADJUSTMENT_IN';
    case AdjustmentOut = 'ADJUSTMENT_OUT';
    case ExpiryWriteoff = 'EXPIRY_WRITEOFF';
    case AuditCorrection = 'AUDIT_CORRECTION';
}
