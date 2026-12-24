<?php

namespace App\Enums;

enum CustomerLedgerType: string
{
    case SaleDue = 'SALE_DUE';
    case PaymentReceived = 'PAYMENT_RECEIVED';
    case SaleReturnCredit = 'SALE_RETURN_CREDIT';
    case Adjustment = 'ADJUSTMENT';
}
