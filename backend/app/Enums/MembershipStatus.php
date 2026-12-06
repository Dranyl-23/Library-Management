<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case Active = 'active';
    case Pending = 'pending';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Rejected = 'rejected';
}
