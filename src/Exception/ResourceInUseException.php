<?php

namespace App\Exception;

class ResourceInUseException extends ConflictException
{
    public function __construct(string $message = 'Resource is in use and cannot be deleted.')
    {
        parent::__construct($message);
    }
}
