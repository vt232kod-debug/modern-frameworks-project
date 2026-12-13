<?php

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;

class ResourceNotFoundException extends ApiException
{
    public static function forEntity(string $entityName, int $id): self
    {
        return new self(sprintf('%s with id %d not found.', $entityName, $id));
    }

    public function getStatusCode(): int
    {
        return Response::HTTP_NOT_FOUND;
    }
}
