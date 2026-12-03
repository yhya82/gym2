<?php

namespace App\Support;

/**
 * The Amber design's building blocks — card, labels, icon tiles, buttons —
 * shared by the Admin and Receptionist dashboards and their partials, so
 * the two never drift apart. Plain Tailwind class strings.
 */
final class DashboardUi
{
    public const CARD = 'flex min-w-0 flex-col border border-gray-200 border-t-[3px] border-t-indigo-500 dark:border-gray-700 dark:border-t-indigo-500 bg-white dark:bg-gray-800 p-5';

    /** Same card with the orange top edge, for figures that need attention. */
    public const CARD_WARN = 'flex min-w-0 flex-col border border-gray-200 border-t-[3px] border-t-brand-hot dark:border-gray-700 dark:border-t-brand-hot bg-white dark:bg-gray-800 p-5';

    public const LABEL = 'block text-xs font-semibold uppercase tracking-[.07em] text-gray-500 dark:text-gray-400';

    public const SUB = 'block text-xs font-medium text-gray-500 dark:text-gray-400';

    public const SECTION = 'mt-2 -mb-1 text-xs font-bold uppercase tracking-[.08em] text-gray-500 dark:text-gray-400';

    public const TILE = 'flex h-[38px] w-[38px] shrink-0 items-center justify-center';

    public const TONES = [
        'amber' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300',
        'good' => 'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-400',
        'bad' => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-400',
        'org' => 'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-400',
    ];

    /** A mid-size figure (member counts, payments). */
    public const MID = 'mt-3.5 text-3xl font-extrabold tracking-tight tabular-nums text-gray-900 dark:text-gray-100';

    /** The currency code in front of an amount. */
    public const CUR = 'mr-1.5 text-sm font-semibold tracking-normal text-gray-500 dark:text-gray-400';

    public const BTN = 'inline-flex min-h-[44px] items-center gap-2 whitespace-nowrap border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:border-gray-400 dark:hover:border-gray-500';

    public const LIVE_DOT = 'h-2 w-2 shrink-0 rounded-full bg-green-600 ring-[3px] ring-green-100 dark:bg-green-400 dark:ring-green-500/20';

    public static function tile(string $tone): string
    {
        return self::TILE.' '.(self::TONES[$tone] ?? self::TONES['amber']);
    }
}
