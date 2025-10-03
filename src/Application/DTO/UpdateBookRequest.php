<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * Data Transfer Object for updating a book
 */
class UpdateBookRequest
{
    private ?string $title;
    private ?string $author;
    private ?string $isbn;
    private ?int $publicationYear;
    private ?string $description;
    private ?string $coverUrl;

    public function __construct(
        ?string $title = null,
        ?string $author = null,
        ?string $isbn = null,
        ?int $publicationYear = null,
        ?string $description = null,
        ?string $coverUrl = null
    ) {
        $this->title = $title;
        $this->author = $author;
        $this->isbn = $isbn;
        $this->publicationYear = $publicationYear;
        $this->description = $description;
        $this->coverUrl = $coverUrl;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? null,
            author: $data['author'] ?? null,
            isbn: $data['isbn'] ?? null,
            publicationYear: isset($data['publication_year']) ? (int)$data['publication_year'] : null,
            description: $data['description'] ?? null,
            coverUrl: $data['cover_url'] ?? null
        );
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function getPublicationYear(): ?int
    {
        return $this->publicationYear;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->title !== null) $data['title'] = $this->title;
        if ($this->author !== null) $data['author'] = $this->author;
        if ($this->isbn !== null) $data['isbn'] = $this->isbn;
        if ($this->publicationYear !== null) $data['publication_year'] = $this->publicationYear;
        if ($this->description !== null) $data['description'] = $this->description;
        if ($this->coverUrl !== null) $data['cover_url'] = $this->coverUrl;

        return $data;
    }
}
