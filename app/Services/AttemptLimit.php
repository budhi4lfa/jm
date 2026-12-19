<?php

namespace App\Services;

/** The framework's limiter reads and saves its count in two steps, so requests at the same moment must take turns. */
class AttemptLimit
{
    public static function check(string $key, int $capacity, int $seconds, int $cost = 1): bool
    {
        $lock = @fopen(WRITEPATH . 'cache/throttle.lock', 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            log_message('error', 'Attempt limit could not be locked.');
        }
        try {
            return service('throttler')->check($key, $capacity, $seconds, $cost);
        } finally {
            if ($lock !== false) {
                fclose($lock);
            }
        }
    }
}
