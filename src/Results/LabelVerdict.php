<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Rules\LabelRules;

/**
 * Outcome of a label analysis: every label above the request threshold, the
 * frame quality, and the failing reasons in rule order (brightness,
 * sharpness, required-any-of, forbidden).
 */
final readonly class LabelVerdict
{
    /**
     * @param  list<DetectedLabel>  $labels
     * @param  list<Reason>  $reasons
     */
    public function __construct(
        public array $labels,
        public ImageQuality $quality,
        public int $imageWidth,
        public int $imageHeight,
        private array $reasons,
    ) {}

    /**
     * @param  list<DetectedLabel>  $labels
     */
    public static function evaluate(array $labels, ImageQuality $quality, int $imageWidth, int $imageHeight, LabelRules $rules): self
    {
        $verdict = new self($labels, $quality, $imageWidth, $imageHeight, []);

        return new self($labels, $quality, $imageWidth, $imageHeight, $verdict->failures($rules));
    }

    public function passes(): bool
    {
        return $this->reasons === [];
    }

    /**
     * @return list<Reason>
     */
    public function reasons(): array
    {
        return $this->reasons;
    }

    /**
     * Whether a label with this name was detected, optionally at or above a
     * confidence. Names compare case-insensitively.
     */
    public function has(string $label, ?float $minConfidence = null): bool
    {
        $best = $this->best($label);

        return $best !== null && ($minConfidence === null || $best->confidence >= $minConfidence);
    }

    /**
     * The highest-confidence label with this name, if any.
     */
    public function best(string $label): ?DetectedLabel
    {
        $best = null;

        foreach ($this->labels as $detected) {
            if ($detected->is($label) && ($best === null || $detected->confidence > $best->confidence)) {
                $best = $detected;
            }
        }

        return $best;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'passes' => $this->passes(),
            'reasons' => array_map(static fn (Reason $reason): string => $reason->value, $this->reasons),
            'labels' => array_map(static fn (DetectedLabel $label): array => $label->toArray(), $this->labels),
            'quality' => $this->quality->toArray(),
            'image_width' => $this->imageWidth,
            'image_height' => $this->imageHeight,
        ];
    }

    /**
     * @return list<Reason>
     */
    private function failures(LabelRules $rules): array
    {
        $reasons = [];

        if ($this->quality->brightness < $rules->minImageBrightness) {
            $reasons[] = Reason::ImageTooDark;
        }

        if ($this->quality->sharpness < $rules->minImageSharpness) {
            $reasons[] = Reason::ImageTooBlurry;
        }

        if ($rules->requiredAnyOf !== [] && ! $this->anyMatches($rules->requiredAnyOf)) {
            $reasons[] = Reason::ExpectedLabelsMissing;
        }

        if ($rules->forbidden !== [] && $this->anyMatches($rules->forbidden)) {
            $reasons[] = Reason::ForbiddenLabelPresent;
        }

        return $reasons;
    }

    /**
     * @param  list<string>  $names
     */
    private function anyMatches(array $names): bool
    {
        foreach ($this->labels as $label) {
            foreach ($names as $name) {
                if ($label->isOrDescendsFrom($name)) {
                    return true;
                }
            }
        }

        return false;
    }
}
