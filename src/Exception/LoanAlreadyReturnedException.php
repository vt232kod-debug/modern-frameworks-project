<?php

namespace App\Exception;

class LoanAlreadyReturnedException extends ConflictException
{
    public function __construct(string $message = 'This loan has already been returned.')
    {
        parent::__construct($message);
    }
}
