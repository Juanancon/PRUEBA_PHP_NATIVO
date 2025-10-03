<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * Data Transfer Object for pagination parameters
 */
class PaginationRequest
{
    private const DEFAULT_PAGE = 1;
    private const DEFAULT_PER_PAGE = 12;
    private const MAX_PER_PAGE = 100;
    private const DEFAULT_SORT_BY = 'created_at';
    private const DEFAULT_SORT_ORDER = 'DESC';

    private int $page;
    private int $perPage;
    private int $offset;
    private string $sortBy;
    private string $sortOrder;

    public function __construct(
        int $page = self::DEFAULT_PAGE,
        int $perPage = self::DEFAULT_PER_PAGE,
        string $sortBy = self::DEFAULT_SORT_BY,
        string $sortOrder = self::DEFAULT_SORT_ORDER
    ) {
        $this->page = max(1, $page);
        $this->perPage = min(self::MAX_PER_PAGE, max(1, $perPage));
        $this->offset = ($this->page - 1) * $this->perPage;
        $this->sortBy = $sortBy;
        $this->sortOrder = strtoupper($sortOrder);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            page: isset($data['page']) ? (int)$data['page'] : self::DEFAULT_PAGE,
            perPage: isset($data['per_page']) ? (int)$data['per_page'] : self::DEFAULT_PER_PAGE,
            sortBy: $data['sort_by'] ?? self::DEFAULT_SORT_BY,
            sortOrder: $data['sort_order'] ?? self::DEFAULT_SORT_ORDER
        );
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getSortBy(): string
    {
        return $this->sortBy;
    }

    public function getSortOrder(): string
    {
        return $this->sortOrder;
    }
}
