<?php

namespace App\Enums;

enum CopyStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case ReservedHold = 'reserved_hold';
    case Maintenance = 'maintenance';
    case Lost = 'lost';
    case Archived = 'archived';
}
