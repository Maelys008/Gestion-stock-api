<?php

namespace App\Enum;

enum StockOperationType: string
{
    case SUPPLY = 'supply';
    case SALE = 'sale';
    case TRANSFER = 'transfer';

}
