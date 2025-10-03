<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Service\AuthService;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
{
    private UserRepositoryInterface $userRepository;
    private LoggerInterface $logger;
    private AuthService $authService;
    private string $jwtSecret = 'test-secret-key';
    private int $jwtExpiration = 3600;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->authService = new AuthService(
            $this->userRepository,
            $this->logger,
            $this->jwtSecret,
            $this->jwtExpiration
        );
    }

    public function testLoginSuccessfullyAuthenticatesUser(): void
    {
        $username = 'testuser';
        $password = 'password123';
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $user = new User($username, 'test@example.com', $passwordHash);
        $user->setId(1);

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->with($username)
            ->willReturn($user);

        $result = $this->authService->login($username, $password);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('expires_in', $result);
        $this->assertIsString($result['token']);
        $this->assertEquals($this->jwtExpiration, $result['expires_in']);
    }

    public function testLoginReturnsNullWhenUserNotFound(): void
    {
        $username = 'nonexistent';
        $password = 'password123';

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->with($username)
            ->willReturn(null);

        $result = $this->authService->login($username, $password);

        $this->assertNull($result);
    }

    public function testLoginReturnsNullWhenPasswordIsInvalid(): void
    {
        $username = 'testuser';
        $password = 'wrong-password';
        $correctPasswordHash = password_hash('correct-password', PASSWORD_BCRYPT, ['cost' => 12]);

        $user = new User($username, 'test@example.com', $correctPasswordHash);

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->willReturn($user);

        $result = $this->authService->login($username, $password);

        $this->assertNull($result);
    }

    public function testRegisterCreatesNewUser(): void
    {
        $username = 'newuser';
        $email = 'newuser@example.com';
        $password = 'password123';

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->with($username)
            ->willReturn(null);

        $this->userRepository
            ->expects($this->once())
            ->method('findByEmail')
            ->with($email)
            ->willReturn(null);

        $this->userRepository
            ->expects($this->once())
            ->method('save')
            ->willReturnCallback(function (User $user) {
                $user->setId(1);
                return $user;
            });

        $result = $this->authService->register($username, $email, $password);

        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals($username, $result->getUsername());
        $this->assertEquals($email, $result->getEmail());
    }

    public function testRegisterThrowsExceptionWhenUsernameExists(): void
    {
        $username = 'existinguser';
        $email = 'test@example.com';
        $password = 'password123';

        $existingUser = new User($username, 'other@example.com', 'hash');

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->with($username)
            ->willReturn($existingUser);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Username already exists');

        $this->authService->register($username, $email, $password);
    }

    public function testRegisterThrowsExceptionWhenEmailExists(): void
    {
        $username = 'newuser';
        $email = 'existing@example.com';
        $password = 'password123';

        $existingUser = new User('otheruser', $email, 'hash');

        $this->userRepository
            ->expects($this->once())
            ->method('findByUsername')
            ->willReturn(null);

        $this->userRepository
            ->expects($this->once())
            ->method('findByEmail')
            ->with($email)
            ->willReturn($existingUser);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Email already exists');

        $this->authService->register($username, $email, $password);
    }

    public function testGenerateTokenCreatesValidJWT(): void
    {
        $user = new User('testuser', 'test@example.com', 'hash');
        $user->setId(1);

        $token = $this->authService->generateToken($user);

        $this->assertIsString($token);
        $this->assertNotEmpty($token);

        $parts = explode('.', $token);
        $this->assertCount(3, $parts);
    }

    public function testValidateTokenReturnsPayloadForValidToken(): void
    {
        $user = new User('testuser', 'test@example.com', 'hash');
        $user->setId(1);

        $token = $this->authService->generateToken($user);
        $payload = $this->authService->validateToken($token);

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('user_id', $payload);
        $this->assertArrayHasKey('username', $payload);
        $this->assertArrayHasKey('email', $payload);
        $this->assertEquals(1, $payload['user_id']);
        $this->assertEquals('testuser', $payload['username']);
    }

    public function testValidateTokenReturnsNullForInvalidToken(): void
    {
        $invalidToken = 'invalid.token.here';

        $payload = $this->authService->validateToken($invalidToken);

        $this->assertNull($payload);
    }

    public function testGetUserFromTokenReturnsUserForValidToken(): void
    {
        $user = new User('testuser', 'test@example.com', 'hash');
        $user->setId(1);

        $token = $this->authService->generateToken($user);

        $this->userRepository
            ->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($user);

        $result = $this->authService->getUserFromToken($token);

        $this->assertInstanceOf(User::class, $result);
        $this->assertEquals($user->getId(), $result->getId());
    }

    public function testGetUserFromTokenReturnsNullForInvalidToken(): void
    {
        $invalidToken = 'invalid.token.here';

        $result = $this->authService->getUserFromToken($invalidToken);

        $this->assertNull($result);
    }

    public function testExtractTokenFromHeaderReturnsToken(): void
    {
        $token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.test.token';
        $header = 'Bearer ' . $token;

        $result = AuthService::extractTokenFromHeader($header);

        $this->assertEquals($token, $result);
    }

    public function testExtractTokenFromHeaderReturnsNullForInvalidFormat(): void
    {
        $header = 'InvalidFormat token';

        $result = AuthService::extractTokenFromHeader($header);

        $this->assertNull($result);
    }

    public function testExtractTokenFromHeaderReturnsNullForNullInput(): void
    {
        $result = AuthService::extractTokenFromHeader(null);

        $this->assertNull($result);
    }
}
