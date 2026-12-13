<?php

namespace App\Exception;

class LoanLimitExceededException extends ConflictException
{
    public function __construct(string $message = 'You cannot have more than 3 active loans.')
    {
        parent::__construct($message);
    }
}
