<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Support;

use Thecyrilcril\Rekognition\Exceptions\InvalidImage;

/**
 * Normalises a local path or raw bytes into bytes plus an optional path.
 * Every Rekognition call is bytes-based, so the file is read exactly once.
 */
final readonly class ImageSource
{
    private function __construct(
        public string $bytes,
        public ?string $path,
    ) {}

    /**
     * @throws InvalidImage
     */
    public static function fromPath(string $path): self
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw InvalidImage::unreadable($path);
        }

        $bytes = file_get_contents($path);

        if ($bytes === false || $bytes === '') {
            throw InvalidImage::unreadable($path);
        }

        return new self($bytes, $path);
    }

    public static function fromBytes(string $bytes): self
    {
        return new self($bytes, null);
    }
}
