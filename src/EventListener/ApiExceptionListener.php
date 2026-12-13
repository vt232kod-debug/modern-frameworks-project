<?php

namespace App\EventListener;

use App\Exception\ApiException;
use App\Exception\ValidationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Converts every exception into a JSON response.
 *
 * Runs after the security exception listener (priority 1), so a missing token
 * is still answered with 401 by the JWT entry point.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 0)]
final class ApiExceptionListener
{
    public function __construct(
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.debug%')]
        private readonly bool $debug,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $violations = $this->extractViolations($exception);
        if (null !== $violations) {
            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : Response::HTTP_UNPROCESSABLE_ENTITY;
            $event->setResponse($this->createResponse(['errors' => $this->formatViolations($violations)], $status));

            return;
        }

        [$status, $message] = match (true) {
            $exception instanceof ApiException => [$exception->getStatusCode(), $exception->getMessage()],
            $exception instanceof AccessDeniedException => [Response::HTTP_FORBIDDEN, 'Access denied.'],
            $exception instanceof HttpExceptionInterface => [
                $exception->getStatusCode(),
                $exception->getMessage() ?: (Response::$statusTexts[$exception->getStatusCode()] ?? 'Error'),
            ],
            default => [Response::HTTP_INTERNAL_SERVER_ERROR, 'Internal server error.'],
        };

        if (Response::HTTP_INTERNAL_SERVER_ERROR === $status) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
            if ($this->debug) {
                $message = $exception->getMessage();
            }
        }

        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
        $event->setResponse($this->createResponse(['code' => $status, 'message' => $message], $status, $headers));
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    private function createResponse(array $data, int $status, array $headers = []): JsonResponse
    {
        $response = new JsonResponse($data, $status, $headers);
        $response->setEncodingOptions(\JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return $response;
    }

    private function extractViolations(\Throwable $exception): ?ConstraintViolationListInterface
    {
        if ($exception instanceof ValidationException) {
            return $exception->getViolations();
        }

        // Thrown by #[MapRequestPayload] / #[MapQueryString] when the DTO is invalid.
        $previous = $exception->getPrevious();
        if ($exception instanceof HttpExceptionInterface && $previous instanceof ValidationFailedException) {
            return $previous->getViolations();
        }

        return null;
    }

    /**
     * @return array<string, list<string>>
     */
    private function formatViolations(ConstraintViolationListInterface $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $field = $violation->getPropertyPath() ?: 'global';
            $errors[$field][] = (string) $violation->getMessage();
        }

        return $errors;
    }
}
