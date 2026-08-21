<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use LogicException;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesLabels;
use Thecyrilcril\Rekognition\Results\LabelVerdict;
use Thecyrilcril\Rekognition\Support\ImageSource;

final class FakeLabelAnalyzer implements AnalyzesLabels
{
    public ?string $profile = null;

    public ?LabelVerdict $verdict = null;

    #[Override]
    public function profile(?string $name): static
    {
        $this->profile = $name;

        return $this;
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
        return $this;
    }

    #[Override]
    public function analyze(ImageSource|string $image): LabelVerdict
    {
        return $this->verdict ?? throw new LogicException('Seed a LabelVerdict on the fake before analysing.');
    }
}
