<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Rules;

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;

/**
 * Thresholds and normalisation switches for text (OCR) analysis.
 */
final readonly class TextRules
{
    use ValidatesProfileValues;

    /** @var list<string> */
    private const array KEYS = [
        'min_confidence', 'expected', 'normalise_zero_o', 'normalise_one_i',
        'normalise_eight_b', 'normalise_case', 'normalise_whitespace',
    ];

    public function __construct(
        public float $minConfidence = 80.0,
        public ?string $expected = null,
        public bool $normaliseZeroO = true,
        public bool $normaliseOneI = true,
        public bool $normaliseEightB = true,
        public bool $normaliseCase = true,
        public bool $normaliseWhitespace = true,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     *
     * @throws InvalidProfile
     */
    public static function fromArray(array $values, string $profileName): self
    {
        self::rejectUnknownKeys($values, self::KEYS, $profileName);

        $defaults = new self;

        return new self(
            minConfidence: array_key_exists('min_confidence', $values) ? self::percentage($values['min_confidence'], 'min_confidence', $profileName) : $defaults->minConfidence,
            expected: array_key_exists('expected', $values) ? self::nullableString($values['expected'], 'expected', $profileName) : $defaults->expected,
            normaliseZeroO: array_key_exists('normalise_zero_o', $values) ? self::boolean($values['normalise_zero_o'], 'normalise_zero_o', $profileName) : $defaults->normaliseZeroO,
            normaliseOneI: array_key_exists('normalise_one_i', $values) ? self::boolean($values['normalise_one_i'], 'normalise_one_i', $profileName) : $defaults->normaliseOneI,
            normaliseEightB: array_key_exists('normalise_eight_b', $values) ? self::boolean($values['normalise_eight_b'], 'normalise_eight_b', $profileName) : $defaults->normaliseEightB,
            normaliseCase: array_key_exists('normalise_case', $values) ? self::boolean($values['normalise_case'], 'normalise_case', $profileName) : $defaults->normaliseCase,
            normaliseWhitespace: array_key_exists('normalise_whitespace', $values) ? self::boolean($values['normalise_whitespace'], 'normalise_whitespace', $profileName) : $defaults->normaliseWhitespace,
        );
    }

    /**
     * Per-call override: returns a clone with the given fields replaced.
     * Pass expected: '' to clear an expected value from a profile.
     */
    public function with(
        ?float $minConfidence = null,
        ?string $expected = null,
        ?bool $normaliseZeroO = null,
        ?bool $normaliseOneI = null,
        ?bool $normaliseEightB = null,
        ?bool $normaliseCase = null,
        ?bool $normaliseWhitespace = null,
    ): self {
        return new self(
            minConfidence: $minConfidence ?? $this->minConfidence,
            expected: $expected ?? $this->expected,
            normaliseZeroO: $normaliseZeroO ?? $this->normaliseZeroO,
            normaliseOneI: $normaliseOneI ?? $this->normaliseOneI,
            normaliseEightB: $normaliseEightB ?? $this->normaliseEightB,
            normaliseCase: $normaliseCase ?? $this->normaliseCase,
            normaliseWhitespace: $normaliseWhitespace ?? $this->normaliseWhitespace,
        );
    }
}
