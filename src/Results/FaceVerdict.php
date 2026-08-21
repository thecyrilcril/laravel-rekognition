<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Rules\FaceRules;

/**
 * Outcome of a face analysis: the first detected face (if any), the frame
 * size, and every failing reason in check order. Built by evaluate(), which
 * mirrors the kwadatis order: structural checks first, then quality, then
 * expression. Face direction precedes eyes because Rekognition's EyesOpen
 * reading is unreliable when one eye is hidden by a profile pose; eyes-open
 * is verdict-only and ignores confidence.
 */
final readonly class FaceVerdict
{
    /**
     * @param  list<Reason>  $reasons
     */
    public function __construct(
        public int $faceCount,
        public ?DetectedFace $face,
        public int $imageWidth,
        public int $imageHeight,
        private array $reasons,
    ) {}

    public static function evaluate(int $faceCount, ?DetectedFace $face, int $imageWidth, int $imageHeight, FaceRules $rules): self
    {
        $verdict = new self($faceCount, $face, $imageWidth, $imageHeight, []);

        return new self($faceCount, $face, $imageWidth, $imageHeight, $verdict->failures($rules));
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

    public function faceWidthRatio(): float
    {
        return $this->face === null || $this->imageWidth === 0
            ? 0.0
            : ($this->face->box->width / $this->imageWidth) * 100;
    }

    public function faceHeightRatio(): float
    {
        return $this->face === null || $this->imageHeight === 0
            ? 0.0
            : ($this->face->box->height / $this->imageHeight) * 100;
    }

    public function faceAreaRatio(): float
    {
        $imageArea = $this->imageWidth * $this->imageHeight;

        return $this->face === null || $imageArea === 0
            ? 0.0
            : (($this->face->box->width * $this->face->box->height) / $imageArea) * 100;
    }

    public function isPortrait(): bool
    {
        return $this->imageHeight > $this->imageWidth;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'passes' => $this->passes(),
            'reasons' => array_map(static fn (Reason $reason): string => $reason->value, $this->reasons),
            'face_count' => $this->faceCount,
            'image_width' => $this->imageWidth,
            'image_height' => $this->imageHeight,
            'face' => $this->face?->toArray(),
            'summary' => [
                'face_width_ratio' => round($this->faceWidthRatio(), 2),
                'face_height_ratio' => round($this->faceHeightRatio(), 2),
                'face_area_ratio' => round($this->faceAreaRatio(), 2),
                'is_portrait' => $this->isPortrait(),
            ],
        ];
    }

    /**
     * @return list<Reason>
     */
    private function failures(FaceRules $rules): array
    {
        if ($this->face === null) {
            return [Reason::NoFaceDetected];
        }

        $face = $this->face;
        $reasons = [];

        if ($rules->requireSingleFace && $this->faceCount > 1) {
            $reasons[] = Reason::MultipleFacesDetected;
        }

        if (! $rules->allowSunglasses && $face->sunglasses) {
            $reasons[] = Reason::SunglassesDetected;
        }

        if (abs($face->pitch) > $rules->maxPoseDeviation || abs($face->roll) > $rules->maxPoseDeviation || abs($face->yaw) > $rules->maxPoseDeviation) {
            $reasons[] = Reason::NotFacingCamera;
        }

        if (! $face->eyesOpen) {
            $reasons[] = Reason::EyesClosed;
        }

        if ($face->brightness < $rules->minBrightness) {
            $reasons[] = Reason::PoorLighting;
        }

        if ($face->sharpness < $rules->minSharpness) {
            $reasons[] = Reason::TooBlurry;
        }

        if (! $this->isFramed($rules->faceRatioMin, $rules->faceRatioMax)) {
            $reasons[] = Reason::ImproperFraming;
        }

        if (! $rules->allowSmile && $face->smiling && $face->smileConfidence >= $rules->smileConfidence) {
            $reasons[] = Reason::SmilingDetected;
        }

        return $reasons;
    }

    /**
     * Either the height or the width ratio inside the bounds counts as framed.
     */
    private function isFramed(float $min, float $max): bool
    {
        $width = $this->faceWidthRatio();
        $height = $this->faceHeightRatio();

        return ($height >= $min && $height <= $max) || ($width >= $min && $width <= $max);
    }
}
