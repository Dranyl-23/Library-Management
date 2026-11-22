<?php

namespace App\Enums;

enum FineReason: string
{
    case Overdue = 'overdue';
    case Damaged = 'damaged';
    case Lost = 'lost';
}
