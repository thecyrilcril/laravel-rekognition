<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Rules;

use Thecyrilcril\Rekognition\Exceptions\InvalidProfile;

/**
 * Thresholds for face validation. Constructor defaults are the kwadatis
 * production values. Eyes-open is verdict-only and has no threshold here.
 */
final readonly class FaceRules
{
    use ValidatesProfileValues;

    /** @var list<string> */
    private const array KEYS = [
        'min_sharpness', 'min_brightness', 'max_pose_deviation', 'face_ratio_min', 'face_ratio_max',
        'smile_confidence', 'allow_smile', 'allow_sunglasses', 'require_single_face',
    ];

    /**
     * @throws InvalidProfile
     */
    public function __construct(
        public float $minSharpness = 50.0,
        public float $minBrightness = 20.0,
        public float $maxPoseDeviation = 15.0,
        public float $faceRatioMin = 35.0,
        public float $faceRatioMax = 70.0,
        public float $smileConfidence = 80.0,
        public bool $allowSmile = false,
        public bool $allowSunglasses = false,
        public bool $requireSingleFace = true,
        string $profileName = 'default',
    ) {
        if ($faceRatioMin > $faceRatioMax) {
            throw InvalidProfile::ratioBounds($profileName, $faceRatioMin, $faceRatioMax);
        }
    }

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
            minSharpness: array_key_exists('min_sharpness', $values) ? self::percentage($values['min_sharpness'], 'min_sharpness', $profileName) : $defaults->minSharpness,
            minBrightness: array_key_exists('min_brightness', $values) ? self::percentage($values['min_brightness'], 'min_brightness', $profileName) : $defaults->minBrightness,
            maxPoseDeviation: array_key_exists('max_pose_deviation', $values) ? self::degrees($values['max_pose_deviation'], 'max_pose_deviation', $profileName) : $defaults->maxPoseDeviation,
            faceRatioMin: array_key_exists('face_ratio_min', $values) ? self::percentage($values['face_ratio_min'], 'face_ratio_min', $profileName) : $defaults->faceRatioMin,
            faceRatioMax: array_key_exists('face_ratio_max', $values) ? self::percentage($values['face_ratio_max'], 'face_ratio_max', $profileName) : $defaults->faceRatioMax,
            smileConfidence: array_key_exists('smile_confidence', $values) ? self::percentage($values['smile_confidence'], 'smile_confidence', $profileName) : $defaults->smileConfidence,
            allowSmile: array_key_exists('allow_smile', $values) ? self::boolean($values['allow_smile'], 'allow_smile', $profileName) : $defaults->allowSmile,
            allowSunglasses: array_key_exists('allow_sunglasses', $values) ? self::boolean($values['allow_sunglasses'], 'allow_sunglasses', $profileName) : $defaults->allowSunglasses,
            requireSingleFace: array_key_exists('require_single_face', $values) ? self::boolean($values['require_single_face'], 'require_single_face', $profileName) : $defaults->requireSingleFace,
            profileName: $profileName,
        );
    }

    /**
     * Per-call override: returns a clone with the given fields replaced.
     *
     * @throws InvalidProfile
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
    ): self {
        return new self(
            minSharpness: $minSharpness ?? $this->minSharpness,
            minBrightness: $minBrightness ?? $this->minBrightness,
            maxPoseDeviation: $maxPoseDeviation ?? $this->maxPoseDeviation,
            faceRatioMin: $faceRatioMin ?? $this->faceRatioMin,
            faceRatioMax: $faceRatioMax ?? $this->faceRatioMax,
            smileConfidence: $smileConfidence ?? $this->smileConfidence,
            allowSmile: $allowSmile ?? $this->allowSmile,
            allowSunglasses: $allowSunglasses ?? $this->allowSunglasses,
            requireSingleFace: $requireSingleFace ?? $this->requireSingleFace,
            profileName: 'override',
        );
    }
}
