<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Rules;

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;

/**
 * Shared validators for fromArray(): they validate and never coerce, so a
 * numeric string or a truthy int is rejected rather than silently accepted.
 */
trait ValidatesProfileValues
{
    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $known
     */
    private static function rejectUnknownKeys(array $values, array $known, string $profile): void
    {
        foreach (array_keys($values) as $key) {
            if (! in_array($key, $known, true)) {
                throw InvalidProfile::unknownKey($profile, (string) $key);
            }
        }
    }

    private static function percentage(mixed $value, string $key, string $profile): float
    {
        if ((! is_int($value) && ! is_float($value)) || $value < 0 || $value > 100) {
            throw InvalidProfile::percentage($profile, $key, $value);
        }

        return (float) $value;
    }

    private static function degrees(mixed $value, string $key, string $profile): float
    {
        if ((! is_int($value) && ! is_float($value)) || $value < 0 || $value > 180) {
            throw InvalidProfile::degrees($profile, $key, $value);
        }

        return (float) $value;
    }

    private static function boolean(mixed $value, string $key, string $profile): bool
    {
        if (! is_bool($value)) {
            throw InvalidProfile::boolean($profile, $key, $value);
        }

        return $value;
    }

    private static function integerBetween(mixed $value, int $min, int $max, string $key, string $profile): int
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            throw InvalidProfile::integerBetween($profile, $key, $min, $max, $value);
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value, string $key, string $profile): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw InvalidProfile::stringList($profile, $key, $value);
        }

        foreach ($value as $item) {
            if (! is_string($item)) {
                throw InvalidProfile::stringList($profile, $key, $value);
            }
        }

        /** @var list<string> $value */
        return $value;
    }

    private static function nullableString(mixed $value, string $key, string $profile): ?string
    {
        if ($value !== null && ! is_string($value)) {
            throw InvalidProfile::nullableString($profile, $key, $value);
        }

        return $value;
    }
}
