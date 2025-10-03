<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests for User Entity
 */
class UserTest extends TestCase
{
    public function testCreateUserWithValidData(): void
    {
        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);

        $user = new User(
            username: 'testuser',
            email: 'test@example.com',
            passwordHash: $passwordHash
        );

        $this->assertEquals('testuser', $user->getUsername());
        $this->assertEquals('test@example.com', $user->getEmail());
        $this->assertEquals($passwordHash, $user->getPasswordHash());
    }

    public function testCreateUserWithInvalidEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email format');

        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);

        new User(
            username: 'testuser',
            email: 'invalid-email',
            passwordHash: $passwordHash
        );
    }

    public function testCreateUserWithEmptyUsername(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Username cannot be empty');

        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);

        new User(
            username: '',
            email: 'test@example.com',
            passwordHash: $passwordHash
        );
    }

    public function testVerifyPassword(): void
    {
        $password = 'password123';
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        $user = new User(
            username: 'testuser',
            email: 'test@example.com',
            passwordHash: $passwordHash
        );

        $this->assertTrue($user->verifyPassword($password));
        $this->assertFalse($user->verifyPassword('wrongpassword'));
    }

    public function testToArray(): void
    {
        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);

        $user = new User(
            username: 'testuser',
            email: 'test@example.com',
            passwordHash: $passwordHash
        );

        $array = $user->toArray();

        $this->assertIsArray($array);
        $this->assertEquals('testuser', $array['username']);
        $this->assertEquals('test@example.com', $array['email']);
        $this->assertArrayNotHasKey('password_hash', $array); // Should not expose password hash
    }
}
