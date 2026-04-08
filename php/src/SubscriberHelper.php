<?php

/**
 * SubscriberHelper
 *
 * Simple helper class for Day 2 PHP fundamentals.
 * Demonstrates arrays, built-in functions, string handling,
 * and formatted output.
 */
namespace SubTrack\Helpers;

class SubscriberHelper
{
    public const DEFAULT_PLAN = 'Basic';
    public const TRIAL_DAYS = 14;

    /**
     * Normalize user input email.
     *
     * @param string $email
     * @return string
     */
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Format a number as US currency.
     *
     * @param float $amount
     * @return string
     */
    public static function formatCurrency(float $amount): string
    {
        return '$' . number_format($amount, 2);
    }

    /**
     * Build HTML radio controls for plan options.
     *
     * @param array $plans
     * @param string|null $selected
     * @return string
     */
    public static function buildPlanOptions(array $plans, ?string $selected = null): string
    {
        $html = '';

        foreach ($plans as $plan) {
            $id = htmlspecialchars($plan['id'], ENT_QUOTES, 'UTF-8');
            $name = htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8');
            $price = self::formatCurrency((float) $plan['price']);
            $checked = $selected === $id ? ' checked' : '';

            $html .= sprintf(
                '<label><input type="radio" name="plan_id" value="%s"%s> %s (%s)</label><br>',
                $id,
                $checked,
                $name,
                $price
            );
        }

        return $html;
    }

    /**
     * Return the names of all plans.
     *
     * @param array $plans
     * @return array
     */
    public static function getPlanNames(array $plans): array
    {
        return array_map(static function ($plan) {
            return $plan['name'];
        }, $plans);
    }

    /**
     * Filter only active plans.
     *
     * @param array $plans
     * @return array
     */
    public static function filterActivePlans(array $plans): array
    {
        return array_filter($plans, static function ($plan) {
            return !empty($plan['active']);
        });
    }

    /**
     * Find a plan by ID.
     *
     * @param array $plans
     * @param string $planId
     * @return array|null
     */
    public static function getPlanById(array $plans, string $planId): ?array
    {
        foreach ($plans as $plan) {
            if ((string) $plan['id'] === $planId) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * Create a summary string for a subscriber.
     *
     * @param array $subscriber
     * @return string
     */
    public static function createSubscriberSummary(array $subscriber): string
    {
        return sprintf(
            '%s signed up for %s on %s',
            $subscriber['email'], 
            $subscriber['plan_name'], 
            date('F j, Y')
        );
    }
}
