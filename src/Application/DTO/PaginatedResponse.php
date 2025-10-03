<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * Data Transfer Object for paginated responses
 */
class PaginatedResponse
{
    private array $data;
    private array $pagination;

    public function __construct(array $data, int $currentPage, int $perPage, int $total)
    {
        $this->data = $data;
        $this->pagination = [
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }

    public function toArray(): array
    {
        return [
            'success' => true,
            'data' => $this->data,
            'pagination' => $this->pagination,
        ];
    }
}
