<?php

declare(strict_types=1);

namespace App\Infrastructure\Validation;

/**
 * Input sanitization service
 */
class InputSanitizer
{
    /**
     * Sanitize input data
     *
     * @param array $data Data to sanitize
     * @param array $rules Sanitization rules per field
     * @return array Sanitized data
     */
    public static function sanitize(array $data, array $rules = []): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $fieldRules = $rules[$key] ?? ['string'];
            $sanitized[$key] = self::sanitizeValue($value, $fieldRules);
        }

        return $sanitized;
    }

    private static function sanitizeValue(mixed $value, array $rules): mixed
    {
        if ($value === null) {
            return null;
        }

        foreach ($rules as $rule) {
            $value = match ($rule) {
                'string' => self::sanitizeString($value),
                'int', 'integer' => self::sanitizeInteger($value),
                'float' => self::sanitizeFloat($value),
                'bool', 'boolean' => self::sanitizeBoolean($value),
                'email' => self::sanitizeEmail($value),
                'url' => self::sanitizeUrl($value),
                'html' => self::sanitizeHtml($value),
                'trim' => self::trim($value),
                'lowercase' => self::lowercase($value),
                'uppercase' => self::uppercase($value),
                default => $value,
            };
        }

        return $value;
    }

    /**
     * Sanitize string - removes HTML tags and special characters
     */
    private static function sanitizeString(mixed $value): string
    {
        if (!is_string($value)) {
            $value = (string)$value;
        }

        // Remove HTML tags
        $value = strip_tags($value);

        // Remove null bytes
        $value = str_replace("\0", '', $value);

        // Trim whitespace
        $value = trim($value);

        return $value;
    }

    /**
     * Sanitize integer
     */
    private static function sanitizeInteger(mixed $value): int
    {
        return (int)filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Sanitize float
     */
    private static function sanitizeFloat(mixed $value): float
    {
        return (float)filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    /**
     * Sanitize boolean
     */
    private static function sanitizeBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Sanitize email
     */
    private static function sanitizeEmail(mixed $value): string
    {
        return filter_var($value, FILTER_SANITIZE_EMAIL) ?: '';
    }

    /**
     * Sanitize URL
     */
    private static function sanitizeUrl(mixed $value): string
    {
        return filter_var($value, FILTER_SANITIZE_URL) ?: '';
    }

    /**
     * Sanitize HTML - allows safe HTML tags
     */
    private static function sanitizeHtml(mixed $value): string
    {
        if (!is_string($value)) {
            $value = (string)$value;
        }

        // Allow only safe HTML tags
        $allowedTags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
        return strip_tags($value, $allowedTags);
    }

    /**
     * Trim whitespace
     */
    private static function trim(mixed $value): string
    {
        return is_string($value) ? trim($value) : (string)$value;
    }

    /**
     * Convert to lowercase
     */
    private static function lowercase(mixed $value): string
    {
        return is_string($value) ? mb_strtolower($value) : (string)$value;
    }

    /**
     * Convert to uppercase
     */
    private static function uppercase(mixed $value): string
    {
        return is_string($value) ? mb_strtoupper($value) : (string)$value;
    }

    /**
     * Quick sanitize for common use cases
     */
    public static function quickSanitize(array $data): array
    {
        return array_map(function ($value) {
            if (is_string($value)) {
                return self::sanitizeString($value);
            }
            if (is_array($value)) {
                return self::quickSanitize($value);
            }
            return $value;
        }, $data);
    }
}
