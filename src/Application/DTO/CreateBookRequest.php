<?php

declare(strict_types=1);

namespace App\Application\DTO;

/**
 * Data Transfer Object for creating a book
 */
class CreateBookRequest
{
    private string $title;
    private string $author;
    private ?string $isbn;
    private ?int $publicationYear;
    private ?string $description;
    private ?string $coverUrl;

    public function __construct(
        string $title,
        string $author,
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
            title: $data['title'] ?? '',
            author: $data['author'] ?? '',
            isbn: $data['isbn'] ?? null,
            publicationYear: isset($data['publication_year']) ? (int)$data['publication_year'] : null,
            description: $data['description'] ?? null,
            coverUrl: $data['cover_url'] ?? null
        );
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): string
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
        return [
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn ?? '',
            'publication_year' => $this->publicationYear,
            'description' => $this->description,
            'cover_url' => $this->coverUrl,
        ];
    }
}
