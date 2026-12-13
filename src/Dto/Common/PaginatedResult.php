<?php

namespace App\Dto\Common;

/**
 * @template T of object
 */
final class PaginatedResult
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $itemsPerPage,
    ) {
    }

    public function getTotalPages(): int
    {
        return (int) ceil($this->total / $this->itemsPerPage);
    }

    /**
     * Plain array so the serializer applies groups to the items only.
     *
     * @return array{items: list<T>, total: int, page: int, itemsPerPage: int, totalPages: int}
     */
    public function toArray(): array
    {
        return [
            'items' => $this->items,
            'total' => $this->total,
            'page' => $this->page,
            'itemsPerPage' => $this->itemsPerPage,
            'totalPages' => $this->getTotalPages(),
        ];
    }
}
