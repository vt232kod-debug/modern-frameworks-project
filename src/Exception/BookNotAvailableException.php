<?php

namespace App\Exception;

class BookNotAvailableException extends ConflictException
{
    public function __construct(string $message = 'No available copies of this book.')
    {
        parent::__construct($message);
    }
}
