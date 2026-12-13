<?php

namespace App\Controller\Auth;

use App\Dto\Auth\RegisterDto;
use App\Service\Auth\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class AuthController extends AbstractController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    #[Route('/register', name: 'api_register', methods: ['POST'])]
    public function register(#[MapRequestPayload] RegisterDto $dto): JsonResponse
    {
        $user = $this->authService->register($dto);

        return $this->json($user, Response::HTTP_CREATED, [], ['groups' => ['user:read']]);
    }

    /**
     * Handled by the json_login authenticator of the "login" firewall,
     * which returns a JWT on success. This body is never executed.
     */
    #[Route('/login', name: 'api_login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        throw new \LogicException('This code should not be reached: json_login intercepts the request.');
    }
}
