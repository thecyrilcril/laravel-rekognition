<?php

declare(strict_types=1);

namespace Thecyrilcril\Rekognition\Exceptions;

/**
 * Pre-validation failure: the image was rejected before any AWS call. Each
 * factory carries a plain-language reason safe to show to an end user.
 */
final class InvalidImage extends RekognitionException
{
    public static function unreadable(?string $path): self
    {
        return new self($path === null
            ? 'The image could not be read: no bytes were given.'
            : sprintf('The image at [%s] could not be read.', $path));
    }

    public static function unsupportedType(string $mime): self
    {
        return new self(sprintf('Unsupported image type [%s]; only JPEG and PNG are accepted.', $mime));
    }

    public static function tooLarge(int $bytes, int $limit): self
    {
        return new self(sprintf(
            'The image is %.1f MB, which exceeds the 5 MB Rekognition limit (%d bytes).',
            $bytes / 1_048_576,
            $limit,
        ));
    }

    public static function undecodable(?string $detail = null): self
    {
        return new self($detail === null
            ? 'The image could not be decoded; please use a different image.'
            : sprintf('The image could not be decoded (%s); please use a different image.', $detail));
    }
}
