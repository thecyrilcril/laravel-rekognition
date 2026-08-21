<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Rules\LabelRules;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\LabelResponseMapper;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

/**
 * Fake label analyzer: real profiles and rules, seeded responses, no AWS and
 * no image probe.
 */
final class FakeLabelAnalyzer implements AnalyzesLabels
{
    private ?string $profile = null;

    private ?LabelRules $rules = null;

    public function __construct(
        private readonly RekognitionFake $fake,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->profile = $name;
        $clone->rules = $this->profiles->labels($name);

        return $clone;
    }

    #[Override]
    public function with(
        ?float $minLabelConfidence = null,
        ?array $requiredAnyOf = null,
        ?array $forbidden = null,
        ?int $maxLabels = null,
        ?float $minImageBrightness = null,
        ?float $minImageSharpness = null,
    ): static {
        $clone = clone $this;
        $clone->rules = $this->rules()->with(
            minLabelConfidence: $minLabelConfidence,
            requiredAnyOf: $requiredAnyOf,
            forbidden: $forbidden,
            maxLabels: $maxLabels,
            minImageBrightness: $minImageBrightness,
            minImageSharpness: $minImageSharpness,
        );

        return $clone;
    }

    #[Override]
    public function analyze(ImageSource|string $image): LabelVerdict
    {
        $response = $this->fake->respond('labels', $image, $this->profile);

        return LabelResponseMapper::toVerdict($response, RekognitionFake::IMAGE_WIDTH, RekognitionFake::IMAGE_HEIGHT, $this->rules());
    }

    public function rules(): LabelRules
    {
        return $this->rules ??= $this->profiles->labels(null);
    }
}
