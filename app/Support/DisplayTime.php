<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Renders stored UTC timestamps in the operating timezone (Asia/Dhaka by
 * default) without changing how values are persisted.
 */
class DisplayTime
{
    public static function format(?DateTimeInterface $value, string $format = 'd M Y H:i'): string
    {
        if ($value === null) {
            return '—';
        }

        return Carbon::instance($value)
            ->timezone((string) config('app.display_timezone', 'Asia/Dhaka'))
            ->format($format);
    }

    public static function date(?DateTimeInterface $value): string
    {
        return self::format($value, 'd M Y');
    }
}
