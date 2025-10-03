<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

/**
 * Response Builder for consistent API responses
 */
class ResponseBuilder
{
    /**
     * Build a success response
     */
    public static function success(
        mixed $data = null,
        string $message = null,
        int $statusCode = HttpStatus::OK
    ): array {
        $response = ['success' => true];

        if ($message !== null) {
            $response['message'] = $message;
        }

        if ($data !== null) {
            $response['data'] = $data;
        }

        http_response_code($statusCode);
        return $response;
    }

    /**
     * Build an error response
     */
    public static function error(
        string $message,
        int $statusCode = HttpStatus::BAD_REQUEST,
        array $errors = []
    ): array {
        $response = [
            'success' => false,
            'error' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        http_response_code($statusCode);
        return $response;
    }

    /**
     * Build a paginated response
     */
    public static function paginated(
        array $data,
        int $currentPage,
        int $perPage,
        int $total
    ): array {
        return [
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $currentPage,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int)ceil($total / $perPage),
            ],
        ];
    }

    /**
     * Build a created response
     */
    public static function created(mixed $data, string $message = 'Resource created successfully'): array
    {
        return self::success($data, $message, HttpStatus::CREATED);
    }

    /**
     * Build a not found response
     */
    public static function notFound(string $message = 'Resource not found'): array
    {
        return self::error($message, HttpStatus::NOT_FOUND);
    }

    /**
     * Build an unauthorized response
     */
    public static function unauthorized(string $message = 'Unauthorized'): array
    {
        return self::error($message, HttpStatus::UNAUTHORIZED);
    }

    /**
     * Build a validation error response
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): array
    {
        return self::error($message, HttpStatus::BAD_REQUEST, $errors);
    }

    /**
     * Build a conflict response
     */
    public static function conflict(string $message = 'Resource already exists'): array
    {
        return self::error($message, HttpStatus::CONFLICT);
    }

    /**
     * Build an internal server error response
     */
    public static function serverError(string $message = 'Internal server error'): array
    {
        return self::error($message, HttpStatus::INTERNAL_SERVER_ERROR);
    }

    /**
     * Send JSON response
     */
    public static function json(array $data): void
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
