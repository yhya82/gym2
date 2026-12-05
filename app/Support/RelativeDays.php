<?php

namespace App\Support;

/**
 * "in 9 days", "4 months ago", "1 year ago" — for the Members list's expiry
 * column. Days under a month, whole months (rounded down, so an expiry never
 * looks further off than it is) up to a year, then whole years.
 */
final class RelativeDays
{
    public const MONTH = 30;

    public const YEAR = 365;

    /** @param  int|null  $days  days from today: positive = ahead, negative = past */
    public static function format(?int $days): ?string
    {
        if ($days === null) {
            return null;
        }

        if ($days === 0) {
            return __('today');
        }

        $n = abs($days);
        $ahead = $days > 0;

        [$count, $unit] = match (true) {
            $n < self::MONTH => [$n, 'day'],
            $n < self::YEAR => [intdiv($n, self::MONTH), 'month'],
            default => [intdiv($n, self::YEAR), 'year'],
        };

        return match ($unit) {
            'day' => $ahead ? trans_choice('in :count day|in :count days', $count) : trans_choice(':count day ago|:count days ago', $count),
            'month' => $ahead ? trans_choice('in :count month|in :count months', $count) : trans_choice(':count month ago|:count months ago', $count),
            'year' => $ahead ? trans_choice('in :count year|in :count years', $count) : trans_choice(':count year ago|:count years ago', $count),
        };
    }
}
