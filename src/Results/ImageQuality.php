<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

use Thecyrilcril\Rekognition\Support\AwsResponse;

/**
 * Whole-frame quality from DetectLabels IMAGE_PROPERTIES (0–100 each).
 */
final readonly class ImageQuality
{
    public function __construct(
        public float $brightness,
        public float $sharpness,
        public float $contrast,
    ) {}

    /**
     * @param  array<array-key, mixed>  $quality  the ImageProperties.Quality map
     */
    public static function fromAws(array $quality): self
    {
        return new self(
            brightness: AwsResponse::float($quality, 'Brightness'),
            sharpness: AwsResponse::float($quality, 'Sharpness'),
            contrast: AwsResponse::float($quality, 'Contrast'),
        );
    }

    /**
     * @return array{brightness: float, sharpness: float, contrast: float}
     */
    public function toArray(): array
    {
        return ['brightness' => $this->brightness, 'sharpness' => $this->sharpness, 'contrast' => $this->contrast];
    }
}
