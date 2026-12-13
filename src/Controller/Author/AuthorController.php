<?php

namespace App\Controller\Author;

use App\Dto\Author\AuthorDto;
use App\Entity\User\User;
use App\Service\Author\AuthorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/authors')]
class AuthorController extends AbstractController
{
    private const GROUPS = ['groups' => ['author:read']];

    public function __construct(private readonly AuthorService $authorService)
    {
    }

    #[Route('', name: 'api_authors_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return $this->json($this->authorService->list(), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_authors_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        return $this->json($this->authorService->get($id), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('', name: 'api_authors_create', methods: ['POST'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] AuthorDto $dto): JsonResponse
    {
        return $this->json($this->authorService->create($dto), Response::HTTP_CREATED, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_authors_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function update(int $id, #[MapRequestPayload] AuthorDto $dto): JsonResponse
    {
        return $this->json($this->authorService->update($id, $dto), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_authors_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function delete(int $id): JsonResponse
    {
        $this->authorService->delete($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
