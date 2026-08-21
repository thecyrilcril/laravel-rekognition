<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Results;

/**
 * A detection box in image pixels. Rekognition returns boxes as fractions
 * of the frame; the analyzers convert them using the probed dimensions.
 */
final readonly class BoundingBox
{
    public function __construct(
        public int $left,
        public int $top,
        public int $width,
        public int $height,
    ) {}

    /**
     * @param  array{Left?: mixed, Top?: mixed, Width?: mixed, Height?: mixed}  $fractions
     */
    public static function fromFractions(array $fractions, int $imageWidth, int $imageHeight): self
    {
        return new self(
            left: (int) round(self::fraction($fractions['Left'] ?? 0) * $imageWidth),
            top: (int) round(self::fraction($fractions['Top'] ?? 0) * $imageHeight),
            width: (int) round(self::fraction($fractions['Width'] ?? 0) * $imageWidth),
            height: (int) round(self::fraction($fractions['Height'] ?? 0) * $imageHeight),
        );
    }

    /**
     * @return array{left: int, top: int, width: int, height: int}
     */
    public function toArray(): array
    {
        return ['left' => $this->left, 'top' => $this->top, 'width' => $this->width, 'height' => $this->height];
    }

    private static function fraction(mixed $value): float
    {
        return is_int($value) || is_float($value) ? (float) $value : 0.0;
    }
}
