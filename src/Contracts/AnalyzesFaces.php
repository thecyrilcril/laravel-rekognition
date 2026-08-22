<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Contracts;

use Thecyrilcril\Rekognition\Exceptions\InvalidImage;
use Thecyrilcril\Rekognition\Exceptions\InvalidPhoto;
use Thecyrilcril\Rekognition\Exceptions\TransportFailed;
use Thecyrilcril\Rekognition\Results\FaceVerdict;
use Thecyrilcril\Rekognition\Rules\FaceRules;
use Thecyrilcril\Rekognition\Support\ImageSource;

interface AnalyzesFaces
{
    /**
     * Select a named config profile for this call chain; null restores the
     * built-in defaults. Returns a new instance and never mutates the one
     * held by the container.
     */
    public function profile(?string $name): static;

    /**
     * Per-call rule override, scoped to the returned instance.
     */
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
    ): static;

    /**
     * Analyse a local path or an ImageSource and return the verdict without
     * throwing on a rule failure.
     *
     * @throws InvalidImage
     * @throws TransportFailed
     */
    public function analyze(ImageSource|string $image): FaceVerdict;

    /**
     * Like analyze(), but throws InvalidPhoto for the first failing reason.
     *
     * @throws InvalidImage
     * @throws TransportFailed
     * @throws InvalidPhoto
     */
    public function validate(ImageSource|string $image): FaceVerdict;

    /**
     * The rule set this analyzer will apply, resolved in order:
     * built-in defaults, then the selected profile, then with() overrides.
     * Use it when your own code needs the same thresholds.
     */
    public function rules(): FaceRules;
}
