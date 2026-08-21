<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Testing;

use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\FaceResponseMapper;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;

/**
 * Fake face analyzer: real profiles and rules, seeded responses, no AWS and
 * no image probe.
 */
final class FakeFaceAnalyzer implements AnalyzesFaces
{
    private ?string $profile = null;

    private ?FaceRules $rules = null;

    public function __construct(
        private readonly RekognitionFake $fake,
        private readonly ProfileRepository $profiles,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
        $clone->profile = $name;
        $clone->rules = $this->profiles->faces($name);

        return $clone;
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
        $clone = clone $this;
        $clone->rules = $this->rules()->with(
            minSharpness: $minSharpness,
            minBrightness: $minBrightness,
            maxPoseDeviation: $maxPoseDeviation,
            faceRatioMin: $faceRatioMin,
            faceRatioMax: $faceRatioMax,
            smileConfidence: $smileConfidence,
            allowSmile: $allowSmile,
            allowSunglasses: $allowSunglasses,
            requireSingleFace: $requireSingleFace,
        );

        return $clone;
    }

    #[Override]
    public function analyze(ImageSource|string $image): FaceVerdict
    {
        $response = $this->fake->respond('faces', $image, $this->profile);

        return FaceResponseMapper::toVerdict($response, RekognitionFake::IMAGE_WIDTH, RekognitionFake::IMAGE_HEIGHT, $this->rules());
    }

    #[Override]
    public function validate(ImageSource|string $image): FaceVerdict
    {
        $verdict = $this->analyze($image);
        $reasons = $verdict->reasons();

        if ($reasons !== []) {
            throw InvalidPhoto::fromReason($reasons[0], $this->rules());
        }

        return $verdict;
    }

    public function rules(): FaceRules
    {
        return $this->rules ??= $this->profiles->faces(null);
    }
}
