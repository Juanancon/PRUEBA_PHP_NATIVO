<?php

declare(strict_types=1);

namespace App\Infrastructure\Validation;

use App\Domain\Exception\ValidationException;

/**
 * Input validation service
 */
class InputValidator
{
    /**
     * Validate data against rules
     *
     * @param array $data Data to validate
     * @param array $rules Validation rules
     * @throws ValidationException
     */
    public static function validate(array $data, array $rules): void
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $rulesArray = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;

            foreach ($rulesArray as $rule) {
                $error = self::validateRule($field, $value, $rule, $data);
                if ($error !== null) {
                    $errors[] = $error;
                    break; // Stop at first error for this field
                }
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    private static function validateRule(string $field, mixed $value, string $rule, array $allData): ?string
    {
        // Parse rule and parameters (e.g., "max:255" => ["max", "255"])
        $parts = explode(':', $rule, 2);
        $ruleName = $parts[0];
        $parameters = isset($parts[1]) ? explode(',', $parts[1]) : [];

        return match ($ruleName) {
            'required' => self::validateRequired($field, $value),
            'string' => self::validateString($field, $value),
            'integer' => self::validateInteger($field, $value),
            'min' => self::validateMin($field, $value, $parameters[0] ?? 0),
            'max' => self::validateMax($field, $value, $parameters[0] ?? PHP_INT_MAX),
            'isbn' => self::validateIsbn($field, $value),
            'year' => self::validateYear($field, $value),
            'url' => self::validateUrl($field, $value),
            'in' => self::validateIn($field, $value, $parameters),
            'alpha' => self::validateAlpha($field, $value),
            'alphanumeric' => self::validateAlphanumeric($field, $value),
            'email' => self::validateEmail($field, $value),
            default => null, // Unknown rule, skip
        };
    }

    private static function validateRequired(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return "The {$field} field is required";
        }
        return null;
    }

    private static function validateString(string $field, mixed $value): ?string
    {
        if ($value !== null && !is_string($value)) {
            return "The {$field} must be a string";
        }
        return null;
    }

    private static function validateInteger(string $field, mixed $value): ?string
    {
        if ($value !== null && !is_int($value) && !ctype_digit((string)$value)) {
            return "The {$field} must be an integer";
        }
        return null;
    }

    private static function validateMin(string $field, mixed $value, int $min): ?string
    {
        if ($value === null) return null;

        if (is_string($value) && mb_strlen($value) < $min) {
            return "The {$field} must be at least {$min} characters";
        }

        if (is_numeric($value) && $value < $min) {
            return "The {$field} must be at least {$min}";
        }

        return null;
    }

    private static function validateMax(string $field, mixed $value, int $max): ?string
    {
        if ($value === null) return null;

        if (is_string($value) && mb_strlen($value) > $max) {
            return "The {$field} must not exceed {$max} characters";
        }

        if (is_numeric($value) && $value > $max) {
            return "The {$field} must not exceed {$max}";
        }

        return null;
    }

    private static function validateIsbn(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;

        // Remove hyphens and spaces
        $isbn = preg_replace('/[\s-]/', '', (string)$value);

        // Check if it's ISBN-10 or ISBN-13
        if (!preg_match('/^(?:\d{10}|\d{13})$/', $isbn)) {
            return "The {$field} must be a valid ISBN-10 or ISBN-13";
        }

        return null;
    }

    private static function validateYear(string $field, mixed $value): ?string
    {
        if ($value === null) return null;

        $year = (int)$value;
        $currentYear = (int)date('Y');

        if ($year < 1000 || $year > $currentYear + 1) {
            return "The {$field} must be a valid year between 1000 and {$currentYear}";
        }

        return null;
    }

    private static function validateUrl(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return "The {$field} must be a valid URL";
        }

        return null;
    }

    private static function validateIn(string $field, mixed $value, array $allowedValues): ?string
    {
        if ($value === null) return null;

        if (!in_array($value, $allowedValues, true)) {
            $allowed = implode(', ', $allowedValues);
            return "The {$field} must be one of: {$allowed}";
        }

        return null;
    }

    private static function validateAlpha(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;

        if (!preg_match('/^[a-zA-Z\s]+$/', (string)$value)) {
            return "The {$field} must contain only letters";
        }

        return null;
    }

    private static function validateAlphanumeric(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;

        if (!preg_match('/^[a-zA-Z0-9\s]+$/', (string)$value)) {
            return "The {$field} must contain only letters and numbers";
        }

        return null;
    }

    private static function validateEmail(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') return null;

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "The {$field} must be a valid email address";
        }

        return null;
    }
}
