<?php

namespace App\Exceptions;

use RuntimeException;

class SellerStoreMismatchException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(
            "Ce vendeur n'appartient pas au magasin concerné."
        );
    }
}
