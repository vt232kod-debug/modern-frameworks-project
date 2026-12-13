<?php

namespace App\Controller\Book;

use App\Dto\Book\BookDto;
use App\Dto\Book\BookFilterDto;
use App\Entity\User\User;
use App\Service\Book\BookService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/books')]
class BookController extends AbstractController
{
    private const GROUPS = ['groups' => ['book:read']];

    public function __construct(private readonly BookService $bookService)
    {
    }

    #[Route('', name: 'api_books_list', methods: ['GET'])]
    public function list(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        BookFilterDto $filter = new BookFilterDto(),
    ): JsonResponse {
        return $this->json($this->bookService->list($filter)->toArray(), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_books_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        return $this->json($this->bookService->get($id), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('', name: 'api_books_create', methods: ['POST'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] BookDto $dto): JsonResponse
    {
        return $this->json($this->bookService->create($dto), Response::HTTP_CREATED, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_books_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function update(int $id, #[MapRequestPayload] BookDto $dto): JsonResponse
    {
        return $this->json($this->bookService->update($id, $dto), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/{id}', name: 'api_books_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function delete(int $id): JsonResponse
    {
        $this->bookService->delete($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
