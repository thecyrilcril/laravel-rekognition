<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Analyzers;

use Aws\Rekognition\RekognitionClient as SdkClient;
use Override;
use Thecyrilcril\Rekognition\Contracts\AnalyzesFaces;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\DetectedFace;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\AwsResponse;
use Thecyrilcril\Rekognition\Support\ImageProbe;
use Thecyrilcril\Rekognition\Support\ImageSource;
use Thecyrilcril\Rekognition\Support\ProfileRepository;
use Throwable;

final class FaceAnalyzer implements AnalyzesFaces
{
    private ?FaceRules $rules = null;

    public function __construct(
        private readonly SdkClient $client,
        private readonly ProfileRepository $profiles,
        private readonly ImageProbe $probe = new ImageProbe,
    ) {}

    #[Override]
    public function profile(?string $name): static
    {
        $clone = clone $this;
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
        $source = is_string($image) ? ImageSource::fromPath($image) : $image;
        $info = $this->probe->probe($source);

        try {
            $result = $this->client->detectFaces([
                'Image' => ['Bytes' => $source->bytes],
                'Attributes' => ['ALL'],
            ]);
        } catch (Throwable $exception) {
            throw TransportFailed::during('DetectFaces', $exception);
        }

        $faces = AwsResponse::listOfArrays($result->toArray(), 'FaceDetails');
        $first = $faces === [] ? null : DetectedFace::fromAws($faces[0], $info->width, $info->height);

        return FaceVerdict::evaluate(count($faces), $first, $info->width, $info->height, $this->rules());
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

    /**
     * Rules resolved so far: built-in defaults when no profile was selected.
     */
    public function rules(): FaceRules
    {
        return $this->rules ??= $this->profiles->faces(null);
    }

    public function client(): SdkClient
    {
        return $this->client;
    }
}
