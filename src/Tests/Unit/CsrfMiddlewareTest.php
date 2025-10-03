<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Middleware\CsrfMiddleware;
use App\Domain\Service\LoggerInterface;
use PHPUnit\Framework\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    private LoggerInterface $logger;
    private CsrfMiddleware $middleware;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->middleware = new CsrfMiddleware($this->logger);

        // Clear session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function testGenerateTokenCreatesValidToken(): void
    {
        $token = $this->middleware->generateToken();

        $this->assertIsString($token);
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    public function testGenerateTokenStoresTokenInSession(): void
    {
        $token = $this->middleware->generateToken();
        $retrievedToken = $this->middleware->getToken();

        $this->assertEquals($token, $retrievedToken);
    }

    public function testGetTokenReturnsNullWhenNoTokenExists(): void
    {
        $token = $this->middleware->getToken();

        $this->assertNull($token);
    }

    public function testValidateTokenReturnsTrueForValidToken(): void
    {
        $token = $this->middleware->generateToken();
        $isValid = $this->middleware->validateToken($token);

        $this->assertTrue($isValid);
    }

    public function testValidateTokenReturnsFalseForInvalidToken(): void
    {
        $this->middleware->generateToken();
        $isValid = $this->middleware->validateToken('invalid-token');

        $this->assertFalse($isValid);
    }

    public function testValidateTokenReturnsFalseWhenNoSessionToken(): void
    {
        $isValid = $this->middleware->validateToken('some-token');

        $this->assertFalse($isValid);
    }

    public function testValidateTokenReturnsFalseForNullToken(): void
    {
        $this->middleware->generateToken();
        $isValid = $this->middleware->validateToken(null);

        $this->assertFalse($isValid);
    }

    public function testValidateTokenLogsWarningForMissingToken(): void
    {
        $this->logger
            ->expects($this->once())
            ->method('warning')
            ->with('CSRF token missing');

        $this->middleware->validateToken(null);
    }

    public function testValidateTokenLogsWarningForMismatchedToken(): void
    {
        $this->middleware->generateToken();

        $this->logger
            ->expects($this->once())
            ->method('warning')
            ->with('CSRF token mismatch');

        $this->middleware->validateToken('wrong-token');
    }

    public function testGenerateTokenCreatesDifferentTokensEachTime(): void
    {
        $token1 = $this->middleware->generateToken();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $token2 = $this->middleware->generateToken();

        $this->assertNotEquals($token1, $token2);
    }
}
