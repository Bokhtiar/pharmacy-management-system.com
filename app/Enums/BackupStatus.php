<?php

namespace App\Enums;

enum BackupStatus: string
{
    case Success = 'SUCCESS';
    case Failed = 'FAILED';
}
