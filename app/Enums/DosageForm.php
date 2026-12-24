<?php

namespace App\Enums;

enum DosageForm: string
{
    case Tablet = 'TABLET';
    case Capsule = 'CAPSULE';
    case Syrup = 'SYRUP';
    case Injection = 'INJECTION';
    case Cream = 'CREAM';
    case Ointment = 'OINTMENT';
    case Drops = 'DROPS';
    case Inhaler = 'INHALER';
    case Suppository = 'SUPPOSITORY';
    case Powder = 'POWDER';
    case Other = 'OTHER';
}
