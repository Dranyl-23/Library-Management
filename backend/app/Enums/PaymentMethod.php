<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Online = 'online';
    case BankTransfer = 'bank_transfer';
}
