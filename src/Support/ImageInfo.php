<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

/**
 * What the probe learned about an image before it was sent to AWS.
 */
final readonly class ImageInfo
{
    public function __construct(
        public int $width,
        public int $height,
        public string $mime,
        public int $bytes,
    ) {}
}
