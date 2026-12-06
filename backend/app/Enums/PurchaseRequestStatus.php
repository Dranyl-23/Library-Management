<?php

namespace App\Enums;

enum PurchaseRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Ordered = 'ordered';
    case Received = 'received';
    case Rejected = 'rejected';
}
