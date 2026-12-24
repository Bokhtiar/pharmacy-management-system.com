<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Pharmacist = 'pharmacist';
    case Cashier = 'cashier';
}
