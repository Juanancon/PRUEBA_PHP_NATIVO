<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Database;
use PDO;
use PDOException;

/**
 * User Repository Implementation
 */
class UserRepository implements UserRepositoryInterface
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->getConnection();
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function findByUsername(string $username): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function save(User $user): User
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, email, password_hash)
                 VALUES (:username, :email, :password_hash)'
            );

            $stmt->execute([
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'password_hash' => $user->getPasswordHash(),
            ]);

            $user->setId((int)$this->db->lastInsertId());

            return $user;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new \RuntimeException('User with this username or email already exists');
            }
            throw new \RuntimeException('Failed to save user: ' . $e->getMessage());
        }
    }

    public function update(User $user): bool
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE users
                 SET username = :username,
                     email = :email,
                     password_hash = :password_hash,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );

            return $stmt->execute([
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'password_hash' => $user->getPasswordHash(),
            ]);
        } catch (PDOException $e) {
            throw new \RuntimeException('Failed to update user: ' . $e->getMessage());
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    private function mapRowToEntity(array $row): User
    {
        return new User(
            username: $row['username'],
            email: $row['email'],
            passwordHash: $row['password_hash'],
            id: (int)$row['id'],
            createdAt: $row['created_at'] ? new \DateTimeImmutable($row['created_at']) : null,
            updatedAt: $row['updated_at'] ? new \DateTimeImmutable($row['updated_at']) : null
        );
    }
}
