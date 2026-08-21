<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Rules\TextRules;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Thecyrilcril\Rekognition\Support\TextResponseMapper;

/**
 * Fake text analyzer: real profiles and rules, seeded responses, no AWS and
 * no image probe.
 */
final class FakeTextAnalyzer implements AnalyzesText
{
    private ?string $profile = null;

    private ?TextRules $rules = null;

    public function __construct(
        private readonly RekognitionFake $fake,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->profile = $name;
        $clone->rules = $this->profiles->text($name);

        return $clone;
    }

    #[Override]
    public function with(
        ?float $minConfidence = null,
        ?string $expected = null,
        ?bool $normaliseZeroO = null,
        ?bool $normaliseOneI = null,
        ?bool $normaliseEightB = null,
        ?bool $normaliseCase = null,
        ?bool $normaliseWhitespace = null,
    ): static {
        $clone = clone $this;
        $clone->rules = $this->rules()->with(
            minConfidence: $minConfidence,
            expected: $expected,
            normaliseZeroO: $normaliseZeroO,
            normaliseOneI: $normaliseOneI,
            normaliseEightB: $normaliseEightB,
            normaliseCase: $normaliseCase,
            normaliseWhitespace: $normaliseWhitespace,
        );

        return $clone;
    }

    #[Override]
    public function expect(string $expected): static
    {
        return $this->with(expected: $expected);
    }

    #[Override]
    public function analyze(ImageSource|string $image): TextVerdict
    {
        $response = $this->fake->respond('text', $image, $this->profile);

        return TextResponseMapper::toVerdict($response, RekognitionFake::IMAGE_WIDTH, RekognitionFake::IMAGE_HEIGHT, $this->rules());
    }

    public function rules(): TextRules
    {
        return $this->rules ??= $this->profiles->text(null);
    }
}
