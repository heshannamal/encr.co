<?php

declare(strict_types=1);

namespace App\Services\Activities;

use InvalidArgumentException;

final class ActivitySelection
{
    public const LIMIT = 500;

    /** @return list<int> */
    public static function normalize(mixed $input): array
    {
        if (! is_array($input) || $input === []) {
            throw new InvalidArgumentException('Select at least one activity.');
        }

        $ids = [];
        foreach ($input as $entry) {
            if (! is_string($entry) && ! is_int($entry)) {
                throw new InvalidArgumentException('Invalid activity selection.');
            }

            foreach (explode(',', (string) $entry) as $value) {
                $value = trim($value);
                $id = filter_var($value, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1, 'max_range' => 2147483647],
                ]);

                if ($id === false) {
                    throw new InvalidArgumentException('Activity IDs must be positive integers.');
                }

                $ids[$id] = $id;
                if (count($ids) > self::LIMIT) {
                    throw new InvalidArgumentException('Select no more than 500 activities.');
                }
            }
        }

        return array_values($ids);
    }
}
