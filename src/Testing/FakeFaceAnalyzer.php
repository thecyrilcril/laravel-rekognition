<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use LogicException;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

final class FakeFaceAnalyzer implements AnalyzesFaces
{
    public ?string $profile = null;

    public ?FaceVerdict $verdict = null;

    #[Override]
    public function profile(?string $name): static
    {
        $this->profile = $name;

        return $this;
    }

    #[Override]
    public function with(
        ?float $minSharpness = null,
        ?float $minBrightness = null,
        ?float $maxPoseDeviation = null,
        ?float $faceRatioMin = null,
        ?float $faceRatioMax = null,
        ?float $smileConfidence = null,
        ?bool $allowSmile = null,
        ?bool $allowSunglasses = null,
        ?bool $requireSingleFace = null,
    ): static {
        return $this;
    }

    #[Override]
    public function analyze(ImageSource|string $image): FaceVerdict
    {
        return $this->verdict ?? throw new LogicException('Seed a FaceVerdict on the fake before analysing.');
    }

    #[Override]
    public function validate(ImageSource|string $image): FaceVerdict
    {
        $verdict = $this->analyze($image);
        $reasons = $verdict->reasons();

        if ($reasons !== []) {
            throw InvalidPhoto::fromReason($reasons[0], new FaceRules);
        }

        return $verdict;
    }
}
