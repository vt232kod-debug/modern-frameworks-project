<?php

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;

/**
 * Base class for business rule violations (HTTP 409).
 */
abstract class ConflictException extends ApiException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
