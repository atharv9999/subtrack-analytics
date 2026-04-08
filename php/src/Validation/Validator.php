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
        return (bool) preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $email);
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
