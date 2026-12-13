<?php

namespace App\Exception;

/**
 * Base class for domain exceptions that map to a specific HTTP status code.
 */
abstract class ApiException extends \RuntimeException
{
    abstract public function getStatusCode(): int;
}
