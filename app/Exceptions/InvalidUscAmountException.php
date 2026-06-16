<?php

namespace App\Exceptions;

class InvalidUscAmountException extends AurumException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 'Invalid amount specified');
    }
}
