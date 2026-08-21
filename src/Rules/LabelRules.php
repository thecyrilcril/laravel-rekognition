<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Rules;

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;

/**
 * Thresholds for label (scene) analysis.
 */
final readonly class LabelRules
{
    use ValidatesProfileValues;

    /** @var list<string> */
    private const array KEYS = [
        'min_label_confidence', 'required_any_of', 'forbidden', 'max_labels',
        'min_image_brightness', 'min_image_sharpness',
    ];

    /**
     * @param  list<string>  $requiredAnyOf
     * @param  list<string>  $forbidden
     */
    public function __construct(
        public float $minLabelConfidence = 70.0,
        public array $requiredAnyOf = [],
        public array $forbidden = [],
        public int $maxLabels = 25,
        public float $minImageBrightness = 20.0,
        public float $minImageSharpness = 30.0,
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
            minLabelConfidence: array_key_exists('min_label_confidence', $values) ? self::percentage($values['min_label_confidence'], 'min_label_confidence', $profileName) : $defaults->minLabelConfidence,
            requiredAnyOf: array_key_exists('required_any_of', $values) ? self::stringList($values['required_any_of'], 'required_any_of', $profileName) : $defaults->requiredAnyOf,
            forbidden: array_key_exists('forbidden', $values) ? self::stringList($values['forbidden'], 'forbidden', $profileName) : $defaults->forbidden,
            maxLabels: array_key_exists('max_labels', $values) ? self::integerBetween($values['max_labels'], 1, 1000, 'max_labels', $profileName) : $defaults->maxLabels,
            minImageBrightness: array_key_exists('min_image_brightness', $values) ? self::percentage($values['min_image_brightness'], 'min_image_brightness', $profileName) : $defaults->minImageBrightness,
            minImageSharpness: array_key_exists('min_image_sharpness', $values) ? self::percentage($values['min_image_sharpness'], 'min_image_sharpness', $profileName) : $defaults->minImageSharpness,
        );
    }

    /**
     * Per-call override: returns a clone with the given fields replaced.
     *
     * @param  list<string>|null  $requiredAnyOf
     * @param  list<string>|null  $forbidden
     */
    public function with(
        ?float $minLabelConfidence = null,
        ?array $requiredAnyOf = null,
        ?array $forbidden = null,
        ?int $maxLabels = null,
        ?float $minImageBrightness = null,
        ?float $minImageSharpness = null,
    ): self {
        return new self(
            minLabelConfidence: $minLabelConfidence ?? $this->minLabelConfidence,
            requiredAnyOf: $requiredAnyOf ?? $this->requiredAnyOf,
            forbidden: $forbidden ?? $this->forbidden,
            maxLabels: $maxLabels ?? $this->maxLabels,
            minImageBrightness: $minImageBrightness ?? $this->minImageBrightness,
            minImageSharpness: $minImageSharpness ?? $this->minImageSharpness,
        );
    }
}
