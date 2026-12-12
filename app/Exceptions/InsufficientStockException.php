<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly int $requested,
        public readonly int $available
    ) {
        parent::__construct(
            "Stock insuffisant. Quantité demandée : {$requested}. Quantité disponible : {$available}."
        );
    }
}
