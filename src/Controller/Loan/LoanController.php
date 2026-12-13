<?php

namespace App\Controller\Loan;

use App\Dto\Loan\LoanFilterDto;
use App\Entity\User\User;
use App\Service\Loan\LoanService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api')]
class LoanController extends AbstractController
{
    private const GROUPS = ['groups' => ['loan:read']];

    public function __construct(private readonly LoanService $loanService)
    {
    }

    #[Route('/books/{id}/borrow', name: 'api_books_borrow', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(User::ROLE_USER)]
    public function borrow(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $loan = $this->loanService->borrow($user, $id);

        return $this->json($loan, Response::HTTP_CREATED, [], self::GROUPS);
    }

    #[Route('/loans/{id}/return', name: 'api_loans_return', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(User::ROLE_USER)]
    public function return(int $id): JsonResponse
    {
        $loan = $this->loanService->get($id);

        // A user may return only their own loan, an admin may return any loan.
        if (!$this->isGranted(User::ROLE_ADMIN) && $loan->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can return only your own loans.');
        }

        return $this->json($this->loanService->returnLoan($loan), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/me/loans', name: 'api_me_loans', methods: ['GET'])]
    #[IsGranted(User::ROLE_USER)]
    public function myLoans(
        #[CurrentUser] User $user,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        LoanFilterDto $filter = new LoanFilterDto(),
    ): JsonResponse {
        return $this->json($this->loanService->listForUser($user, $filter)->toArray(), Response::HTTP_OK, [], self::GROUPS);
    }

    #[Route('/loans', name: 'api_loans_list', methods: ['GET'])]
    #[IsGranted(User::ROLE_ADMIN)]
    public function list(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        LoanFilterDto $filter = new LoanFilterDto(),
    ): JsonResponse {
        return $this->json(
            $this->loanService->listAll($filter)->toArray(),
            Response::HTTP_OK,
            [],
            ['groups' => ['loan:read', 'loan:admin']],
        );
    }
}
