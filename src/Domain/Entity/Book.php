<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * Book Entity
 */
class Book
{
    private ?int $id;
    private string $title;
    private string $author;
    private string $isbn;
    private int $publicationYear;
    private string $description;
    private string $coverUrl;
    private ?\DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt;

    public function __construct(
        string $title,
        string $author,
        string $isbn = '',
        int $publicationYear = 0,
        string $description = '',
        string $coverUrl = '',
        ?int $id = null,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->setTitle($title);
        $this->setAuthor($author);
        $this->setIsbn($isbn);
        $this->publicationYear = $publicationYear;
        $this->description = $description;
        $this->coverUrl = $coverUrl;
        $this->id = $id;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        if (empty(trim($title))) {
            throw new \InvalidArgumentException('Title cannot be empty');
        }
        $this->title = trim($title);
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        if (empty(trim($author))) {
            throw new \InvalidArgumentException('Author cannot be empty');
        }
        $this->author = trim($author);
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): void
    {
        // Allow empty ISBN
        if (trim($isbn) === '') {
            $this->isbn = '';
            return;
        }

        $cleanIsbn = preg_replace('/[^0-9X]/', '', strtoupper($isbn));

        if (!$this->isValidIsbn($cleanIsbn)) {
            throw new \InvalidArgumentException('Invalid ISBN format');
        }

        $this->isbn = $cleanIsbn;
    }

    public function getPublicationYear(): int
    {
        return $this->publicationYear;
    }

    public function setPublicationYear(int $year): void
    {
        if ($year !== 0 && ($year < 0 || $year > (int)date('Y'))) {
            throw new \InvalidArgumentException('Invalid publication year');
        }
        $this->publicationYear = $year;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getCoverUrl(): string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(string $coverUrl): void
    {
        $this->coverUrl = $coverUrl;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /**
     * Validate ISBN-10 or ISBN-13
     */
    private function isValidIsbn(string $isbn): bool
    {
        $length = strlen($isbn);

        if ($length === 10) {
            return $this->isValidIsbn10($isbn);
        }

        if ($length === 13) {
            return $this->isValidIsbn13($isbn);
        }

        return false;
    }

    private function isValidIsbn10(string $isbn): bool
    {
        if (!preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int)$isbn[$i] * (10 - $i);
        }

        $checkDigit = $isbn[9] === 'X' ? 10 : (int)$isbn[9];
        $sum += $checkDigit;

        return $sum % 11 === 0;
    }

    private function isValidIsbn13(string $isbn): bool
    {
        if (!preg_match('/^[0-9]{13}$/', $isbn)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$isbn[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit === (int)$isbn[12];
    }

    /**
     * Convert entity to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'publication_year' => $this->publicationYear,
            'description' => $this->description,
            'cover_url' => $this->coverUrl,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
}
