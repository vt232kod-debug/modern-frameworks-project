<?php

namespace App\Exception;

class DuplicateActiveLoanException extends ConflictException
{
    public function __construct(string $message = 'You already have an active loan of this book.')
    {
        parent::__construct($message);
    }
}
