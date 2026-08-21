<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

/**
 * Defensive readers over the loosely typed arrays the SDK returns. A missing
 * or mistyped field reads as its zero value rather than raising a notice.
 *
 * @internal
 */
final readonly class AwsResponse
{
    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function float(array $data, string $key, float $default = 0.0): float
    {
        $value = $data[$key] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : $default;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function bool(array $data, string $key): bool
    {
        return ($data[$key] ?? null) === true;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function array(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        return is_array($value) ? $value : [];
    }

    /**
     * Only the array-valued items of a list, re-indexed.
     *
     * @param  array<array-key, mixed>  $data
     * @return list<array<array-key, mixed>>
     */
    public static function listOfArrays(array $data, string $key): array
    {
        $items = [];

        foreach (self::array($data, $key) as $item) {
            if (is_array($item)) {
                $items[] = $item;
            }
        }

        return $items;
    }
}
