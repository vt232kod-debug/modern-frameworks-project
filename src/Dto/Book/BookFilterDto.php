<?php

namespace App\Dto\Book;

use App\Dto\Common\PaginationQuery;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Query parameters of GET /api/books. All filters can be combined.
 */
final class BookFilterDto extends PaginationQuery
{
    public const SORT_FIELDS = ['title', 'publishedYear', 'createdAt'];

    #[Assert\Length(max: 255)]
    public ?string $title = null;

    #[Assert\Positive]
    public ?int $categoryId = null;

    #[Assert\Positive]
    public ?int $authorId = null;

    #[Assert\Range(min: 1450, max: 9999)]
    public ?int $yearFrom = null;

    #[Assert\Range(min: 1450, max: 9999)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'yearFrom', message: 'yearTo must be greater than or equal to yearFrom.')]
    public ?int $yearTo = null;

    public ?bool $available = null;

    #[Assert\Choice(choices: self::SORT_FIELDS, message: 'sort must be one of: title, publishedYear, createdAt.')]
    public string $sort = 'createdAt';

    #[Assert\Choice(choices: ['asc', 'desc'], message: 'order must be asc or desc.')]
    public string $order = 'desc';
}
