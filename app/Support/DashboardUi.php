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
        'blue' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
        'violet' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    ];

    /**
     * Action colours, by what the action does (dashboard only):
     * good = money in / keeps a member active (Record payment, Renew),
     * bad = money out or owed (Log expense, Outstanding), blue = a new
     * person (Add member), violet = admin setup (Add plan).
     */
    public const ACTION_CARDS = [
        'good' => 'border-green-200 border-t-green-600 bg-green-50 hover:bg-green-100 dark:border-green-500/25 dark:border-t-green-500 dark:bg-green-500/10 dark:hover:bg-green-500/15',
        'bad' => 'border-red-200 border-t-red-600 bg-red-50 hover:bg-red-100 dark:border-red-500/25 dark:border-t-red-500 dark:bg-red-500/10 dark:hover:bg-red-500/15',
        'blue' => 'border-blue-200 border-t-blue-600 bg-blue-50 hover:bg-blue-100 dark:border-blue-500/25 dark:border-t-blue-500 dark:bg-blue-500/10 dark:hover:bg-blue-500/15',
        'violet' => 'border-violet-200 border-t-violet-600 bg-violet-50 hover:bg-violet-100 dark:border-violet-500/25 dark:border-t-violet-500 dark:bg-violet-500/10 dark:hover:bg-violet-500/15',
    ];

    /** The round arrow at the end of a quick action, in the action's colour. */
    public const ACTION_ARROWS = [
        'good' => 'border-green-300 text-green-700 group-hover:border-green-600 dark:border-green-500/40 dark:text-green-400',
        'bad' => 'border-red-300 text-red-700 group-hover:border-red-600 dark:border-red-500/40 dark:text-red-400',
        'blue' => 'border-blue-300 text-blue-700 group-hover:border-blue-600 dark:border-blue-500/40 dark:text-blue-300',
        'violet' => 'border-violet-300 text-violet-700 group-hover:border-violet-600 dark:border-violet-500/40 dark:text-violet-300',
    ];

    /** Solid buttons inside the cards (Renew, View, Log expense). */
    public const BTN_TONES = [
        'good' => 'border-green-700 bg-green-700 text-white hover:border-green-800 hover:bg-green-800 dark:border-green-500/40 dark:bg-green-500/15 dark:text-green-300 dark:hover:bg-green-500/25',
        'bad' => 'border-red-700 bg-red-700 text-white hover:border-red-800 hover:bg-red-800 dark:border-red-500/40 dark:bg-red-500/15 dark:text-red-300 dark:hover:bg-red-500/25',
    ];

    /** A mid-size figure (member counts, payments). */
    public const MID = 'mt-3.5 text-3xl font-extrabold tracking-tight tabular-nums text-gray-900 dark:text-gray-100';

    /** The currency code in front of an amount. */
    public const CUR = 'mr-1.5 text-sm font-semibold tracking-normal text-gray-500 dark:text-gray-400';

    public const LIVE_DOT = 'h-2 w-2 shrink-0 rounded-full bg-green-600 ring-[3px] ring-green-100 dark:bg-green-400 dark:ring-green-500/20';

    public const BTN_SOLID = 'inline-flex min-h-[40px] items-center gap-2 whitespace-nowrap border px-4 text-sm font-bold focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500 dark:focus-visible:ring-offset-gray-800';

    public static function btn(string $tone): string
    {
        return self::BTN_SOLID.' '.self::BTN_TONES[$tone];
    }

    public static function tile(string $tone): string
    {
        return self::TILE.' '.(self::TONES[$tone] ?? self::TONES['amber']);
    }
}
