<?php

namespace App\Exceptions;

use Exception;

class AurumException extends Exception
{
    protected string $userMessage;

    public function __construct(string $message, string $userMessage = null, int $code = 0)
    {
        parent::__construct($message, $code);
        $this->userMessage = $userMessage ?? $message;
    }

    public function userMessage(): string
    {
        return $this->userMessage;
    }
}
