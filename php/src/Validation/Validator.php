<?php

namespace SubTrack\Validation;

/**
 * Validator
 *
 * A small validation utility using regular expressions.
 */
class Validator
{
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validatePlanId(string|int $planId): bool
    {
        return (bool) preg_match('/^\d+$/', (string) $planId);
    }

    public static function validateAction(string $action): bool
    {
        return in_array($action, ['cancel', 'upgrade'], true);
    }

    public static function sanitizeString(string $value): string
    {
        return trim($value);
    }
}
