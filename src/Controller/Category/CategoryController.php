<?php

namespace App\Controller\Category;

use App\Dto\Category\CategoryDto;
use App\Entity\User\User;
use App\Service\Category\CategoryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    private const GROUPS = ['groups' => ['category:read']];

    public function __construct(private readonly CategoryService $categoryService)
    {
    }

    #[Route('', name: 'api_categories_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return $this->json($this->categoryService->list(), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_categories_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        return $this->json($this->categoryService->get($id), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('', name: 'api_categories_create', methods: ['POST'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] CategoryDto $dto): JsonResponse
    {
        return $this->json($this->categoryService->create($dto), Response::HTTP_CREATED, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_categories_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function update(int $id, #[MapRequestPayload] CategoryDto $dto): JsonResponse
    {
        return $this->json($this->categoryService->update($id, $dto), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_categories_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function delete(int $id): JsonResponse
    {
        $this->categoryService->delete($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
