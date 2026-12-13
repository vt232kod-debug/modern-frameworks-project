<?php

namespace App\Dto\Loan;

use App\Dto\Common\PaginationQuery;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Query parameters of GET /api/loans and GET /api/me/loans.
 */
final class LoanFilterDto extends PaginationQuery
{
    #[Assert\Choice(choices: ['active', 'returned', 'overdue'], message: 'status must be one of: active, returned, overdue.')]
    public ?string $status = null;

    /**
     * Used only by the admin list; ignored for /api/me/loans.
     */
    #[Assert\Positive]
    public ?int $userId = null;
}
