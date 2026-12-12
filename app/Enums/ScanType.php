<?php

namespace App\Enums;

enum ScanType: string
{
    case Dispatch = 'dispatch';
    case Return = 'return';
}
