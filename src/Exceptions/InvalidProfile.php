<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

/**
 * Thrown the first time a misconfigured profile is read, not at boot, so a
 * broken profile only breaks the calls that use it.
 */
final class InvalidProfile extends RekognitionException
{
    public static function percentage(string $profile, string $key, mixed $value): self
    {
        return self::field($profile, $key, 'must be a number between 0 and 100', $value);
    }

    public static function degrees(string $profile, string $key, mixed $value): self
    {
        return self::field($profile, $key, 'must be a number between 0 and 180', $value);
    }

    public static function boolean(string $profile, string $key, mixed $value): self
    {
        return self::field($profile, $key, 'must be a boolean', $value);
    }

    public static function integerBetween(string $profile, string $key, int $min, int $max, mixed $value): self
    {
        return self::field($profile, $key, sprintf('must be an integer between %d and %d', $min, $max), $value);
    }

    public static function stringList(string $profile, string $key, mixed $value): self
    {
        return self::field($profile, $key, 'must be a list of strings', $value);
    }

    public static function nullableString(string $profile, string $key, mixed $value): self
    {
        return self::field($profile, $key, 'must be a string or null', $value);
    }

    public static function ratioBounds(string $profile, float $min, float $max): self
    {
        return new self(sprintf(
            'Invalid Rekognition profile [%s]: face_ratio_min must not exceed face_ratio_max, got %s > %s.',
            $profile,
            var_export($min, true),
            var_export($max, true),
        ));
    }

    public static function unknownKey(string $profile, string $key): self
    {
        return new self(sprintf('Unknown key [%s] in Rekognition profile [%s].', $key, $profile));
    }

    private static function field(string $profile, string $key, string $rule, mixed $value): self
    {
        return new self(sprintf(
            'Invalid Rekognition profile [%s]: %s %s, got %s.',
            $profile,
            $key,
            $rule,
            self::describe($value),
        ));
    }

    private static function describe(mixed $value): string
    {
        return match (true) {
            is_string($value) => sprintf('"%s"', $value),
            is_scalar($value) => var_export($value, true),
            default => get_debug_type($value),
        };
    }
}
