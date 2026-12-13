<?php

namespace App\Dto\Common;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Shared page / itemsPerPage query parameters.
 */
abstract class PaginationQuery
{
    public const DEFAULT_ITEMS_PER_PAGE = 10;
    public const MAX_ITEMS_PER_PAGE = 50;

    #[Assert\Positive]
    public int $page = 1;

    #[Assert\Range(min: 1, max: self::MAX_ITEMS_PER_PAGE)]
    public int $itemsPerPage = self::DEFAULT_ITEMS_PER_PAGE;

    public function getOffset(): int
    {
        return ($this->page - 1) * $this->itemsPerPage;
    }
}
