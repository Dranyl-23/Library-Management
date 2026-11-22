<?php

namespace App\Enums;

enum CopyCondition: string
{
    case New = 'new';
    case Good = 'good';
    case Fair = 'fair';
    case Damaged = 'damaged';
    case Lost = 'lost';
}
