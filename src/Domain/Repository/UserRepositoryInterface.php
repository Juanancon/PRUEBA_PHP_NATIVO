<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\User;

/**
 * User Repository Interface
 */
interface UserRepositoryInterface
{
    /**
     * Find a user by ID
     */
    public function findById(int $id): ?User;

    /**
     * Find a user by username
     */
    public function findByUsername(string $username): ?User;

    /**
     * Find a user by email
     */
    public function findByEmail(string $email): ?User;

    /**
     * Save a new user
     */
    public function save(User $user): User;

    /**
     * Update an existing user
     */
    public function update(User $user): bool;

    /**
     * Delete a user by ID
     */
    public function delete(int $id): bool;
}
