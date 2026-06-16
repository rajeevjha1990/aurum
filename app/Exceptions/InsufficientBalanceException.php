<?php

namespace App\Exceptions;

class InsufficientBalanceException extends AurumException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 'Insufficient balance');
    }
}
