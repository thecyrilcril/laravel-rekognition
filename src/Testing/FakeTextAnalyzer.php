<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use LogicException;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesText;
use Thecyrilcril\Rekognition\Results\TextVerdict;
use Thecyrilcril\Rekognition\Support\ImageSource;

final class FakeTextAnalyzer implements AnalyzesText
{
    public ?string $profile = null;

    public ?TextVerdict $verdict = null;

    #[Override]
    public function profile(?string $name): static
    {
        $this->profile = $name;

        return $this;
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
        return $this;
    }

    #[Override]
    public function expect(string $expected): static
    {
        return $this;
    }

    #[Override]
    public function analyze(ImageSource|string $image): TextVerdict
    {
        return $this->verdict ?? throw new LogicException('Seed a TextVerdict on the fake before analysing.');
    }
}
